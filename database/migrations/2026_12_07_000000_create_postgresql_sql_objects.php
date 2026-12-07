<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->isPostgres()) {
            return;
        }

        $this->createFunctions();
        $this->createViews();
        $this->createProcedures();
        $this->createTriggers();
    }

    public function down(): void
    {
        if (! $this->isPostgres()) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert ON inquiries');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit ON cars');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_sales_after_insert ON sales');

        DB::unprepared('DROP FUNCTION IF EXISTS trg_inquiries_after_insert_fn()');
        DB::unprepared('DROP FUNCTION IF EXISTS trg_cars_price_audit_fn()');
        DB::unprepared('DROP FUNCTION IF EXISTS trg_sales_after_insert_fn()');

        DB::unprepared('DROP FUNCTION IF EXISTS sp_brand_stock(bigint)');
        DB::unprepared('DROP FUNCTION IF EXISTS sp_monthly_report(integer, integer)');
        DB::unprepared('DROP FUNCTION IF EXISTS sp_create_sale(bigint, bigint, bigint, numeric, numeric, jsonb, text)');

        DB::unprepared('DROP VIEW IF EXISTS v_customer_purchases');
        DB::unprepared('DROP VIEW IF EXISTS v_monthly_sales');
        DB::unprepared('DROP VIEW IF EXISTS v_sales_summary');
        DB::unprepared('DROP VIEW IF EXISTS v_inventory_value');
        DB::unprepared('DROP VIEW IF EXISTS v_available_cars');

        DB::unprepared('DROP FUNCTION IF EXISTS fn_profit_margin(numeric, numeric)');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_car_age(integer)');
    }

    private function createFunctions(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_car_age(p_year INT) RETURNS INT
LANGUAGE sql
IMMUTABLE
AS $$
    SELECT EXTRACT(YEAR FROM CURRENT_DATE)::int - p_year
$$
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_profit_margin(p_price NUMERIC, p_cost NUMERIC) RETURNS NUMERIC
LANGUAGE sql
IMMUTABLE
AS $$
    SELECT CASE
        WHEN p_cost IS NULL OR p_cost = 0 THEN 0::numeric
        ELSE ROUND(((p_price - p_cost) / p_cost) * 100, 2)
    END
$$
SQL);
    }

    private function createViews(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_customer_purchases');
        DB::unprepared('DROP VIEW IF EXISTS v_monthly_sales');
        DB::unprepared('DROP VIEW IF EXISTS v_sales_summary');
        DB::unprepared('DROP VIEW IF EXISTS v_inventory_value');
        DB::unprepared('DROP VIEW IF EXISTS v_available_cars');

        DB::unprepared(<<<'SQL'
CREATE VIEW v_available_cars AS
SELECT
    c.id,
    c.stock_no,
    c.title,
    c.year,
    c.price,
    c.mileage,
    c.status,
    c.body_type,
    c.transmission,
    c.fuel_type,
    c.color,
    c.is_featured,
    b.name AS brand,
    m.name AS model,
    (SELECT ci.path FROM car_images ci
      WHERE ci.car_id = c.id
      ORDER BY ci.is_primary DESC, ci.sort_order ASC, ci.id ASC
      LIMIT 1) AS primary_image,
    fn_car_age(c.year) AS car_age
FROM cars c
JOIN brands b ON b.id = c.brand_id
LEFT JOIN car_models m ON m.id = c.car_model_id
WHERE c.status = 'available' AND c.deleted_at IS NULL
SQL);

        DB::unprepared(<<<'SQL'
CREATE VIEW v_inventory_value AS
SELECT
    b.id AS brand_id,
    b.name AS brand,
    COUNT(c.id) AS total_cars,
    COALESCE(SUM(CASE WHEN c.status = 'available' THEN 1 ELSE 0 END), 0) AS available_cars,
    COALESCE(SUM(CASE WHEN c.status = 'reserved' THEN 1 ELSE 0 END), 0) AS reserved_cars,
    COALESCE(SUM(CASE WHEN c.status = 'sold' THEN 1 ELSE 0 END), 0) AS sold_cars,
    COALESCE(SUM(CASE WHEN c.status <> 'sold' THEN c.price ELSE 0 END), 0) AS stock_value
FROM brands b
LEFT JOIN cars c ON c.brand_id = b.id AND c.deleted_at IS NULL
GROUP BY b.id, b.name
ORDER BY stock_value DESC
SQL);

        DB::unprepared(<<<'SQL'
CREATE VIEW v_sales_summary AS
SELECT
    s.id,
    s.invoice_no,
    s.sale_date,
    s.sale_price,
    s.discount,
    s.total_amount,
    s.payment_method,
    s.payment_status,
    c.title AS car_title,
    c.stock_no,
    b.name AS brand,
    cu.full_name AS customer_name,
    cu.phone AS customer_phone,
    u.name AS sold_by
FROM sales s
JOIN cars c ON c.id = s.car_id
JOIN brands b ON b.id = c.brand_id
JOIN customers cu ON cu.id = s.customer_id
LEFT JOIN users u ON u.id = s.user_id
SQL);

        DB::unprepared(<<<'SQL'
CREATE VIEW v_monthly_sales AS
SELECT
    TO_CHAR(s.sale_date, 'YYYY-MM') AS period,
    EXTRACT(YEAR FROM s.sale_date)::int AS yr,
    EXTRACT(MONTH FROM s.sale_date)::int AS mn,
    COUNT(*) AS cars_sold,
    SUM(s.total_amount) AS revenue,
    ROUND(AVG(s.total_amount), 2) AS avg_sale
FROM sales s
GROUP BY TO_CHAR(s.sale_date, 'YYYY-MM'), EXTRACT(YEAR FROM s.sale_date), EXTRACT(MONTH FROM s.sale_date)
SQL);

        DB::unprepared(<<<'SQL'
CREATE VIEW v_customer_purchases AS
SELECT
    cu.id,
    cu.full_name,
    cu.phone,
    COUNT(s.id) AS purchases,
    COALESCE(SUM(s.total_amount), 0) AS total_spent,
    MAX(s.sale_date) AS last_purchase
FROM customers cu
LEFT JOIN sales s ON s.customer_id = cu.id
GROUP BY cu.id, cu.full_name, cu.phone
SQL);
    }

    private function createProcedures(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS sp_create_sale(bigint, bigint, bigint, numeric, numeric, jsonb, text)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION sp_create_sale(
    p_car_id BIGINT,
    p_customer_id BIGINT,
    p_user_id BIGINT,
    p_sale_price NUMERIC,
    p_discount NUMERIC,
    p_payments JSONB,
    p_notes TEXT
) RETURNS BIGINT
LANGUAGE plpgsql
AS $$
DECLARE
    v_status VARCHAR(20);
    v_total NUMERIC(12,2);
    v_invoice VARCHAR(40);
    v_payment_method VARCHAR(20);
    v_paid NUMERIC(12,2) DEFAULT 0;
    v_count INT DEFAULT 0;
    v_payment_status VARCHAR(20);
    v_sale_id BIGINT;
BEGIN
    SELECT status INTO v_status
      FROM cars
     WHERE id = p_car_id AND deleted_at IS NULL
       FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Car not found';
    END IF;

    IF v_status <> 'available' THEN
        RAISE EXCEPTION 'Car is not available for sale';
    END IF;

    v_total := p_sale_price - COALESCE(p_discount, 0);

    IF v_total < 0 THEN
        RAISE EXCEPTION 'Discount cannot exceed the sale price';
    END IF;

    IF p_payments IS NULL THEN
        p_payments := '[]'::jsonb;
    END IF;

    SELECT COALESCE(SUM((payment->>'amount')::numeric), 0), COUNT(*)
      INTO v_paid, v_count
      FROM jsonb_array_elements(p_payments) AS payment;

    IF v_paid > v_total THEN
        RAISE EXCEPTION 'Payments exceed the sale total';
    END IF;

    IF v_count = 0 THEN
        v_payment_method := 'cash';
    ELSIF v_count = 1 THEN
        SELECT COALESCE(payment->>'method', 'cash')
          INTO v_payment_method
          FROM jsonb_array_elements(p_payments) AS payment
         LIMIT 1;
    ELSE
        v_payment_method := 'mixed';
    END IF;

    v_payment_status := CASE
        WHEN v_paid >= v_total THEN 'paid'
        WHEN v_paid > 0 THEN 'partial'
        ELSE 'pending'
    END;

    v_invoice := 'INV-' || TO_CHAR(NOW(), 'YYYYMMDD') || '-' ||
        LPAD((COALESCE((SELECT MAX(id) FROM sales), 0) + 1)::text, 5, '0');

    INSERT INTO sales (invoice_no, car_id, customer_id, user_id, sale_price, discount,
                       total_amount, payment_method, payment_status, sale_date, notes, created_at, updated_at)
    VALUES (v_invoice, p_car_id, p_customer_id, p_user_id, p_sale_price, COALESCE(p_discount, 0),
            v_total, v_payment_method, v_payment_status, CURRENT_DATE, p_notes, NOW(), NOW())
    RETURNING id INTO v_sale_id;

    INSERT INTO payments (sale_id, amount, method, reference, paid_at, created_at, updated_at)
    SELECT v_sale_id,
           (payment->>'amount')::numeric,
           COALESCE(payment->>'method', 'cash'),
           payment->>'reference',
           NOW(), NOW(), NOW()
      FROM jsonb_array_elements(p_payments) AS payment;

    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = p_car_id;

    RETURN v_sale_id;
END;
$$
SQL);

        DB::unprepared('DROP FUNCTION IF EXISTS sp_monthly_report(integer, integer)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION sp_monthly_report(p_year INT, p_month INT)
RETURNS TABLE(cars_sold BIGINT, revenue NUMERIC, avg_sale NUMERIC, top_sale NUMERIC)
LANGUAGE sql
STABLE
AS $$
    SELECT
        COUNT(*),
        COALESCE(SUM(total_amount), 0),
        COALESCE(ROUND(AVG(total_amount), 2), 0),
        COALESCE(MAX(total_amount), 0)
    FROM sales
    WHERE EXTRACT(YEAR FROM sale_date) = p_year
      AND EXTRACT(MONTH FROM sale_date) = p_month
$$
SQL);

        DB::unprepared('DROP FUNCTION IF EXISTS sp_brand_stock(bigint)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION sp_brand_stock(p_brand_id BIGINT)
RETURNS TABLE(brand TEXT, total_cars BIGINT, available BIGINT, sold BIGINT, stock_value NUMERIC)
LANGUAGE sql
STABLE
AS $$
    SELECT
        b.name,
        COUNT(c.id),
        COALESCE(SUM(CASE WHEN c.status = 'available' THEN 1 ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN c.status = 'sold' THEN 1 ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN c.status <> 'sold' THEN c.price ELSE 0 END), 0)
    FROM brands b
    LEFT JOIN cars c ON c.brand_id = b.id AND c.deleted_at IS NULL
    WHERE b.id = p_brand_id
    GROUP BY b.id, b.name
$$
SQL);
    }

    private function createTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_sales_after_insert ON sales');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit ON cars');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert ON inquiries');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION trg_sales_after_insert_fn() RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = NEW.car_id;

    INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (
        NULLIF(current_setting('app.audit_user_id', true), '')::bigint,
        NULLIF(current_setting('app.audit_user_name', true), ''),
        'SALE',
        'sales',
        NEW.id,
        'Sale ' || NEW.invoice_no,
        jsonb_build_object(
            'invoice_no', NEW.invoice_no,
            'car_id', NEW.car_id,
            'total_amount', NEW.total_amount,
            'payment_method', NEW.payment_method,
            'payment_status', NEW.payment_status
        ),
        NULLIF(current_setting('app.audit_ip', true), ''),
        NULLIF(current_setting('app.audit_user_agent', true), ''),
        NOW()
    );

    RETURN NEW;
