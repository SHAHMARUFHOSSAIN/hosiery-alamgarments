<?php

use App\Http\Controllers\Admin\TodayReportController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CardPaymentController;
use App\Http\Controllers\Crm\CustomerGeoAnalyticsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DueController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PreviousDueController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\TodaySalesReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');

    Route::prefix('customers')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::put('/{customer}/opening-balance', [CustomerController::class, 'updateOpeningBalance'])->name('customers.opening-balance');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/', fn () => redirect()->route('crm.geo.overview'))->name('index');

        Route::prefix('geo-analytics')->name('geo.')->group(function () {
            Route::get('/', [CustomerGeoAnalyticsController::class, 'overview'])->name('overview');
            Route::get('/map', [CustomerGeoAnalyticsController::class, 'map'])->name('map');
            Route::get('/divisions', [CustomerGeoAnalyticsController::class, 'divisions'])->name('divisions');
            Route::get('/districts', [CustomerGeoAnalyticsController::class, 'districts'])->name('districts');
            Route::get('/upazilas', [CustomerGeoAnalyticsController::class, 'upazilas'])->name('upazilas');
            Route::get('/locations', [CustomerGeoAnalyticsController::class, 'locations'])->name('locations');
            Route::get('/market-opportunity', [CustomerGeoAnalyticsController::class, 'marketOpportunity'])->name('opportunity');
            Route::get('/sales-territory', [CustomerGeoAnalyticsController::class, 'territory'])->name('territory');
            Route::get('/marketing', [CustomerGeoAnalyticsController::class, 'marketing'])->name('marketing');
            Route::get('/data-quality', [CustomerGeoAnalyticsController::class, 'dataQuality'])->name('quality');
            Route::get('/reports', [CustomerGeoAnalyticsController::class, 'reports'])->name('reports');
            Route::get('/export', [CustomerGeoAnalyticsController::class, 'export'])->name('export');
            Route::get('/options/districts/{division}', [CustomerGeoAnalyticsController::class, 'districtOptions'])->name('district-options');
            Route::get('/options/upazilas/{district}', [CustomerGeoAnalyticsController::class, 'upazilaOptions'])->name('upazila-options');
            Route::patch('/customers/{customer}/location', [CustomerGeoAnalyticsController::class, 'updateLocation'])->name('customers.location');
        });
    });

    Route::prefix('banks')->group(function () {
        Route::get('/', [BankController::class, 'index'])->name('banks.index');
        Route::get('/search', [BankController::class, 'search'])->name('banks.search');
        Route::post('/', [BankController::class, 'store'])->name('banks.store');
        Route::put('/{bank}', [BankController::class, 'update'])->name('banks.update');
        Route::delete('/{bank}', [BankController::class, 'destroy'])->name('banks.destroy');
    });

    Route::prefix('products')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('products.index');
        Route::get('/catalog', [ProductController::class, 'catalog'])->name('products.catalog');
        Route::get('/returns', [ProductController::class, 'returns'])->name('products.returns');
        Route::get('/search', [ProductController::class, 'search'])->name('products.search');
        Route::post('/categories', [ProductController::class, 'storeCategory'])->name('products.categories.store');
        Route::post('/subcategories', [ProductController::class, 'storeSubCategory'])->name('products.subcategories.store');
        Route::post('/', [ProductController::class, 'store'])->name('products.store');
        Route::put('/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    Route::prefix('bills')->group(function () {
        Route::get('/', [BillController::class, 'index'])->name('bills.index');
        Route::get('/create', [BillController::class, 'create'])->name('bills.create');
        Route::post('/', [BillController::class, 'store'])->name('bills.store');
        Route::get('/{bill}', [BillController::class, 'show'])->name('bills.show');
        Route::put('/{bill}/products', [BillController::class, 'updateProducts'])->name('bills.products.update');
        Route::get('/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
        Route::put('/{bill}', [BillController::class, 'update'])->name('bills.update');
        Route::delete('/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
    });

    Route::prefix('dues')->group(function () {
        Route::get('/', [DueController::class, 'index'])->name('dues.index');
        Route::get('/daily-report', [DueController::class, 'dailyReport'])->name('dues.daily-report');
        Route::get('/checks-report', [DueController::class, 'checksReport'])->name('dues.checks-report');
        Route::get('/tt-report', [DueController::class, 'ttReport'])->name('dues.tt-report');
        Route::get('/cash-report', [DueController::class, 'cashReport'])->name('dues.cash-report');
        Route::post('/mark-paid/{id}', [DueController::class, 'markPaid'])->name('dues.mark-paid');
        Route::post('/add-payment', [DueController::class, 'addPayment'])->name('dues.add-payment');
        Route::post('/encash/{id}', [DueController::class, 'encashCheck'])->name('dues.encash');
        Route::post('/due-encash', [DueController::class, 'dueEncashCheck'])->name('dues.due-encash');
        Route::post('/prev-due-encash', [DueController::class, 'prevDueEncashCheck'])->name('dues.prev-due-encash');
    });

    Route::prefix('card-payments')->group(function () {
        Route::get('/', [CardPaymentController::class, 'index'])->name('card-payments.index');
        Route::post('/encash/{id}', [CardPaymentController::class, 'encash'])->name('card-payments.encash');
    });

    Route::resource('previous-dues', PreviousDueController::class);
    Route::post('/previous-dues/add-payment', [PreviousDueController::class, 'addPayment'])->name('previous-dues.add-payment');

    Route::prefix('imports')->group(function () {
        Route::get('/', [ImportController::class, 'index'])->name('imports.index');
        Route::post('/preview', [ImportController::class, 'preview'])->name('imports.preview');
        Route::post('/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');
        Route::get('/history', [ImportController::class, 'history'])->name('imports.history');
        Route::get('/sample/{type}', [ImportController::class, 'downloadSample'])->name('imports.sample');
    });

    Route::prefix('user-reports')->group(function () {
        Route::get('/', [UserReportController::class, 'index'])->name('user-reports.index');
        Route::get('/sales', [UserReportController::class, 'sales'])->name('user-reports.sales');
        Route::get('/dues', [UserReportController::class, 'dues'])->name('user-reports.dues');
        Route::get('/today-sales', [TodaySalesReportController::class, 'index'])->name('user-reports.today-sales');
        Route::post('/today-sales/close', [TodaySalesReportController::class, 'close'])->name('user-reports.today-sales.close');
    });

    Route::get('/cheque/{path}', StorageController::class)
        ->where('path', '.*')
        ->name('cheque.show');

    Route::middleware(['admin'])->group(function () {
        Route::delete('/admin/bills/bulk-destroy', [BillController::class, 'bulkDestroy'])->name('bills.bulk-destroy');
        Route::delete('/admin/bills/destroy-by-date', [BillController::class, 'destroyByDate'])->name('bills.destroy-by-date');
        Route::get('/today-report', [TodayReportController::class, 'index'])->name('admin.today-report');
        Route::get('/today-report/users/{user}/bills', [TodayReportController::class, 'userBills'])->name('admin.today-report.user-bills');

        Route::delete('/imports/{importLog}', [ImportController::class, 'destroy'])->name('imports.destroy');
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('users.index');
            Route::get('/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/', [UserController::class, 'store'])->name('users.store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });

        Route::prefix('reports')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/sales', [ReportController::class, 'sales'])->name('reports.sales');
            Route::get('/dues', [ReportController::class, 'dues'])->name('reports.dues');
            Route::get('/analytics', [ReportController::class, 'analytics'])->name('reports.analytics');
            Route::get('/previous-dues', [ReportController::class, 'previousDue'])->name('reports.previous-dues');
            Route::get('/inactive-customers', [ReportController::class, 'inactiveCustomers'])->name('reports.inactive-customers');
            Route::get('/inactive-customers/export', [ExportController::class, 'inactiveCustomers'])->name('export.inactive-customers');
            Route::get('/resources', [ReportController::class, 'resources'])->name('reports.resources');
        });

        Route::prefix('export')->group(function () {
            Route::get('/bills', [ExportController::class, 'bills'])->name('export.bills');
            Route::get('/dues', [ExportController::class, 'dues'])->name('export.dues');
            Route::get('/customers', [ExportController::class, 'customers'])->name('export.customers');
            Route::get('/customer/{customer}', [ExportController::class, 'customer'])->name('export.customer');
            Route::get('/previous-dues', [ExportController::class, 'previousDues'])->name('export.previous-dues');
        });

        Route::prefix('settings')->group(function () {
            Route::get('/', [SettingsController::class, 'index'])->name('settings.index');
            Route::get('/users', [SettingsController::class, 'users'])->name('settings.users');
            Route::post('/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
            Route::put('/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
            Route::delete('/users/{user}', [SettingsController::class, 'deleteUser'])->name('settings.users.delete');
            Route::get('/system-info', [SettingsController::class, 'systemInfo'])->name('settings.system-info');
            Route::get('/data', [SettingsController::class, 'dataManagement'])->name('settings.data');
            Route::get('/company', [SettingsController::class, 'company'])->name('settings.company');
            Route::post('/company', [SettingsController::class, 'updateCompany'])->name('settings.company.update');
            Route::delete('/bills/{bill}', [SettingsController::class, 'deleteBill'])->name('settings.bills.delete');
            Route::put('/bills/{bill}', [SettingsController::class, 'editBill'])->name('settings.bills.update');
            Route::delete('/customers/{customer}', [SettingsController::class, 'deleteCustomer'])->name('settings.customers.delete');
            Route::put('/customers/{customer}', [SettingsController::class, 'editCustomer'])->name('settings.customers.update');
            Route::delete('/dues/{due}', [SettingsController::class, 'deleteDue'])->name('settings.dues.delete');
            Route::put('/dues/{due}', [SettingsController::class, 'editDue'])->name('settings.dues.update');
        });
    });
});

require __DIR__.'/auth.php';
