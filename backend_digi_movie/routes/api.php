
<?php

use App\Http\Controllers\Api\Admin\MovieController;
use App\Http\Controllers\Api\Admin\SeatGenerationController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\Admin\TmdbController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Staff\StaffPasswordController;
use App\Http\Controllers\Api\Admin\ShowtimeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PublicMovieController;
use App\Http\Controllers\Api\PublicCinemaController;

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

        // Movie Management
        Route::apiResource('movies', MovieController::class);

        // TMDB search
        Route::get('/tmdb/search', [TmdbController::class, 'search']);

        // TMDB detail
        Route::get('/tmdb/movies/{tmdbId}', [TmdbController::class, 'details']);

        // TMDB import
        Route::post('/tmdb/import', [TmdbController::class, 'import']);

        // TMDB sync
        Route::post('/tmdb/sync/{tmdbId}', [TmdbController::class, 'sync']);

        // Showtimes 
        Route::apiResource('showtimes', ShowtimeController::class);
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

Route::middleware(['auth:sanctum', 'role:STAFF'])
    ->prefix('staff')
    ->group(function () {

        // Allow staff to change temporary password
        Route::post(
            '/change-password',
            [StaffPasswordController::class, 'update']
        );

        Route::get(
            '/cinemas/{cinema}/access-check',
            function (\App\Models\Cinema $cinema) {
                return response()->json([
                    'message' => 'You have access to this cinema branch.',
                    'cinema_id' => $cinema->id,
                    'cinema_name' => $cinema->name,
                ]);
            }
        )->middleware('cinema.access');

        // Staff can access this route
        // even before changing password.
        // We will add change-password endpoint here in the next step.

        Route::middleware(['password.changed'])->group(function () {

            Route::get('/dashboard', function () {
                return response()->json([
                    'message' => 'Welcome to Staff Dashboard.',
                ]);
            });

        });
    });


/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/

Route::prefix('customer')
    ->middleware(['auth:sanctum', 'role:CUSTOMER'])
    ->group(function () {

        Route::get('/dashboard', function () {
            return response()->json([
                'message' => 'Welcome to Customer dashboard.',
                'role' => request()->user()->role,
            ]);
        });

        // Initialize booking payment
        Route::post('/payments', [PaymentController::class, 'store']);

    });

/*
|--------------------------------------------------------------------------
| Public Movie Routes
|--------------------------------------------------------------------------
*/

Route::get('/movies', [PublicMovieController::class, 'index']);

Route::get('/movies/{movie}', [PublicMovieController::class, 'show']);

Route::get('/cinemas', [PublicCinemaController::class, 'index']);

Route::get('/cinemas/{cinema}', [PublicCinemaController::class, 'show']);
