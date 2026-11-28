<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\BrandingController as AdminBrandingController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeviceController as AdminDeviceController;
use App\Http\Controllers\Admin\DeviceModelController as AdminDeviceModelController;
use App\Http\Controllers\Admin\LiveMapController as AdminLiveMapController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\SimCardController as AdminSimCardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BrandingAssetController;
use App\Http\Controllers\Client\AlertController as ClientAlertController;
use App\Http\Controllers\Client\BrandingController as ClientBrandingController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\DriverController as ClientDriverController;
use App\Http\Controllers\Client\GeofenceController as ClientGeofenceController;
use App\Http\Controllers\Client\ReportController as ClientReportController;
use App\Http\Controllers\Client\SubscriptionController as ClientSubscriptionController;
use App\Http\Controllers\Client\TrackingController as ClientTrackingController;
use App\Http\Controllers\Client\VehicleController as ClientVehicleController;
use App\Http\Controllers\Client\UserController as ClientUserController;
use App\Http\Controllers\ComingSoonController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManifestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TrackPro GPS – web pages
|--------------------------------------------------------------------------
| guest        = only when NOT logged in (login page)
| auth         = must be logged in
| super.admin  = Super Admin only            (app/Http/Middleware/EnsureSuperAdmin.php)
| company.user = active user of an active company; also limits every query
|                to that company            (app/Http/Middleware/EnsureCompanyUser.php)
*/

Route::get('/', HomeController::class)->name('home');

// Portal logo and favicon (public, the login page needs them) – Branding update
// Installable app (PWA): manifest with the portal name and colour
Route::get('/manifest.webmanifest', ManifestController::class)->name('pwa.manifest');

Route::get('/branding/{type}', BrandingAssetController::class)->whereIn('type', ['logo', 'favicon'])->name('branding.asset');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    // Forgot password → email with a reset link (max 5 requests per minute per IP)
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// My account → Change password (every logged-in user)
Route::middleware('auth')->group(function () {
    Route::get('/account/password', [AccountController::class, 'editPassword'])->name('account.password');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:10,1')->name('account.password.update');
});

