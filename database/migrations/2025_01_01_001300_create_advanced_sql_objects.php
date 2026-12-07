<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if ($this->isPostgres()) {
            return;
        }

        // ---------- FUNCTIONS ----------
        DB::unprepared('DROP FUNCTION IF EXISTS fn_car_age');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_car_age(p_year INT) RETURNS INT
DETERMINISTIC
RETURN (YEAR(CURDATE()) - p_year)
SQL);

        DB::unprepared('DROP FUNCTION IF EXISTS fn_profit_margin');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_profit_margin(p_price DECIMAL(12,2), p_cost DECIMAL(12,2)) RETURNS DECIMAL(6,2)
DETERMINISTIC
RETURN (IF(p_cost IS NULL OR p_cost = 0, 0, ROUND(((p_price - p_cost) / p_cost) * 100, 2)))
SQL);

        // ---------- VIEWS ----------
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_available_cars AS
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
CREATE OR REPLACE VIEW v_inventory_value AS
SELECT
    b.id AS brand_id,
    b.name AS brand,
    COUNT(c.id) AS total_cars,
    COALESCE(SUM(c.status = 'available'), 0) AS available_cars,
    COALESCE(SUM(c.status = 'reserved'), 0) AS reserved_cars,
    COALESCE(SUM(c.status = 'sold'), 0) AS sold_cars,
    COALESCE(SUM(CASE WHEN c.status <> 'sold' THEN c.price ELSE 0 END), 0) AS stock_value
FROM brands b
LEFT JOIN cars c ON c.brand_id = b.id AND c.deleted_at IS NULL
GROUP BY b.id, b.name
ORDER BY stock_value DESC
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_sales_summary AS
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
CREATE OR REPLACE VIEW v_monthly_sales AS
SELECT
    DATE_FORMAT(s.sale_date, '%Y-%m') AS period,
    YEAR(s.sale_date) AS yr,
    MONTH(s.sale_date) AS mn,
    COUNT(*) AS cars_sold,
    SUM(s.total_amount) AS revenue,
    ROUND(AVG(s.total_amount), 2) AS avg_sale
FROM sales s
GROUP BY period, yr, mn
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_customer_purchases AS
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

        // ---------- STORED PROCEDURES ----------
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_create_sale');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_create_sale(
    IN p_car_id BIGINT,
    IN p_customer_id BIGINT,
    IN p_user_id BIGINT,
    IN p_sale_price DECIMAL(12,2),
    IN p_discount DECIMAL(12,2),
    IN p_payment_method VARCHAR(20),
    IN p_notes TEXT,
    OUT p_sale_id BIGINT
)
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_invoice VARCHAR(40);
    DECLARE v_payment_method VARCHAR(20);

    SELECT status INTO v_status FROM cars WHERE id = p_car_id AND deleted_at IS NULL FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car not found';
    END IF;

    IF v_status <> 'available' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car is not available for sale';
    END IF;

    SET v_total = p_sale_price - COALESCE(p_discount, 0);
    IF v_total < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount cannot exceed the sale price';
    END IF;

    SET v_invoice = CONCAT('INV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-',
        LPAD((SELECT COALESCE(MAX(id), 0) + 1 FROM sales), 5, '0'));

    INSERT INTO sales (invoice_no, car_id, customer_id, user_id, sale_price, discount,
                       total_amount, payment_method, payment_status, sale_date, notes, created_at, updated_at)
    VALUES (v_invoice, p_car_id, p_customer_id, p_user_id, p_sale_price, COALESCE(p_discount, 0),
            v_total, p_payment_method, 'paid', CURDATE(), p_notes, NOW(), NOW());

    SET p_sale_id = LAST_INSERT_ID();

    SET v_payment_method = CASE
        WHEN p_payment_method IN ('cash', 'bank_transfer') THEN p_payment_method
        WHEN p_payment_method = 'installment' THEN 'installment'
        ELSE 'card'
    END;

    INSERT INTO payments (sale_id, amount, method, reference, paid_at, created_at, updated_at)
    VALUES (p_sale_id, v_total, v_payment_method, v_invoice, NOW(), NOW(), NOW());

    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = p_car_id;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_monthly_report');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_monthly_report(IN p_year INT, IN p_month INT)
