0<?php


use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'idle', 'throttle:api'])->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('lookups', LookupController::class);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read', [NotificationController::class, 'markRead']);

    // ── Документы
    Route::middleware('permission:documents.view')->group(function () {
        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::get('documents/{document}/files/{file}/download', [DocumentController::class, 'download'])->scopeBindings();
    });
    Route::middleware('permission:documents.create')->group(function () {
        Route::post('documents', [DocumentController::class, 'store']);
        Route::post('documents/{document}/files', [DocumentController::class, 'addVersion']);
    });
    Route::middleware('permission:documents.register')->group(function () {
        Route::post('documents/{document}/recognize', [DocumentController::class, 'recognize']);
        Route::post('documents/{document}/register', [DocumentController::class, 'register']);
    });
    Route::post('documents/{document}/route', [DocumentController::class, 'route'])
        ->middleware('permission:documents.register,assignments.assign');

    // ── Поручения
    Route::middleware('permission:assignments.view')->group(function () {
        Route::get('assignments', [AssignmentController::class, 'index']);
        Route::get('assignments/{assignment}', [AssignmentController::class, 'show']);
        Route::post('assignments/{assignment}/comments', [AssignmentController::class, 'comment']);
        Route::patch('assignments/{assignment}', [AssignmentController::class, 'update']);
    });
    Route::post('assignments', [AssignmentController::class, 'store'])->middleware('permission:assignments.assign');

    // ── Поиск
    Route::get('search', SearchController::class)->middleware('permission:search.use');

    // ── Аналитика
    Route::middleware('permission:analytics.view')->group(function () {
        Route::get('analytics/summary', [AnalyticsController::class, 'summary']);
        Route::get('analytics/export/assignments', [AnalyticsController::class, 'exportAssignments']);
    });

    // ── Администрирование и аудит
    Route::get('audit', AuditController::class)->middleware('permission:audit.view');
    Route::middleware('permission:admin.manage')->prefix('admin')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::patch('users/{user}', [UserController::class, 'update']);
        Route::get('system', SystemController::class);
    });
});
