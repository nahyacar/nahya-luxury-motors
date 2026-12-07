<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['description', 'description_en', 'description_he']);
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->text('description')->nullable()->after('condition');
            $table->text('description_en')->nullable()->after('description');
            $table->text('description_he')->nullable()->after('description_en');
        });
    }
};
