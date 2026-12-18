<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('type', 40);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['year', 'type']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('documents')->nullOnDelete();

            $table->string('type', 40);
            $table->string('status', 20)->default('issued');
            $table->string('driver', 20)->default('internal');

            $table->unsignedSmallInteger('sequence_year');
            $table->unsignedInteger('number');
            $table->string('number_display', 40)->unique();

            $table->timestamp('issued_at');
            $table->date('sale_date');

            $table->string('vat_track', 20)->default('standard');
            $table->decimal('vat_rate', 5, 2)->default(18);
            $table->decimal('gross_total', 12, 2);
            $table->decimal('net_total', 12, 2);
            $table->decimal('vat_amount', 12, 2);

            $table->decimal('margin_purchase', 12, 2)->nullable();
            $table->decimal('margin_gross', 12, 2)->nullable();
            $table->decimal('margin_net', 12, 2)->nullable();
            $table->decimal('margin_vat', 12, 2)->nullable();

            $table->string('allocation_number', 20)->nullable();
            $table->string('allocation_status', 20)->default('not_required');
            $table->timestamp('allocation_requested_at')->nullable();

            $table->json('seller_snapshot');
            $table->json('customer_snapshot');
            $table->json('car_snapshot');

            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'sequence_year', 'number']);
            $table->index('issued_at');
            $table->index(['sale_id', 'type']);
            $table->index('status');
        });

        Schema::create('document_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('receipt_document_id')
                ->nullable()
                ->after('reference')
                ->constrained('documents')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('receipt_document_id');
        });

        Schema::dropIfExists('document_events');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_sequences');
    }
};
