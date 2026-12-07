<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE car_models ALTER COLUMN body_type DROP NOT NULL');
            DB::statement('ALTER TABLE car_models ALTER COLUMN body_type DROP DEFAULT');

            return;
        }

        Schema::table('car_models', function (Blueprint $table) {
            $table->enum('body_type', ['sedan', 'suv', 'coupe', 'convertible', 'hatchback', 'pickup'])
                ->nullable()
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("UPDATE car_models SET body_type = 'sedan' WHERE body_type IS NULL");
            DB::statement("ALTER TABLE car_models ALTER COLUMN body_type SET DEFAULT 'sedan'");
            DB::statement('ALTER TABLE car_models ALTER COLUMN body_type SET NOT NULL');

            return;
        }

        Schema::table('car_models', function (Blueprint $table) {
            $table->enum('body_type', ['sedan', 'suv', 'coupe', 'convertible', 'hatchback', 'pickup'])
                ->nullable(false)
                ->default('sedan')
                ->change();
        });
    }
};
