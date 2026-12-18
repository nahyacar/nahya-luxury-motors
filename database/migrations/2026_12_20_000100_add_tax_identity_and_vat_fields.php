<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            // Where the car was purchased from decides the VAT track:
            // a private seller enables the profit (margin) track.
            $table->string('purchased_from', 20)->nullable()->after('cost_price');
            $table->date('purchase_date')->nullable()->after('purchased_from');
            $table->string('purchase_invoice_no', 40)->nullable()->after('purchase_date');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('entity_type', 20)->default('private')->after('full_name');
            $table->string('business_name', 160)->nullable()->after('entity_type');
            $table->string('business_number', 20)->nullable()->after('business_name');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->after('payment_status');
            $table->string('vat_track', 20)->default('standard')->after('status');
            $table->decimal('purchase_price', 12, 2)->nullable()->after('discount');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'vat_track', 'purchase_price', 'cancelled_at', 'cancel_reason']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['entity_type', 'business_name', 'business_number']);
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['purchased_from', 'purchase_date', 'purchase_invoice_no']);
        });
    }
};
