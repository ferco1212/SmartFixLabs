<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\RepairsController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\EcommerceController;
use App\Http\Controllers\QuotesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PresenceController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\LandingController;

// Health Check para Azure App Service
Route::get('/health', function () {
    return response('OK', 200);
});

Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('sitemap');
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/profile/{user}', [LandingController::class, 'showPublicProfile'])->name('profile.public');
Route::view('/terminos', 'legal.terms')->name('legal.terms');
Route::view('/privacidad', 'legal.privacy')->name('legal.privacy');
Route::get('/tiendas', [App\Http\Controllers\StoreController::class, 'index'])->name('store.index');
Route::get('/tienda/{slug}', [App\Http\Controllers\StoreController::class, 'show'])->name('store.show');
Route::get('/track', [TrackingController::class, 'index'])->name('tracking.index');
Route::post('/track', [TrackingController::class, 'search'])
    ->middleware('throttle:20,1')
    ->name('tracking.search');
Route::get('/track/{trackingCode}', [TrackingController::class, 'show'])
    ->where('trackingCode', '[A-Za-z0-9\-]+')
    ->middleware('throttle:30,1')
    ->name('tracking.show');
Route::post('/track/{trackingCode}/verify', [TrackingController::class, 'verify'])
    ->where('trackingCode', '[A-Za-z0-9\-]+')
    ->middleware('throttle:20,1')
    ->name('tracking.verify');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/api/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:8,1');
