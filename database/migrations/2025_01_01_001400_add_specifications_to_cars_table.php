<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->unsignedSmallInteger('torque')->nullable()->after('horsepower');
            $table->decimal('acceleration', 3, 1)->nullable()->after('torque');
            $table->unsignedSmallInteger('top_speed')->nullable()->after('acceleration');
            $table->string('drivetrain', 30)->nullable()->after('top_speed');
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['torque', 'acceleration', 'top_speed', 'drivetrain']);
        });
    }
};
