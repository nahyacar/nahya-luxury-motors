<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('car_model_id')->nullable()->constrained('car_models')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stock_no', 30)->unique();
            $table->string('title', 160);
            $table->unsignedSmallInteger('year');
            $table->decimal('price', 12, 2);
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->unsignedInteger('mileage')->default(0);
            $table->enum('transmission', ['automatic', 'manual'])->default('automatic');
            $table->enum('fuel_type', ['petrol', 'diesel', 'hybrid', 'electric'])->default('petrol');
            $table->enum('body_type', ['sedan', 'suv', 'coupe', 'convertible', 'hatchback', 'pickup'])->default('sedan');
            $table->string('color', 40)->default('Black');
            $table->string('engine', 60)->nullable();
            $table->unsignedSmallInteger('horsepower')->nullable();
            $table->unsignedTinyInteger('seats')->default(5);
            $table->enum('condition', ['new', 'used'])->default('used');
            $table->text('description')->nullable();
            $table->enum('status', ['available', 'reserved', 'sold'])->default('available');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'price']);
            $table->index(['brand_id', 'status']);
            $table->index('year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
