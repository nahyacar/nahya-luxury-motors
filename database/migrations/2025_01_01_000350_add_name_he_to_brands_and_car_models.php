<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('name_he', 80)->nullable()->after('name');
        });

        Schema::table('car_models', function (Blueprint $table) {
            $table->string('name_he', 100)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('car_models', function (Blueprint $table) {
            $table->dropColumn('name_he');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('name_he');
        });
    }
};
