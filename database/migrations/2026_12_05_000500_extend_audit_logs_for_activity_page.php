<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('description', 255)->nullable()->after('action');
            $table->string('user_agent', 500)->nullable()->after('ip_address');
            $table->index('created_at');
            $table->index('user_id');
        });

        if ($this->isPostgres()) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_sales_after_insert');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_sales_after_insert
AFTER INSERT ON sales
FOR EACH ROW
BEGIN
    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = NEW.car_id;

    INSERT INTO audit_logs (user_id, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (@audit_user_id, 'SALE', 'sales', NEW.id,
            CONCAT('Sale ', NEW.invoice_no),
            JSON_OBJECT(
                'invoice_no', NEW.invoice_no,
                'car_id', NEW.car_id,
                'total_amount', NEW.total_amount,
                'payment_method', NEW.payment_method,
                'payment_status', NEW.payment_status
            ),
            @audit_ip, @audit_user_agent, NOW());
END
SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_cars_price_audit
AFTER UPDATE ON cars
FOR EACH ROW
BEGIN
    IF OLD.price <> NEW.price OR OLD.status <> NEW.status THEN
        INSERT INTO audit_logs (user_id, action, table_name, record_id, description, old_values, new_values, ip_address, user_agent, created_at)
        VALUES (@audit_user_id, 'UPDATE', 'cars', NEW.id,
                CONCAT('Car updated: ', NEW.stock_no),
                JSON_OBJECT('price', OLD.price, 'status', OLD.status),
                JSON_OBJECT('price', NEW.price, 'status', NEW.status),
                @audit_ip, @audit_user_agent, NOW());
    END IF;
END
SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_inquiries_after_insert
AFTER INSERT ON inquiries
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (NULL, 'INQUIRY', 'inquiries', NEW.id,
            CONCAT('Inquiry from ', NEW.name),
            JSON_OBJECT('name', NEW.name, 'phone', NEW.phone, 'car_id', NEW.car_id),
            @audit_ip, @audit_user_agent, NOW());
END
SQL);
    }

    public function down(): void
    {
        if ($this->isPostgres()) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropIndex(['created_at']);
                $table->dropIndex(['user_id']);
                $table->dropColumn(['description', 'user_agent']);
            });

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_inquiries_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_cars_price_audit');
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

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['user_id']);
            $table->dropColumn(['description', 'user_agent']);
        });
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
