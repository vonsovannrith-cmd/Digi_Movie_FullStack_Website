
<?php

use App\Http\Controllers\Api\Admin\SeatGenerationController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

});

/*
|--------------------------------------------------------------------------
| Protected Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')
    ->middleware('auth:sanctum')
    ->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/me', [AuthController::class, 'me']);

    });

    /*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:ADMIN'])
    ->group(function () {

        Route::get('/dashboard', function() {
            return response()->json([
                'message' => 'Welcome to admin dashboard.',
                'role' => request()->user()->role,
            ]);
        });

        Route::post('/halls/{hall}/generate-seats', [SeatGenerationController::class, 'store']);

        Route::post('/staff', [StaffController::class, 'store']);
    });

/*
|--------------------------------------------------------------------------
| Super Admin System Settings Access Test
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:ADMIN', 'super-admin'])
    ->group(function () {
        Route::get('/system-settings/access-check', function () {
            return response()->json([
                'message' => 'Super Admin access granted.',
                'user' => request()->user()->full_name,
            ]);
        });
    });

/*
|--------------------------------------------------------------------------
| Staff Routes
|--------------------------------------------------------------------------
*/

Route::prefix('staff')
    ->middleware(['auth:sanctum', 'role:STAFF'])
    ->group(function() {
        Route::get('/dashboard', function() {
            return response()->json([
                'message' => 'Welcome to Staff dashboard.',
                'role' => request()->user()->role,
            ]);
        });
    });

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/

Route::prefix('customer')
    ->middleware(['auth:sanctum', 'role:CUSTOMER'])
    ->group(function() {
        Route::get('/dashboard', function() {
            return response()->json([
                'message' => 'Welcome to Customer dashboard.',
                'role' => request()->user()->role,
            ]);
        });
    });