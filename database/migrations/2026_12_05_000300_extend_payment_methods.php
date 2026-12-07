<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if ($this->isPostgres()) {
            DB::statement('ALTER TABLE sales DROP CONSTRAINT IF EXISTS sales_payment_method_check');
            DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_payment_method_check CHECK (payment_method IN ('cash', 'bank_transfer', 'installment', 'financing', 'check', 'card', 'mixed'))");

            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_method_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (method IN ('cash', 'bank_transfer', 'card', 'installment', 'financing', 'check'))");

            return;
        }

        DB::statement("ALTER TABLE sales MODIFY payment_method ENUM('cash', 'bank_transfer', 'installment', 'financing', 'check', 'card', 'mixed') NOT NULL DEFAULT 'cash'");
        DB::statement("ALTER TABLE payments MODIFY method ENUM('cash', 'bank_transfer', 'card', 'installment', 'financing', 'check') NOT NULL DEFAULT 'cash'");
    }

    public function down(): void
    {
        if ($this->isPostgres()) {
            DB::statement('ALTER TABLE sales DROP CONSTRAINT IF EXISTS sales_payment_method_check');
            DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_payment_method_check CHECK (payment_method IN ('cash', 'bank_transfer', 'installment', 'financing'))");

            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_method_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (method IN ('cash', 'bank_transfer', 'card', 'installment'))");

            return;
        }

        DB::statement("ALTER TABLE payments MODIFY method ENUM('cash', 'bank_transfer', 'card', 'installment') NOT NULL DEFAULT 'cash'");
        DB::statement("ALTER TABLE sales MODIFY payment_method ENUM('cash', 'bank_transfer', 'installment', 'financing') NOT NULL DEFAULT 'cash'");
    }

    private function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
};
