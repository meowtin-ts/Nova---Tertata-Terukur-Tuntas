<?php

use App\Http\Controllers\Api\AccessControlController;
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
        Route::middleware('api.permission:view_mom')->group(function () {
            Route::apiResource('/minutes-of-meeting', MinutesOfMeetingController::class)->only(['index', 'show']);

            Route::get('/minutes-of-meeting/{id}/pdf', [MinutesOfMeetingController::class, 'downloadPdf'])
                ->whereNumber('id');
            Route::get('/minutes-of-meeting/{id}/attachments/{filename}/url', [MinutesOfMeetingController::class, 'attachmentUrl'])
                ->whereNumber('id');
            Route::get('/minutes-of-meeting/{id}/attachments/{filename}', [MinutesOfMeetingController::class, 'downloadAttachment'])
                ->whereNumber('id');
        });

        Route::middleware('api.permission:manage_mom')->group(function () {
            Route::apiResource('/minutes-of-meeting', MinutesOfMeetingController::class)->only(['store', 'update', 'destroy']);
        });
    });

    Route::middleware('api.permission:view_clients')->group(function () {
        Route::apiResource('/clients', ClientController::class)->only(['index', 'show']);
    });
    Route::apiResource('/clients', ClientController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('api.permission:manage_clients');

    // Baca daftar user butuh izin view_users; detail user memakai UserPolicy
    // (staff boleh melihat profilnya sendiri).
    // Pilihan user ringkas (id, nama, role, kategori) untuk form seperti peserta MoM.
    Route::get('/users/options', [UserManagementController::class, 'options']);

    Route::apiResource('/users', UserManagementController::class)
        ->except(['show'])
        ->middleware('api.permission:view_users');
    Route::apiResource('/users', UserManagementController::class)->only(['show']);

    Route::middleware('api.permission:view_activity_logs')->group(function () {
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

    Route::middleware('api.permission:manage_settings')->group(function () {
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

    Route::middleware('api.permission:view_projects')->group(function () {
        Route::get('/projects/documents', [ProjectDocumentController::class, 'index']);

        Route::apiResource('/projects', ProjectController::class)->only(['index', 'show']);

        Route::get('/projects/{project}/documents/{document}/download', [ProjectDocumentController::class, 'download'])
            ->whereNumber(['project', 'document']);
        Route::get('/projects/{project}/documents/{document}/download-url', [ProjectDocumentController::class, 'downloadUrl'])
            ->whereNumber(['project', 'document']);
    });
    Route::apiResource('/projects', ProjectController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('api.permission:manage_projects');
    Route::delete('/projects/{project}/documents/{document}', [ProjectDocumentController::class, 'destroy'])
        ->middleware('api.permission:manage_projects')
        ->whereNumber(['project', 'document']);
    Route::put('/project-tasks/{id}/status', [ProjectTaskController::class, 'updateStatus'])
        ->middleware('api.permission:manage_tasks');
    Route::put('/project-tasks/{id}/progress', [ProjectTaskController::class, 'updateProgress'])
        ->middleware('api.permission:manage_tasks');
    Route::delete('/project-tasks/{id}', [ProjectTaskController::class, 'destroy'])
        ->middleware('api.permission:manage_projects')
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

    Route::get('/manager-report', [ManagerReportController::class, 'index'])
        ->middleware('api.permission:view_manager_report');
    Route::post('/manager-report/send', [ManagerReportController::class, 'sendToManager'])
        ->middleware('api.permission:send_manager_report');

    Route::middleware('api.permission:manage_permissions')->group(function () {
        Route::get('/access-control', [AccessControlController::class, 'index']);
        Route::put('/access-control', [AccessControlController::class, 'update']);
    });
});