END;
$$
SQL);

        DB::unprepared('CREATE TRIGGER trg_sales_after_insert AFTER INSERT ON sales FOR EACH ROW EXECUTE FUNCTION trg_sales_after_insert_fn()');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION trg_cars_price_audit_fn() RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD.price IS DISTINCT FROM NEW.price OR OLD.status IS DISTINCT FROM NEW.status THEN
        INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, old_values, new_values, ip_address, user_agent, created_at)
        VALUES (
            NULLIF(current_setting('app.audit_user_id', true), '')::bigint,
            NULLIF(current_setting('app.audit_user_name', true), ''),
            'UPDATE',
            'cars',
            NEW.id,
            'Car updated: ' || NEW.stock_no,
            jsonb_build_object('price', OLD.price, 'status', OLD.status),
            jsonb_build_object('price', NEW.price, 'status', NEW.status),
            NULLIF(current_setting('app.audit_ip', true), ''),
            NULLIF(current_setting('app.audit_user_agent', true), ''),
            NOW()
        );
    END IF;

    RETURN NEW;
END;
$$
SQL);

        DB::unprepared('CREATE TRIGGER trg_cars_price_audit AFTER UPDATE ON cars FOR EACH ROW EXECUTE FUNCTION trg_cars_price_audit_fn()');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION trg_inquiries_after_insert_fn() RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (
        NULLIF(current_setting('app.audit_user_id', true), '')::bigint,
        NULLIF(current_setting('app.audit_user_name', true), ''),
        'INQUIRY',
        'inquiries',
        NEW.id,
        'Inquiry from ' || NEW.name,
        jsonb_build_object('name', NEW.name, 'phone', NEW.phone, 'car_id', NEW.car_id),
        NULLIF(current_setting('app.audit_ip', true), ''),
        NULLIF(current_setting('app.audit_user_agent', true), ''),
        NOW()
    );

    RETURN NEW;
END;
$$
SQL);

        DB::unprepared('CREATE TRIGGER trg_inquiries_after_insert AFTER INSERT ON inquiries FOR EACH ROW EXECUTE FUNCTION trg_inquiries_after_insert_fn()');
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