BEGIN
    SELECT
        COUNT(*) AS cars_sold,
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(ROUND(AVG(total_amount), 2), 0) AS avg_sale,
        COALESCE(MAX(total_amount), 0) AS top_sale
    FROM sales
    WHERE YEAR(sale_date) = p_year AND MONTH(sale_date) = p_month;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_brand_stock');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_brand_stock(IN p_brand_id BIGINT)
BEGIN
    SELECT
        b.name AS brand,
        COUNT(c.id) AS total_cars,
        COALESCE(SUM(c.status = 'available'), 0) AS available,
        COALESCE(SUM(c.status = 'sold'), 0) AS sold,
        COALESCE(SUM(CASE WHEN c.status <> 'sold' THEN c.price ELSE 0 END), 0) AS stock_value
    FROM brands b
    LEFT JOIN cars c ON c.brand_id = b.id AND c.deleted_at IS NULL
    WHERE b.id = p_brand_id
    GROUP BY b.id, b.name;
END
SQL);

        // ---------- TRIGGERS ----------
        DB::unprepared('DROP TRIGGER IF EXISTS trg_sales_after_insert');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_sales_after_insert
AFTER INSERT ON sales
FOR EACH ROW
BEGIN
    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = NEW.car_id;

    INSERT INTO audit_logs (action, table_name, record_id, new_values, created_at)
    VALUES ('SALE', 'sales', NEW.id,
            JSON_OBJECT('invoice_no', NEW.invoice_no, 'car_id', NEW.car_id, 'total_amount', NEW.total_amount),
            NOW());
END
SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_cars_price_audit
AFTER UPDATE ON cars
FOR EACH ROW
BEGIN
    IF OLD.price <> NEW.price OR OLD.status <> NEW.status THEN
        INSERT INTO audit_logs (action, table_name, record_id, old_values, new_values, created_at)
        VALUES ('UPDATE', 'cars', NEW.id,
                JSON_OBJECT('price', OLD.price, 'status', OLD.status),
                JSON_OBJECT('price', NEW.price, 'status', NEW.status),
                NOW());
    END IF;
END
SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_test_drives_before_insert');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_test_drives_before_insert
BEFORE INSERT ON test_drives
FOR EACH ROW
BEGIN
    DECLARE v_conflicts INT;

    SELECT COUNT(*) INTO v_conflicts
    FROM test_drives
    WHERE car_id = NEW.car_id
      AND preferred_date = NEW.preferred_date
      AND preferred_time = NEW.preferred_time
      AND status IN ('pending', 'approved');

    IF v_conflicts > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This time slot is already booked for this car';
    END IF;
END
SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_inquiries_after_insert
AFTER INSERT ON inquiries
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (action, table_name, record_id, new_values, created_at)
    VALUES ('INQUIRY', 'inquiries', NEW.id,
            JSON_OBJECT('name', NEW.name, 'phone', NEW.phone, 'car_id', NEW.car_id),
            NOW());
END
SQL);
    }

    public function down(): void
    {
        if ($this->isPostgres()) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_test_drives_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_sales_after_insert');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_brand_stock');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_monthly_report');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_create_sale');
        DB::unprepared('DROP VIEW IF EXISTS v_customer_purchases');
        DB::unprepared('DROP VIEW IF EXISTS v_monthly_sales');
        DB::unprepared('DROP VIEW IF EXISTS v_sales_summary');
        DB::unprepared('DROP VIEW IF EXISTS v_inventory_value');
        DB::unprepared('DROP VIEW IF EXISTS v_available_cars');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_profit_margin');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_car_age');
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
