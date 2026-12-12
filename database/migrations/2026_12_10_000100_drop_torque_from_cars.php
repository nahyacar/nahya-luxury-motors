<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cars', 'torque')) {
            return;
        }

        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn('torque');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('cars', 'torque')) {
            return;
        }

        Schema::table('cars', function (Blueprint $table) {
            $table->unsignedSmallInteger('torque')->nullable()->after('horsepower');
        });
    }
};
