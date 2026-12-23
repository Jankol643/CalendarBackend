<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ScheduledTaskController;
use App\Http\Controllers\TimezoneController;
use App\Services\ExportService;
use App\Services\ScheduleService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->group(static function (): void {
    // Core Calendar CRUD (/api/calendars, /api/calendars/{calendar})
    Route::apiResource('calendars', CalendarController::class);

    // Nested Events & Tasks (automatically scopes child models to the parent {calendar})
    Route::apiResource('calendars.events', EventController::class)->scoped();
    Route::apiResource('calendars.tasks', TaskController::class)->scoped();

    // Scheduled Tasks (moved inside auth:sanctum for security)
    Route::prefix('calendars/{calendar}/scheduled-tasks')->group(static function (): void {
        Route::get('/', [ScheduledTaskController::class, 'getAll']);
        Route::get('/by-upload', [ScheduledTaskController::class, 'getByUploadId']);
        Route::get('/by-date-range', [ScheduledTaskController::class, 'getByDateRange']);
    });

    // Scheduling, Import & Export
    Route::get('/schedule', [ScheduleService::class, 'schedule']);
    Route::post('/csv-import', [CsvImportController::class, 'readFromCSV']);
    Route::get('/export', [ExportService::class, 'exportEntries']);

    // Auth session endpoints
    Route::prefix('auth')->group(static function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Authentication routes
Route::prefix('auth')->group(static function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/google', [GoogleAuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

Route::get('/timezones', [TimezoneController::class, 'getTimezones']);
