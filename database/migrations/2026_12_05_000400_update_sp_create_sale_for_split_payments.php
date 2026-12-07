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

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_create_sale');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_create_sale(
    IN p_car_id BIGINT,
    IN p_customer_id BIGINT,
    IN p_user_id BIGINT,
    IN p_sale_price DECIMAL(12,2),
    IN p_discount DECIMAL(12,2),
    IN p_payments JSON,
    IN p_notes TEXT,
    OUT p_sale_id BIGINT
)
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_invoice VARCHAR(40);
    DECLARE v_payment_method VARCHAR(20);
    DECLARE v_paid DECIMAL(12,2) DEFAULT 0;
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_payment_status VARCHAR(20);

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

    IF p_payments IS NULL OR JSON_VALID(p_payments) = 0 THEN
        SET p_payments = '[]';
    END IF;

    SELECT COALESCE(SUM(jt.amount), 0), COUNT(*)
      INTO v_paid, v_count
      FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
            amount DECIMAL(12,2) PATH '$.amount'
      )) AS jt;

    IF v_paid > v_total THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payments exceed the sale total';
    END IF;

    IF v_count = 0 THEN
        SET v_payment_method = 'cash';
    ELSEIF v_count = 1 THEN
        SELECT jt.method INTO v_payment_method
          FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
                method VARCHAR(20) PATH '$.method'
          )) AS jt
          LIMIT 1;
    ELSE
        SET v_payment_method = 'mixed';
    END IF;

    SET v_payment_status = CASE
        WHEN v_paid >= v_total THEN 'paid'
        WHEN v_paid > 0 THEN 'partial'
        ELSE 'pending'
    END;

    SET v_invoice = CONCAT('INV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-',
        LPAD((SELECT COALESCE(MAX(id), 0) + 1 FROM sales), 5, '0'));

    INSERT INTO sales (invoice_no, car_id, customer_id, user_id, sale_price, discount,
                       total_amount, payment_method, payment_status, sale_date, notes, created_at, updated_at)
    VALUES (v_invoice, p_car_id, p_customer_id, p_user_id, p_sale_price, COALESCE(p_discount, 0),
            v_total, v_payment_method, v_payment_status, CURDATE(), p_notes, NOW(), NOW());

    SET p_sale_id = LAST_INSERT_ID();

    INSERT INTO payments (sale_id, amount, method, reference, paid_at, created_at, updated_at)
    SELECT p_sale_id, jt.amount, COALESCE(jt.method, 'cash'), jt.reference, NOW(), NOW(), NOW()
      FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
            method VARCHAR(20) PATH '$.method',
            amount DECIMAL(12,2) PATH '$.amount',
            reference VARCHAR(80) PATH '$.reference'
      )) AS jt;

    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = p_car_id;
END
SQL);
    }

    public function down(): void
    {
        if ($this->isPostgres()) {
            return;
        }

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
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