// ---------- A. Super Admin area ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'super.admin'])->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies');
    Route::get('/companies/create', [AdminCompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [AdminCompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}', [AdminCompanyController::class, 'edit'])->name('companies.edit');
    Route::put('/companies/{company}', [AdminCompanyController::class, 'update'])->name('companies.update');
    Route::post('/companies/{company}/suspend', [AdminCompanyController::class, 'suspend'])->name('companies.suspend');
    Route::post('/companies/{company}/activate', [AdminCompanyController::class, 'activate'])->name('companies.activate');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::post('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle');

    // Live map of all companies (Phase 5)
    Route::get('/live', [AdminLiveMapController::class, 'page'])->name('live');
    Route::get('/data/live', [AdminLiveMapController::class, 'data'])->name('live.data');

    // GPS devices (Phase 4)
    Route::get('/devices', [AdminDeviceController::class, 'index'])->name('devices');
    Route::get('/devices/create', [AdminDeviceController::class, 'create'])->name('devices.create');
    Route::post('/devices', [AdminDeviceController::class, 'store'])->name('devices.store');
    Route::get('/devices/{device}', [AdminDeviceController::class, 'show'])->name('devices.show');
    Route::put('/devices/{device}', [AdminDeviceController::class, 'update'])->name('devices.update');
    Route::post('/devices/{device}/lend', [AdminDeviceController::class, 'lend'])->name('devices.lend');
    Route::post('/devices/{device}/return', [AdminDeviceController::class, 'returnToStock'])->name('devices.return');
    Route::post('/devices/{device}/install', [AdminDeviceController::class, 'install'])->name('devices.install');
    Route::post('/devices/{device}/uninstall', [AdminDeviceController::class, 'uninstall'])->name('devices.uninstall');
    Route::post('/devices/{device}/status', [AdminDeviceController::class, 'setStatus'])->name('devices.status');
    Route::post('/devices/{device}/token', [AdminDeviceController::class, 'regenerateToken'])->name('devices.token');

    Route::get('/device-models', [AdminDeviceModelController::class, 'index'])->name('device-models');
    Route::post('/device-models', [AdminDeviceModelController::class, 'store'])->name('device-models.store');

    Route::get('/sims', [AdminSimCardController::class, 'index'])->name('sims');
    Route::get('/sims/create', [AdminSimCardController::class, 'create'])->name('sims.create');
    Route::post('/sims', [AdminSimCardController::class, 'store'])->name('sims.store');
    Route::get('/sims/{sim}/edit', [AdminSimCardController::class, 'edit'])->name('sims.edit');
    Route::put('/sims/{sim}', [AdminSimCardController::class, 'update'])->name('sims.update');

    // Plans and subscriptions (Phase 6)
    Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans');
    Route::get('/plans/create', [AdminPlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [AdminPlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{plan}', [AdminPlanController::class, 'destroy'])->name('plans.destroy');

    Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions');
    Route::get('/companies/{company}/subscription', [AdminSubscriptionController::class, 'company'])->name('subscriptions.company');
    Route::post('/companies/{company}/subscriptions', [AdminSubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::get('/subscriptions/{subscription}/edit', [AdminSubscriptionController::class, 'edit'])->name('subscriptions.edit');
    Route::put('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'update'])->name('subscriptions.update');
    Route::post('/subscriptions/{subscription}/renew', [AdminSubscriptionController::class, 'renew'])->name('subscriptions.renew');
    Route::post('/subscriptions/{subscription}/cancel', [AdminSubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

    // Branding: portal name, logo, colour (update 2)
    Route::get('/branding', [AdminBrandingController::class, 'edit'])->name('branding');
    Route::put('/branding', [AdminBrandingController::class, 'update'])->name('branding.update');

    foreach (['audit', 'settings'] as $page) {
        Route::get("/{$page}", ComingSoonController::class)->name($page)->defaults('area', 'admin');
    }
});

// ---------- B. Client (company) area ----------
Route::prefix('app')->name('client.')->middleware(['auth', 'company.user'])->group(function () {
    Route::get('/dashboard', ClientDashboardController::class)->name('dashboard');

    Route::get('/users', [ClientUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [ClientUserController::class, 'create'])->name('users.create');
    Route::post('/users', [ClientUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [ClientUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [ClientUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [ClientUserController::class, 'destroy'])->name('users.destroy');

    // Vehicles (Phase 4)
    Route::get('/vehicles', [ClientVehicleController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicles/create', [ClientVehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [ClientVehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}', [ClientVehicleController::class, 'show'])->name('vehicles.show');
    Route::get('/vehicles/{vehicle}/edit', [ClientVehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('/vehicles/{vehicle}', [ClientVehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [ClientVehicleController::class, 'destroy'])->name('vehicles.destroy');
    Route::post('/vehicles/{vehicle}/device', [ClientVehicleController::class, 'assignDevice'])->name('vehicles.device');
    Route::delete('/vehicles/{vehicle}/device', [ClientVehicleController::class, 'removeDevice'])->name('vehicles.device.remove');
    Route::post('/vehicles/{vehicle}/driver', [ClientVehicleController::class, 'assignDriver'])->name('vehicles.driver');

    // Drivers (Phase 4)
    Route::get('/drivers', [ClientDriverController::class, 'index'])->name('drivers.index');
    Route::get('/drivers/create', [ClientDriverController::class, 'create'])->name('drivers.create');
    Route::post('/drivers', [ClientDriverController::class, 'store'])->name('drivers.store');
    Route::get('/drivers/{driver}/edit', [ClientDriverController::class, 'edit'])->name('drivers.edit');
    Route::put('/drivers/{driver}', [ClientDriverController::class, 'update'])->name('drivers.update');
    Route::delete('/drivers/{driver}', [ClientDriverController::class, 'destroy'])->name('drivers.destroy');

    // Live tracking, trip history, route playback (Phase 5)
    Route::get('/live', [ClientTrackingController::class, 'live'])->name('live');
    Route::get('/data/live', [ClientTrackingController::class, 'liveData'])->name('live.data');
    Route::get('/trips', [ClientTrackingController::class, 'trips'])->name('trips');
    Route::get('/playback', [ClientTrackingController::class, 'playback'])->name('playback');
    Route::get('/data/vehicles/{vehicle}/track', [ClientTrackingController::class, 'trackData'])->name('track.data');

    // Geofences (Phase 6)
    Route::get('/geofences', [ClientGeofenceController::class, 'index'])->name('geofences.index');
    Route::get('/geofences/create', [ClientGeofenceController::class, 'create'])->name('geofences.create');
    Route::post('/geofences', [ClientGeofenceController::class, 'store'])->name('geofences.store');
    Route::get('/geofences/{geofence}/edit', [ClientGeofenceController::class, 'edit'])->name('geofences.edit');
    Route::put('/geofences/{geofence}', [ClientGeofenceController::class, 'update'])->name('geofences.update');
    Route::delete('/geofences/{geofence}', [ClientGeofenceController::class, 'destroy'])->name('geofences.destroy');

    // Alerts (Phase 6)
    Route::get('/alerts', [ClientAlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read-all', [ClientAlertController::class, 'readAll'])->name('alerts.read-all');
    Route::post('/alerts/{alert}/read', [ClientAlertController::class, 'read'])->name('alerts.read');
    Route::get('/data/alerts', [ClientAlertController::class, 'feed'])->name('alerts.feed');

    // Reports (Phase 6)
    Route::get('/reports', [ClientReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{format}', [ClientReportController::class, 'export'])->name('reports.export');

    // My subscription (Phase 6, read-only)
    Route::get('/subscription', [ClientSubscriptionController::class, 'show'])->name('subscription');

    // Company logo (update 2): Company Admins change it, every user of the company sees it
    Route::get('/branding', [ClientBrandingController::class, 'edit'])->name('branding');
    Route::put('/branding', [ClientBrandingController::class, 'update'])->name('branding.update');
    Route::get('/branding/logo', [ClientBrandingController::class, 'logo'])->name('branding.logo');

    foreach (['settings'] as $page) {
        Route::get("/{$page}", ComingSoonController::class)->name($page)->defaults('area', 'client');
    }
});
