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
use App\Http\Controllers\Api\ProjectDocumentController;
use App\Http\Controllers\Api\ProjectTaskController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/auth/google', [AuthController::class, 'google']);

// Tujuan signed URL dokumen project: tanpa Bearer, diautentikasi oleh signature
// + masa berlaku (lihat Api\ProjectDocumentController::downloadUrl).
Route::get('/media/project-documents/{document}', [ProjectDocumentController::class, 'serveSigned'])
    ->middleware('signed')
    ->whereNumber('document')
    ->name('api.project-documents.file');

Route::get('/media/mom-attachments/{id}/{filename}', [MinutesOfMeetingController::class, 'serveSignedAttachment'])
    ->middleware('signed')
    ->whereNumber('id')
    ->name('api.mom-attachments.file');

// Tujuan signed URL streaming audio: tanpa Bearer, diautentikasi oleh signature
// + masa berlaku (lihat Api\AudioTrackController::streamUrl).
Route::get('/media/audio-tracks/{id}/stream', [AudioTrackController::class, 'serveSignedStream'])
    ->middleware('signed')
    ->whereNumber('id')
    ->name('api.audio-track.stream');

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

        Route::get('/minutes-of-meeting/{id}/pdf', [MinutesOfMeetingController::class, 'downloadPdf'])
            ->whereNumber('id');
        Route::get('/minutes-of-meeting/{id}/attachments/{filename}/url', [MinutesOfMeetingController::class, 'attachmentUrl'])
            ->whereNumber('id');
        Route::get('/minutes-of-meeting/{id}/attachments/{filename}', [MinutesOfMeetingController::class, 'downloadAttachment'])
            ->whereNumber('id');
    });

    Route::apiResource('/clients', ClientController::class);

    // Baca daftar user hanya admin/manager; detail user tetap memakai UserPolicy
    // (staff boleh melihat profilnya sendiri).
    // Pilihan user ringkas (id, nama, role) untuk form seperti peserta MoM.
    Route::get('/users/options', [UserManagementController::class, 'options']);

    Route::apiResource('/users', UserManagementController::class)->except(['show'])->middleware('api.role:admin,manager');
    Route::apiResource('/users', UserManagementController::class)->only(['show']);

    Route::middleware('api.role:admin,manager')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show'])->whereNumber('id');
    });

    Route::post('/chatbot/ask', [ChatbotController::class, 'ask']);
    Route::get('/chatbot/conversations', [ChatbotController::class, 'conversations']);
    Route::post('/chatbot/conversations', [ChatbotController::class, 'createConversation']);
    Route::get('/chatbot/conversations/{id}', [ChatbotController::class, 'showConversation'])->whereNumber('id');
    Route::delete('/chatbot/conversations/{id}', [ChatbotController::class, 'destroyConversation'])->whereNumber('id');
    Route::delete('/chatbot/history', [ChatbotController::class, 'clearHistory']);

    Route::get('/settings', [SettingController::class, 'index']);

    Route::get('/settings/preferences', [SettingController::class, 'preferences']);
    Route::put('/settings/preferences', [SettingController::class, 'updatePreferences']);
    Route::delete('/settings/preferences', [SettingController::class, 'resetPreferences']);

    Route::middleware('api.role:admin,manager')->group(function () {
        Route::get('/settings/app', [SettingController::class, 'appIndex']);
        Route::post('/settings/app', [SettingController::class, 'appStore']);
        Route::get('/settings/app/{id}', [SettingController::class, 'appShow'])->whereNumber('id');
        Route::put('/settings/app/{id}', [SettingController::class, 'appUpdate'])->whereNumber('id');
        Route::delete('/settings/app/{id}', [SettingController::class, 'appDestroy'])->whereNumber('id');
    });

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

    Route::get('/projects/{project}/documents/{document}/download', [ProjectDocumentController::class, 'download'])
        ->whereNumber(['project', 'document']);
    Route::get('/projects/{project}/documents/{document}/download-url', [ProjectDocumentController::class, 'downloadUrl'])
        ->whereNumber(['project', 'document']);
    Route::delete('/projects/{project}/documents/{document}', [ProjectDocumentController::class, 'destroy'])
        ->middleware('api.role:admin,manager')
        ->whereNumber(['project', 'document']);
    Route::put('/project-tasks/{id}/status', [ProjectTaskController::class, 'updateStatus']);
    Route::put('/project-tasks/{id}/progress', [ProjectTaskController::class, 'updateProgress']);
    Route::delete('/project-tasks/{id}', [ProjectTaskController::class, 'destroy'])
        ->middleware('api.role:admin,manager')
        ->whereNumber('id');

    Route::get('/audio-tracks', [AudioTrackController::class, 'index']);
    Route::post('/audio-tracks', [AudioTrackController::class, 'store']);
    Route::post('/audio-tracks/upload-url', [AudioTrackController::class, 'createUploadUrl']);
    Route::post('/audio-tracks/finalize', [AudioTrackController::class, 'finalizeUpload']);
    Route::put('/audio-tracks/order', [AudioTrackController::class, 'updateOrder']);
    Route::put('/audio-tracks/{id}', [AudioTrackController::class, 'update'])->whereNumber('id');
    Route::delete('/audio-tracks/{id}', [AudioTrackController::class, 'destroy'])->whereNumber('id');
    Route::get('/audio-tracks/{id}/stream', [AudioTrackController::class, 'stream'])->whereNumber('id');
    Route::get('/audio-tracks/{id}/stream-url', [AudioTrackController::class, 'streamUrl'])->whereNumber('id');

    Route::middleware('api.role:admin,manager')->group(function () {
        Route::get('/manager-report', [ManagerReportController::class, 'index']);
        Route::post('/manager-report/send', [ManagerReportController::class, 'sendToAdmin']);
    });
});
