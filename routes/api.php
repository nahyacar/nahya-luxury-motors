<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // ---------- Public endpoints ----------
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::get('cars', [CarController::class, 'index']);
    Route::get('cars/{car}', [CarController::class, 'show']);
    Route::get('brands', [BrandController::class, 'index']);

    Route::post('inquiries', [InquiryController::class, 'store']);

    // ---------- Admin endpoints ----------
    Route::middleware(['auth:sanctum', 'admin', 'audit.context'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::apiResource('cars', CarController::class)->except(['index', 'show']);
        Route::post('cars/{car}/images', [CarController::class, 'uploadImages']);
        Route::delete('cars/{car}/images/{image}', [CarController::class, 'destroyImage']);

        Route::post('brands', [BrandController::class, 'store']);

        Route::apiResource('customers', CustomerController::class);

        Route::get('sales', [SaleController::class, 'index']);
        Route::get('sales/{sale}', [SaleController::class, 'show']);
        Route::post('sales', [SaleController::class, 'store']);

        Route::get('inquiries', [InquiryController::class, 'index']);
        Route::patch('inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus']);

        Route::get('reports/dashboard', [ReportController::class, 'dashboard']);
        Route::get('reports/inventory', [ReportController::class, 'inventory']);
        Route::get('reports/sales', [ReportController::class, 'salesSummary']);
        Route::get('reports/monthly', [ReportController::class, 'monthly']);
        Route::get('reports/monthly-procedure', [ReportController::class, 'monthlyProcedure']);
        Route::get('reports/brand-stock/{brandId}', [ReportController::class, 'brandStock']);
        Route::get('reports/customer-purchases', [ReportController::class, 'customerPurchases']);
        Route::get('audit-logs', [ReportController::class, 'auditLogs']);
    });
});
