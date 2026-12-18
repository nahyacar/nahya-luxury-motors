<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CarController as AdminCarController;
use App\Http\Controllers\Admin\CarImageController as AdminCarImageController;
use App\Http\Controllers\Admin\CarLookupController as AdminCarLookupController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SaleController as AdminSaleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdvisorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/finance', [CatalogController::class, 'finance'])->name('finance');
Route::get('/accessibility', [CatalogController::class, 'accessibility'])->name('accessibility');
Route::get('/privacy', [CatalogController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [CatalogController::class, 'terms'])->name('legal.terms');
Route::post('/advisor', [AdvisorController::class, 'chat'])
    ->middleware('throttle:30,1')
    ->name('advisor.chat');
Route::get('/cars/{car}', [CatalogController::class, 'show'])->name('cars.show');
Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, config('app.available_locales', []), true), 404);

    session(['locale' => $locale]);

    return redirect()->back(302, [], route('home'));
})->name('language.switch');
Route::post('/inquiries', [LeadController::class, 'storeInquiry'])->name('inquiries.store');

Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin.web', 'audit.context'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('cars', [AdminCarController::class, 'index'])->name('cars.index');
    Route::get('cars/create', [AdminCarController::class, 'create'])->name('cars.create');
    Route::post('cars', [AdminCarController::class, 'store'])->name('cars.store');
    Route::post('cars/lookup-plate', AdminCarLookupController::class)->name('cars.lookup-plate');
    Route::get('cars/{car}/edit', [AdminCarController::class, 'edit'])->name('cars.edit');
    Route::put('cars/{car}', [AdminCarController::class, 'update'])->name('cars.update');
    Route::delete('cars/{car}', [AdminCarController::class, 'destroy'])->name('cars.destroy');

    Route::delete('cars/{car}/images/{image}', [AdminCarImageController::class, 'destroy'])->name('cars.images.destroy');
    Route::patch('cars/{car}/images/{image}/primary', [AdminCarImageController::class, 'primary'])->name('cars.images.primary');
    Route::patch('cars/{car}/images/{image}/move', [AdminCarImageController::class, 'move'])->name('cars.images.move');

    Route::get('sales', [AdminSaleController::class, 'index'])->name('sales.index');
    Route::get('sales/create', [AdminSaleController::class, 'create'])->name('sales.create');
    Route::post('sales', [AdminSaleController::class, 'store'])->name('sales.store');
    Route::get('sales/{sale}/invoice', [AdminSaleController::class, 'invoice'])->name('sales.invoice');
    Route::post('sales/{sale}/payments', [AdminSaleController::class, 'storePayment'])->name('sales.payments.store');
    Route::post('sales/{sale}/cancel', [AdminSaleController::class, 'cancel'])->name('sales.cancel');
    Route::post('sales/{sale}/issue-document', [AdminSaleController::class, 'issueDocument'])->name('sales.issue-document');

    Route::get('documents', [AdminDocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/export', [AdminDocumentController::class, 'export'])->name('documents.export');
    Route::get('documents/{document}/pdf', [AdminDocumentController::class, 'pdf'])->name('documents.pdf');

    Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::post('customers', [AdminCustomerController::class, 'store'])->name('customers.store');
    Route::post('customers/quick', [AdminSaleController::class, 'quickStoreCustomer'])->name('customers.quick');
    Route::get('customers/lookup', [AdminSaleController::class, 'lookupCustomer'])->name('customers.lookup');
    Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
    Route::delete('customers/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::patch('bookings/inquiries', [BookingController::class, 'updateInquiries'])->name('bookings.inquiries.update');

    Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');

    Route::middleware('super.admin')->group(function () {
        Route::put('customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');

        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::put('settings/identity', [SettingController::class, 'updateIdentity'])->name('settings.identity');
        Route::put('settings/colors', [SettingController::class, 'updateColors'])->name('settings.colors');
        Route::put('settings/logos', [SettingController::class, 'updateLogos'])->name('settings.logos');
        Route::put('settings/social', [SettingController::class, 'updateSocial'])->name('settings.social');
        Route::put('settings/tax', [SettingController::class, 'updateTax'])->name('settings.tax');
        Route::post('settings/test-email', [SettingController::class, 'sendTestEmail'])->name('settings.test-email');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
});
