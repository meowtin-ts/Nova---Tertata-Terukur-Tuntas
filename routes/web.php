<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AudioTrackController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ManagerReportController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MinutesOfMeetingController;
use App\Http\Controllers\MomLeaveController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Public Routes (Guest)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/refresh-csrf', [AuthController::class, 'refreshCsrf'])->middleware('web');
Route::get('/media-audio/{filename}', [MediaController::class, 'mediaAudio'])->name('media.audio');

// Authenticated Routes
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/', 'index')->name('dashboard');
        Route::put('/dashboard/targets/{id}/toggle', 'toggleTargetTask')->name('dashboard.targets.toggle');
    });

    // Profile Routes
    Route::controller(ProfileController::class)->prefix('profile')->group(function () {
        Route::get('/', 'index')->name('profile.index');
        Route::get('/edit', 'edit')->name('profile.edit');
        Route::put('/', 'update')->name('profile.update');
        Route::delete('/photo', 'deletePhoto')->name('profile.photo.delete');
        Route::delete('/banner', 'deleteBanner')->name('profile.banner.delete');

        // Profil user lain, mode baca-saja (manager dengan izin view_users).
        Route::get('/{id}', 'index')->whereNumber('id')->name('profile.show');
    });

    // Support Chatbot Routes
    Route::controller(ChatbotController::class)->prefix('support/chatbot')->group(function () {
        Route::get('/', 'index')->name('chatbot.index');
        Route::post('/ask', 'ask')->name('chatbot.ask');
        Route::get('/history', 'history')->name('chatbot.history');
        Route::post('/conversations', 'createConversation')->name('chatbot.conversations.store');
        Route::get('/conversations/{id}', 'showConversation')->name('chatbot.conversations.show');
        Route::delete('/conversations/{id}', 'destroyConversation')->name('chatbot.conversations.destroy');
        Route::delete('/history', 'clearHistory')->name('chatbot.history.clear');
    });

    // Audio Tracks (Playlist)
    Route::controller(AudioTrackController::class)->prefix('audio-tracks')->group(function () {
        Route::get('/', 'index')->name('audio-tracks.index');
        Route::post('/', 'store')->name('audio-tracks.store');
        Route::post('/upload-url', 'createUploadUrl')->name('audio-tracks.upload-url');
        Route::post('/finalize', 'finalizeUpload')->name('audio-tracks.finalize');
        Route::put('/order', 'updateOrder')->name('audio-tracks.update-order');
        Route::put('/{id}', 'update')->name('audio-tracks.update');
        Route::delete('/{id}', 'destroy')->name('audio-tracks.destroy');
    });

    Route::get('/audio/{filename}', [MediaController::class, 'audio'])->name('audio.file');

    // Settings (Pengaturan) Routes
    Route::controller(SettingController::class)->prefix('settings')->group(function () {
        Route::get('/', 'index')->name('settings.index');
        Route::get('/preferences', 'preferences')->name('settings.preferences.show');
        Route::put('/preferences', 'updatePreferences')->name('settings.preferences.update');
        Route::delete('/preferences', 'resetPreferences')->name('settings.preferences.reset');
        Route::get('/supabase-status', 'testSupabaseConnection')->name('settings.supabase.status');

        Route::middleware('permission:manage_settings')->group(function () {
            Route::get('/datatable', 'datatable')->name('settings.datatable');
            Route::post('/app', 'storeAppSetting')->name('settings.app.store');
            Route::get('/app/{id}', 'showAppSetting')->name('settings.app.show');
            Route::put('/app/{id}', 'updateAppSetting')->name('settings.app.update');
            Route::delete('/app/{id}', 'destroyAppSetting')->name('settings.app.destroy');
        });
    });

    // User Photo & Banner Routes
    Route::get('/user-photo/{filename}', [MediaController::class, 'userPhoto']);
    Route::get('/user-banner/{filename}', [MediaController::class, 'userBanner']);

    Route::middleware('permission:manage_projects')->group(function () {
        // Project Write Routes
        Route::controller(ProjectController::class)->prefix('project')->group(function () {
            Route::get('/create', 'create')->name('project.create');
            Route::post('/import', 'import')->name('project.import');
            Route::post('/', 'store')->name('project.store');
            Route::get('/{id}/edit', 'edit')->name('project.edit');
            Route::put('/{id}', 'update')->name('project.update');
            Route::delete('/task/delete/{id}', 'deleteTask')->name('project.task.delete');
            Route::delete('/{id}', 'destroy')->name('project.destroy');
            Route::delete('/file/{id}', 'deleteDocument')->name('project.document.delete');
        });
    });

    Route::middleware('permission:view_projects')->group(function () {
        // Project Read Routes
        Route::controller(ProjectController::class)->prefix('project')->group(function () {
            Route::get('/document/download/{id}', 'downloadDocument')->name('project.document.download');
            Route::get('/export', 'export')->name('project.export');
            Route::get('/', 'index')->name('project.index');
            Route::get('/datatable', 'datatable')->name('project.datatable');
            Route::get('/{id}', 'show')->name('project.show');
        });
    });

    Route::middleware('permission:manage_clients')->group(function () {
        // Client Write Routes
        Route::controller(ClientController::class)->prefix('client')->group(function () {
            Route::post('/import', 'import')->name('client.import');
            Route::post('/store', 'store')->name('client.store');
            Route::get('/{id}/edit', 'edit')->name('client.edit');
            Route::put('/{id}', 'update')->name('client.update');
            Route::delete('/{id}', 'destroy')->name('client.destroy');
        });
    });

    Route::middleware('permission:view_clients')->group(function () {
        // Client Read Routes
        Route::controller(ClientController::class)->prefix('client')->group(function () {
            Route::get('/export', 'export')->name('client.export');
            Route::get('/', 'index')->name('client');
            Route::get('/datatable', 'datatable')->name('client.datatable');
            Route::get('/{id}', 'show')->name('client.show');
        });
    });

    Route::middleware('permission:manage_mom')->group(function () {
        // Minutes of Meeting Write Routes (must be registered before /{id})
        Route::controller(MinutesOfMeetingController::class)->prefix('minutes-of-meeting')->group(function () {
            Route::get('/create', 'create')->name('minutes-of-meeting.create');
            Route::post('/import', 'import')->name('minutes-of-meeting.import');
            Route::post('/', 'store')->name('minutes-of-meeting.store');
            Route::get('/{id}/edit', 'edit')->name('minutes-of-meeting.edit');
            Route::put('/{id}', 'update')->name('minutes-of-meeting.update');
            Route::delete('/{id}', 'destroy')->name('minutes-of-meeting.destroy');
        });
    });

    Route::middleware('permission:view_mom')->group(function () {
        // Minutes of Meeting Read Routes
        Route::controller(MinutesOfMeetingController::class)->prefix('minutes-of-meeting')->group(function () {
            Route::get('/export', 'export')->name('minutes-of-meeting.export');
            Route::get('/', 'index')->name('minutes-of-meeting.index');
            Route::get('/datatable', 'datatable')->name('minutes-of-meeting.datatable');
            Route::get('/file/{filename}', 'file')->name('minutes-of-meeting.file');
            Route::get('/{id}', 'show')->name('minutes-of-meeting.show');
            Route::get('/{id}/pdf', 'generatePdf')->name('mom.pdf');
        });
    });

    // Manager Report Routes
    Route::controller(ManagerReportController::class)->prefix('manager-report')->group(function () {
        Route::get('/', 'index')->middleware('permission:view_manager_report')->name('manager-report');
        Route::get('/export-pdf', 'exportPdf')->middleware('permission:view_manager_report')->name('manager-report.export-pdf');
        Route::post('/send', 'sendToManager')->middleware('permission:send_manager_report')->name('manager-report.send');
    });

    // Activity Log Routes (append-only, permission based)
    Route::controller(ActivityLogController::class)->prefix('activity-logs')->middleware('permission:view_activity_logs')->group(function () {
        Route::get('/', 'index')->name('activity-logs.index');
        Route::get('/export', 'export')->name('activity-logs.export');
        Route::get('/datatable', 'datatable')->name('activity-logs.datatable');
        Route::get('/{id}', 'show')->name('activity-logs.show');
    });

    // Project Task Routes
    Route::middleware('permission:manage_tasks')->group(function () {
        Route::put('/project-task/{id}', [ProjectTaskController::class, 'updateStatus']);
        Route::put('/project-progress/{id}', [ProjectTaskController::class, 'updateProgres']);
    });

    // Izin Tidak Mengikuti MoM
    Route::middleware('permission:view_mom_leave')->prefix('mom-leave')->group(function () {
        Route::get('/', [MomLeaveController::class, 'index'])->name('mom-leave.index');
        Route::get('/datatable', [MomLeaveController::class, 'datatable'])->name('mom-leave.datatable');
        Route::post('/', [MomLeaveController::class, 'store'])->name('mom-leave.store');
        Route::get('/{id}', [MomLeaveController::class, 'show'])->name('mom-leave.show');
        Route::delete('/{id}', [MomLeaveController::class, 'destroy'])->name('mom-leave.destroy');
    });
    Route::put('/mom-leave/{id}/review', [MomLeaveController::class, 'review'])
        ->middleware('permission:manage_mom_leave')
        ->name('mom-leave.review');

    // Ticketing
    Route::middleware('permission:view_tickets')->prefix('ticket')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('ticket.index');
        Route::get('/datatable', [TicketController::class, 'datatable'])->name('ticket.datatable');
        Route::post('/', [TicketController::class, 'store'])->name('ticket.store');
        Route::get('/{id}', [TicketController::class, 'show'])->name('ticket.show');
        Route::delete('/{id}', [TicketController::class, 'destroy'])->name('ticket.destroy');
    });
    Route::put('/ticket/{id}', [TicketController::class, 'update'])
        ->middleware('permission:manage_tickets')
        ->name('ticket.update');

    // Project Member Management
    Route::middleware('permission:manage_project_members')->group(function () {
        Route::post('/project/{project}/members', [ProjectMemberController::class, 'store'])->name('project.members.store');
        Route::put('/project/members/{member}', [ProjectMemberController::class, 'update'])->name('project.members.update');
        Route::delete('/project/members/{member}', [ProjectMemberController::class, 'destroy'])->name('project.members.destroy');
    });

    // Notification Routes (Modal & Bell Dropdown for all roles)
    Route::controller(NotificationController::class)->prefix('notifications')->group(function () {
        Route::get('/unread', 'unread')->name('notifications.unread');
        Route::put('/{id}/read', 'markAsRead')->name('notifications.read');
        Route::put('/read-all', 'markAllAsRead')->name('notifications.read-all');
        Route::delete('/{id}', 'destroy')->name('notifications.destroy');
    });

    // User Management Routes
    Route::middleware('permission:view_users')->group(function () {
        Route::controller(UserManagementController::class)->prefix('user-management')->group(function () {
            Route::get('/', 'index')->name('user-management');
            Route::get('/export', 'export')->name('user-management.export');
            Route::post('/import', 'import')->name('user-management.import');
            Route::get('/datatable', 'datatable')->name('user-management.datatable');
            Route::get('/create', 'create')->name('user-management.create');
            Route::post('/', 'store')->name('user-management.store');
            Route::get('/{id}', 'show')->name('user-management.show');
            Route::get('/{id}/edit', 'edit')->name('user-management.edit');
            Route::put('/{id}', 'update')->name('user-management.update');
            Route::delete('/{id}', 'destroy')->name('user-management.destroy');
        });
    });

    // Access Control (RBAC) Routes
    Route::middleware('permission:manage_permissions')->group(function () {
        Route::get('/access-control', [AccessControlController::class, 'index'])->name('access-control.index');
        Route::put('/access-control', [AccessControlController::class, 'update'])->name('access-control.update');
    });
});
