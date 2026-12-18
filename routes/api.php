<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AudioTrackController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ManagerReportController;
use App\Http\Controllers\Api\MinutesOfMeetingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectTaskController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/auth/google', [AuthController::class, 'google']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::put('/dashboard/targets/{id}/toggle', [DashboardController::class, 'toggleTargetTask']);

    Route::name('api.')->group(function () {
        Route::apiResource('/minutes-of-meeting', MinutesOfMeetingController::class);
    });

    Route::apiResource('/clients', ClientController::class);

    // Baca daftar user hanya admin/manager; detail user tetap memakai UserPolicy
    // (staff boleh melihat profilnya sendiri).
    Route::apiResource('/users', UserManagementController::class)->except(['show'])->middleware('api.role:admin,manager');
    Route::apiResource('/users', UserManagementController::class)->only(['show']);

    Route::middleware('api.role:admin,manager')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show'])->whereNumber('id');
    });

    Route::post('/chatbot/ask', [ChatbotController::class, 'ask']);

    Route::get('/settings', [SettingController::class, 'index']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto']);
    Route::delete('/profile/banner', [ProfileController::class, 'deleteBanner']);
    Route::get('/profile/{id}', [ProfileController::class, 'showUser'])->whereNumber('id');

    Route::get('/notifications', [NotificationController::class, 'unread']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->whereNumber('id');

    Route::apiResource('/projects', ProjectController::class)->only(['index', 'show']);
    Route::apiResource('/projects', ProjectController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('api.role:admin,manager');
    Route::put('/project-tasks/{id}/status', [ProjectTaskController::class, 'updateStatus']);
    Route::put('/project-tasks/{id}/progress', [ProjectTaskController::class, 'updateProgress']);

    Route::get('/audio-tracks', [AudioTrackController::class, 'index']);
    Route::post('/audio-tracks', [AudioTrackController::class, 'store']);
    Route::put('/audio-tracks/order', [AudioTrackController::class, 'updateOrder']);
    Route::put('/audio-tracks/{id}', [AudioTrackController::class, 'update'])->whereNumber('id');
    Route::delete('/audio-tracks/{id}', [AudioTrackController::class, 'destroy'])->whereNumber('id');

    Route::middleware('api.role:admin,manager')->group(function () {
        Route::get('/manager-report', [ManagerReportController::class, 'index']);
        Route::post('/manager-report/send', [ManagerReportController::class, 'sendToAdmin']);
    });
});
