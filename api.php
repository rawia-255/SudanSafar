<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\TripController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\StateController;
use App\Http\Controllers\API\PaymentController;

/*
|--------------------------------------------------------------------------
| API Routes - Sudan Safers
|--------------------------------------------------------------------------
*/

// Public Routes
Route::prefix('v1')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register',         [AuthController::class, 'register']);
        Route::post('/login',            [AuthController::class, 'login']);
        Route::post('/forgot-password',  [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password',   [AuthController::class, 'resetPassword']);
    });

    // States (Sudanese states list)
    Route::get('/states', [StateController::class, 'index']);

    // Search trips (public)
    Route::get('/trips/search', [TripController::class, 'search']);
    Route::get('/trips/{id}',   [TripController::class, 'show']);

    // ----------------------------------------------------------------
    // Protected Routes (User)
    // ----------------------------------------------------------------
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // User profile
        Route::prefix('user')->group(function () {
            Route::get('/profile',         [UserController::class, 'profile']);
            Route::put('/profile',         [UserController::class, 'update']);
            Route::put('/change-password', [UserController::class, 'changePassword']);
        });

        // Bookings
        Route::prefix('bookings')->group(function () {
            Route::get('/',         [BookingController::class, 'index']);
            Route::post('/',        [BookingController::class, 'store']);
            Route::get('/{id}',     [BookingController::class, 'show']);
            Route::post('/{id}/cancel', [BookingController::class, 'cancel']);
        });

        // Payment
        Route::prefix('payments')->group(function () {
            Route::post('/',        [PaymentController::class, 'pay']);
            Route::get('/{id}',     [PaymentController::class, 'show']);
        });

        // Seat availability for a trip
        Route::get('/trips/{id}/seats', [TripController::class, 'seats']);

        // ----------------------------------------------------------------
        // Company Routes
        // ----------------------------------------------------------------
        Route::middleware('role:company')->prefix('company')->group(function () {
            Route::get('/dashboard',    [CompanyController::class, 'dashboard']);
            Route::get('/trips',        [CompanyController::class, 'trips']);
            Route::post('/trips',       [CompanyController::class, 'createTrip']);
            Route::put('/trips/{id}',   [CompanyController::class, 'updateTrip']);
            Route::delete('/trips/{id}',[CompanyController::class, 'deleteTrip']);
            Route::get('/bookings',     [CompanyController::class, 'bookings']);
            Route::get('/reports',      [CompanyController::class, 'reports']);
        });
        // ----------------------------------------------------------------
        // Driver Routes (المسارات الخاصة بالسائق)
        // ----------------------------------------------------------------
        Route::middleware('role:driver')->prefix('driver')->group(function () {
            Route::get('/current-trip', [App\Http\Controllers\API\DriverController::class, 'currentTrip']);
            Route::get('/trips/{id}/manifest', [App\Http\Controllers\API\DriverController::class, 'passengerManifest']);
        });
        // ----------------------------------------------------------------
        // Admin Routes
        // ----------------------------------------------------------------
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/dashboard',            [AdminController::class, 'dashboard']);

            // Users management
            Route::get('/users',                [AdminController::class, 'users']);
            Route::put('/users/{id}/toggle',    [AdminController::class, 'toggleUser']);
            Route::delete('/users/{id}',        [AdminController::class, 'deleteUser']);

            // Companies management
            Route::get('/companies',                    [AdminController::class, 'companies']);
            Route::put('/companies/{id}/approve',       [AdminController::class, 'approveCompany']);
            Route::put('/companies/{id}/block',         [AdminController::class, 'blockCompany']);
            Route::put('/companies/{id}/activate',      [AdminController::class, 'activateCompany']);
            Route::delete('/companies/{id}',            [AdminController::class, 'deleteCompany']);

            // Trips management
            Route::get('/trips',                [AdminController::class, 'trips']);
            Route::delete('/trips/{id}',        [AdminController::class, 'deleteTrip']);

            // Reports & Stats
            Route::get('/reports',              [AdminController::class, 'reports']);
        });
    });
});
