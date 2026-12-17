<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MinutesOfMeetingController;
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
    Route::apiResource('/users', UserManagementController::class);

    Route::post('/chatbot/ask', [ChatbotController::class, 'ask']);

    Route::get('/settings', [SettingController::class, 'index']);

    Route::apiResource('/projects', ProjectController::class);
    Route::put('/project-tasks/{id}/status', [ProjectTaskController::class, 'updateStatus']);
    Route::put('/project-tasks/{id}/progress', [ProjectTaskController::class, 'updateProgress']);
});