Route::get('/password/recovery', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/password/recovery', [AuthController::class, 'recoverWithKey'])
    ->middleware('throttle:10,1')
    ->name('password.recover.key');

Route::middleware(['auth', 'license', 'restrict_scheduled', 'track_presence'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard_list')
        ->name('dashboard');

    Route::get('/reception', [ReceptionController::class, 'index'])
        ->middleware('permission:reception_list')
        ->name('reception.index');
    
    Route::get('/api/customers/search', [CustomerController::class, 'apiSearch'])
        ->middleware('permission:reception_list')
        ->name('api.customers.search');
    Route::resource('customers', CustomerController::class)
        ->middleware('permission:reception_list');

    Route::post('/reception', [ReceptionController::class, 'store'])
        ->middleware('permission:reception_create')
        ->name('reception.store');

    Route::get('/api/history-lookup', [ReceptionController::class, 'historyLookup'])->name('api.history.lookup');
    Route::get('/api/imei-lookup', [ReceptionController::class, 'lookupImei'])->name('api.imei.lookup');
    Route::get('/api/brands/{brand}/models', [ReceptionController::class, 'getModels'])->name('api.brands.models');

    Route::get('/repairs', [RepairsController::class, 'index'])
        ->middleware('permission:repairs_list')
        ->name('repairs.index');
    Route::get('/repairs/my', [RepairsController::class, 'mine'])
        ->middleware('permission:repairs_list')
        ->name('repairs.mine');
    Route::get('/repairs/team', [RepairsController::class, 'team'])
        ->middleware('permission:repairs_list')
        ->name('repairs.team');
    Route::get('/repairs/{repair}', [RepairsController::class, 'show'])
        ->middleware('permission:repairs_list')
        ->name('repairs.show');
    Route::get('/repairs/{repair}/receipt', [RepairsController::class, 'receipt'])
        ->middleware('permission:repairs_list')
        ->name('repairs.receipt');
    Route::post('/repairs/status', [RepairsController::class, 'updateStatus'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.update.status');
    Route::post('/repairs/update', [RepairsController::class, 'update'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.update');
    Route::delete('/repairs/{repair}', [RepairsController::class, 'destroy'])
        ->middleware('permission:repairs_delete')
        ->name('repairs.destroy');
    Route::post('/repairs/{repair}/warranty', [RepairsController::class, 'createWarranty'])
        ->middleware('permission:reception_create')
        ->name('repairs.warranty');
    Route::post('/repairs/{repair}/parts', [RepairsController::class, 'addPart'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.parts.add');
    Route::delete('/repairs/{repair}/parts/{inventoryItem}', [RepairsController::class, 'removePart'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.parts.remove');

    // Payments
    Route::post('/repairs/{repair}/payments', [PaymentController::class, 'store'])
        ->middleware('permission:repairs_edit') // Optionally, a specific permission like 'payments_create'
        ->name('repairs.payments.store');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])
        ->middleware('permission:repairs_edit')
        ->name('payments.destroy');

    Route::get('/api/inventory/search', [InventoryController::class, 'apiSearch'])
        ->middleware('permission:inventory_list')
        ->name('api.inventory.search');

    Route::get('/inventory', [InventoryController::class, 'index'])
        ->middleware('permission:inventory_list')
        ->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])
        ->middleware('permission:inventory_create')
        ->name('inventory.store');
    Route::patch('/inventory/{item}', [InventoryController::class, 'update'])
        ->middleware('permission:inventory_edit')
        ->name('inventory.update');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])
        ->middleware('permission:inventory_delete')
        ->name('inventory.destroy');
    Route::get('/inventory/export', [InventoryController::class, 'export'])
        ->middleware('permission:inventory_list')
        ->name('inventory.export');

    Route::get('/ecommerce', [EcommerceController::class, 'index'])
        ->middleware('permission:ecommerce_list')
        ->name('ecommerce.index');
    Route::post('/ecommerce/products', [EcommerceController::class, 'store'])
        ->middleware('permission:ecommerce_create')
        ->name('ecommerce.store');
    Route::patch('/ecommerce/products/{onlineProduct}', [EcommerceController::class, 'update'])
        ->middleware('permission:ecommerce_edit')
        ->name('ecommerce.update');
    Route::delete('/ecommerce/products/{onlineProduct}', [EcommerceController::class, 'destroy'])
        ->middleware('permission:ecommerce_delete')
        ->name('ecommerce.destroy');
    Route::post('/ecommerce/sync', [EcommerceController::class, 'sync'])
        ->middleware('permission:ecommerce_edit')
        ->name('ecommerce.sync');
    Route::post('/ecommerce/checkout', [EcommerceController::class, 'checkout'])
        ->middleware('permission:ecommerce_create')
        ->name('ecommerce.checkout');

    Route::get('/quotes', [QuotesController::class, 'index'])
        ->middleware('permission:quotes_list')
        ->name('quotes.index');
    Route::post('/quotes', [QuotesController::class, 'store'])
        ->middleware('permission:quotes_create')
        ->name('quotes.store');
    Route::patch('/quotes/{quote}/status', [QuotesController::class, 'updateStatus'])
        ->middleware('permission:quotes_edit')
        ->name('quotes.status');
    Route::delete('/quotes/{quote}', [QuotesController::class, 'destroy'])
        ->middleware('permission:quotes_delete')
        ->name('quotes.destroy');
    Route::get('/quotes/{quote}/pdf', [QuotesController::class, 'pdf'])
        ->middleware('permission:quotes_list')
        ->name('quotes.pdf');

    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])
        ->name('reports.index');
    Route::get('/reports/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])
        ->name('reports.export.pdf');
        
    Route::get('/admin/reports/global', [\App\Http\Controllers\ReportController::class, 'globalStats'])
        ->middleware('role:super_admin')
        ->name('admin.reports.global');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/license', [SettingsController::class, 'license'])->name('settings.license');
    Route::post('/settings/license/claim', [SettingsController::class, 'claimLicense'])->name('settings.license.claim');
    Route::get('/settings/users', [SettingsController::class, 'users'])
        ->name('settings.users');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])
        ->name('settings.users.store');
    Route::patch('/settings/users/{id}/toggle', [SettingsController::class, 'toggleUserStatus'])
        ->name('settings.users.toggle');
    Route::patch('/settings/users/{id}/password', [SettingsController::class, 'resetUserPassword'])
        ->name('settings.users.password');
    Route::delete('/settings/users/{id}', [SettingsController::class, 'destroyUser'])
        ->name('settings.users.destroy');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])
        ->name('settings.profile.update');

    // Notificaciones
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all-read');
    Route::get('/notificaciones', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/presence/ping', [PresenceController::class, 'ping'])->name('presence.ping');

    Route::post('/repairs/transfers/request', [RepairsController::class, 'requestTransfer'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.transfers.request');
    Route::post('/repairs/transfers/{transferRequest}/decide', [RepairsController::class, 'decideTransfer'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.transfers.decide');
    Route::post('/repairs/transfers/{transferRequest}/cancel', [RepairsController::class, 'cancelTransfer'])
        ->middleware('permission:repairs_edit')
        ->name('repairs.transfers.cancel');

    Route::patch('/repairs/{repair}/legal-details', [RepairsController::class, 'updateLegalDetails'])
        ->name('repairs.update.legal');
});

Route::middleware(['auth', 'license', 'restrict_scheduled', 'track_presence'])->prefix('admin')->group(function () {
    Route::post('/licenses', [AdminController::class, 'storeLicense'])
        ->middleware('role:super_admin')
        ->name('admin.licenses.store');
    Route::patch('/licenses/{id}/toggle', [AdminController::class, 'toggleLicenseStatus'])
        ->middleware('role:super_admin')
        ->name('admin.licenses.toggle');
    Route::patch('/licenses/{id}/renew', [AdminController::class, 'renewLicense'])
        ->middleware('role:super_admin')
        ->name('admin.licenses.renew');
    Route::delete('/licenses/{id}', [AdminController::class, 'destroyLicense'])
        ->middleware('role:super_admin')
        ->name('admin.licenses.destroy');

    Route::get('/licenses', [AdminController::class, 'licenses'])
        ->middleware('role:super_admin')
        ->name('admin.licenses');

    Route::get('/roles', [RoleManagementController::class, 'index'])
        ->middleware(['role:super_admin', 'permission:roles_list'])
        ->name('admin.roles.index');
    Route::post('/roles', [RoleManagementController::class, 'store'])
        ->middleware(['role:super_admin', 'permission:roles_create'])
        ->name('admin.roles.store');
    Route::patch('/roles/{role}', [RoleManagementController::class, 'update'])
        ->middleware(['role:super_admin', 'permission:roles_edit'])
        ->name('admin.roles.update');
    Route::post('/roles/{role}/restore-defaults', [RoleManagementController::class, 'restoreDefaults'])
        ->middleware(['role:super_admin', 'permission:roles_edit'])
        ->name('admin.roles.restore_defaults');
    Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])
        ->middleware(['role:super_admin', 'permission:roles_delete'])
        ->name('admin.roles.destroy');

    Route::get('/users', [UserManagementController::class, 'index'])
        ->middleware(['role:super_admin', 'permission:users_list'])
        ->name('admin.users.index');
    Route::post('/users', [UserManagementController::class, 'store'])
        ->middleware(['role:super_admin', 'permission:users_create'])
        ->name('admin.users.store');
    Route::patch('/users/{user}', [UserManagementController::class, 'update'])
        ->middleware(['role:super_admin', 'permission:users_edit'])
        ->name('admin.users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
        ->middleware(['role:super_admin', 'permission:users_delete'])
        ->name('admin.users.destroy');
});
