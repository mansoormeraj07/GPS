<?php

use App\Http\Controllers\Api\Admin\CompanyController as AdminCompanyApi;
use App\Http\Controllers\Api\Admin\DeviceController as AdminDeviceApi;
use App\Http\Controllers\Api\Admin\SubscriptionController as AdminSubscriptionApi;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DriverController;
use App\Http\Controllers\Api\GeofenceController;
use App\Http\Controllers\Api\GpsDeviceController;
use App\Http\Controllers\Api\GpsPositionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Ingest\IngestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TrackPro GPS – REST API v1   (every address starts with /api/v1)
|--------------------------------------------------------------------------
| Log in with POST /api/v1/auth/login to receive a token, then send it as
|   Authorization: Bearer <token>
| on every other request. All responses are JSON.
|
| IDs in addresses are the random "id" values the API returns (e.g. 01JD3Q…).
| A record that belongs to another company always answers 404 Not found.
*/

Route::prefix('v1')->middleware('throttle:api')->group(function () {

    // ---- Authentication ----
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    // ---- Company API (company users only; every query limited to their company) ----
    Route::middleware(['auth:sanctum', 'company.user'])->group(function () {
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store']);
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
        Route::match(['put', 'patch'], '/vehicles/{vehicle}', [VehicleController::class, 'update']);
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);

        Route::put('/vehicles/{vehicle}/device', [VehicleController::class, 'assignDevice']);
        Route::delete('/vehicles/{vehicle}/device', [VehicleController::class, 'removeDevice']);
        Route::put('/vehicles/{vehicle}/driver', [VehicleController::class, 'assignDriver']);

        Route::get('/drivers', [DriverController::class, 'index']);
        Route::post('/drivers', [DriverController::class, 'store']);
        Route::get('/drivers/{driver}', [DriverController::class, 'show']);
        Route::match(['put', 'patch'], '/drivers/{driver}', [DriverController::class, 'update']);
        Route::delete('/drivers/{driver}', [DriverController::class, 'destroy']);

        Route::get('/vehicles/{vehicle}/positions', [GpsPositionController::class, 'forVehicle']);
        Route::get('/vehicles/{vehicle}/trips', [TrackingController::class, 'trips']);
        Route::get('/live', [TrackingController::class, 'live']);
        Route::get('/positions/latest', [GpsPositionController::class, 'latest']);
        Route::get('/positions/{position}', [GpsPositionController::class, 'show'])->whereNumber('position');

        Route::get('/gps-devices', [GpsDeviceController::class, 'index']);
        Route::get('/gps-devices/{device}', [GpsDeviceController::class, 'show']);

        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        // Phase 6: geofences, alerts, reports, own subscription
        Route::get('/geofences', [GeofenceController::class, 'index']);
        Route::post('/geofences', [GeofenceController::class, 'store']);
        Route::get('/geofences/{geofence}', [GeofenceController::class, 'show']);
        Route::match(['put', 'patch'], '/geofences/{geofence}', [GeofenceController::class, 'update']);
        Route::delete('/geofences/{geofence}', [GeofenceController::class, 'destroy']);

        Route::get('/alerts', [AlertController::class, 'index']);
        Route::post('/alerts/read-all', [AlertController::class, 'readAll']);
        Route::post('/alerts/{alert}/read', [AlertController::class, 'read']);

        Route::get('/reports/{type}', [ReportController::class, 'show']);
        Route::get('/subscription', [SubscriptionController::class, 'show']);
    });

    // ---- Super Admin API ----
    Route::prefix('admin')->middleware(['auth:sanctum', 'super.admin'])->group(function () {
        Route::get('/companies', [AdminCompanyApi::class, 'index']);
        Route::post('/companies', [AdminCompanyApi::class, 'store']);
        Route::get('/companies/{company}', [AdminCompanyApi::class, 'show']);
        Route::match(['put', 'patch'], '/companies/{company}', [AdminCompanyApi::class, 'update']);
        Route::post('/companies/{company}/suspend', [AdminCompanyApi::class, 'suspend']);
        Route::post('/companies/{company}/activate', [AdminCompanyApi::class, 'activate']);

        Route::get('/devices', [AdminDeviceApi::class, 'index']);
        Route::post('/devices', [AdminDeviceApi::class, 'store']);
        Route::get('/devices/{device}', [AdminDeviceApi::class, 'show']);
        Route::post('/devices/{device}/lend', [AdminDeviceApi::class, 'lend']);
        Route::post('/devices/{device}/return', [AdminDeviceApi::class, 'returnToStock']);

        // Phase 6: plans and subscriptions
        Route::get('/plans', [AdminSubscriptionApi::class, 'plans']);
        Route::get('/companies/{company}/subscriptions', [AdminSubscriptionApi::class, 'forCompany']);
        Route::post('/companies/{company}/subscriptions', [AdminSubscriptionApi::class, 'store']);
        Route::post('/subscriptions/{subscription}/renew', [AdminSubscriptionApi::class, 'renew']);
    });
});

/*
|--------------------------------------------------------------------------
| GPS DATA INGEST (devices and gateways – not people)
|--------------------------------------------------------------------------
| See app/Http/Controllers/Ingest/IngestController.php and config/gps_protocols.php
*/
Route::prefix('ingest/v1')->middleware('throttle:ingest')->group(function () {
    Route::post('/positions', [IngestController::class, 'trackpro']);
    Route::match(['get', 'post'], '/osmand/{token}', [IngestController::class, 'osmand']);
    Route::post('/traccar', [IngestController::class, 'traccar']);
    Route::get('/ping', [IngestController::class, 'ping']);
});
