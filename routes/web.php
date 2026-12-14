<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AudioTrackController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\MinutesOfMeetingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserManagementController;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Route;

// Public Routes (Guest)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/refresh-csrf', function () {
    if (!auth()->check()) {
        return response()->json([
            'message' => 'Sesi berakhir. Silakan login kembali.',
            'session_expired' => true,
            'redirect_url' => route('login')
        ], 419);
    }
    
    return response()->json([
        'csrf_token' => csrf_token(),
        'user_id' => auth()->id(),
    ]);
})->middleware('web');
Route::get('project/document/download/{id}', [ProjectController::class, 'downloadDocument'])->name('project.document.download');
Route::get('/media-audio/{filename}', function ($filename) {
    $safeName = basename($filename);
    abort_unless(preg_match('/\.(mp3|ogg|wav|m4a|webm)$/i', $safeName) === 1, 404);
    $path = public_path('media/audio/' . $safeName);
    abort_unless(is_file($path), 404);
    $response = response()->file($path);
    $response->setPublic();
    $response->setMaxAge(31536000);
    $response->setImmutable();
    return $response;
})->name('media.audio');

// Authenticated Routes
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::controller('App\Http\Controllers\DashboardController')->group(function () {
        Route::get('/', 'index')->name('dashboard');
        Route::put('/dashboard/targets/{id}/toggle', 'toggleTargetTask')->name('dashboard.targets.toggle');
    });

    // Profile Routes (DIPERBAIKI - tidak ada nested middleware auth)
    Route::controller(ProfileController::class)->prefix('profile')->group(function () {
        Route::get('/', 'index')->name('profile.index');
        Route::get('/edit', 'edit')->name('profile.edit');
        Route::put('/', 'update')->name('profile.update');
        Route::delete('/photo', 'deletePhoto')->name('profile.photo.delete');
        Route::delete('/banner', 'deleteBanner')->name('profile.banner.delete');

        // Profil user lain, mode baca-saja (admin & manager).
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
        Route::put('/order', 'updateOrder')->name('audio-tracks.update-order');
        Route::put('/{id}', 'update')->name('audio-tracks.update');
        Route::delete('/{id}', 'destroy')->name('audio-tracks.destroy');
    });

    Route::get('/audio/{filename}', function ($filename) {
        $response = MediaStorage::serveFile(basename($filename), 'audio', null, 0);
        abort_unless($response !== null, 404);
        return $response;
    })->name('audio.file');

    // Settings (Pengaturan) Routes
    Route::controller(SettingController::class)->prefix('settings')->group(function () {
        Route::get('/', 'index')->name('settings.index');
        Route::get('/preferences', 'preferences')->name('settings.preferences.show');
        Route::put('/preferences', 'updatePreferences')->name('settings.preferences.update');
        Route::delete('/preferences', 'resetPreferences')->name('settings.preferences.reset');
        Route::get('/supabase-status', 'testSupabaseConnection')->name('settings.supabase.status');

        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/datatable', 'datatable')->name('settings.datatable');
            Route::post('/app', 'storeAppSetting')->name('settings.app.store');
            Route::get('/app/{id}', 'showAppSetting')->name('settings.app.show');
            Route::put('/app/{id}', 'updateAppSetting')->name('settings.app.update');
            Route::delete('/app/{id}', 'destroyAppSetting')->name('settings.app.destroy');
        });
    });

    // User Photo & Banner Routes
    Route::get('/user-photo/{filename}', function ($filename) {
        $response = MediaStorage::serveFile(basename($filename), 'users', null, 86400);
        abort_unless($response !== null, 404);
        return $response;
    });

    Route::get('/user-banner/{filename}', function ($filename) {
        $response = MediaStorage::serveFile(basename($filename), 'banners', null, 86400);
        abort_unless($response !== null, 404);
        return $response;
    });

    Route::middleware('role:admin,manager')->group(function () {
        // Project Write Routes (admin, manager only)
        Route::controller(ProjectController::class)->prefix('project')->group(function () {
            Route::get('/create', 'create')->name('project.create');
            Route::post('/', 'store')->name('project.store');
            Route::get('/{id}/edit', 'edit')->name('project.edit');
            Route::put('/{id}', 'update')->name('project.update');
            Route::delete('/task/delete/{id}', 'deleteTask')->name('project.task.delete');
            Route::delete('/{id}', 'destroy')->name('project.destroy');
            Route::delete('/file/{id}', 'deleteDocument')->name('project.document.delete');
        });
    });

    Route::middleware('role:admin,manager,staff')->group(function () {
        // Project Read Routes (all roles)
        Route::controller(ProjectController::class)->prefix('project')->group(function () {
            Route::get('/', 'index')->name('project.index');
            Route::get('/datatable', 'datatable')->name('project.datatable');
            Route::get('/{id}', 'show')->name('project.show');
        });
    });

    Route::middleware('role:admin,manager')->group(function () {
        // Client Write Routes (admin, manager only)
        Route::controller(ClientController::class)->prefix('client')->group(function () {
            Route::post('/store', 'store')->name('client.store');
            Route::get('/{id}/edit', 'edit')->name('client.edit');
            Route::put('/{id}', 'update')->name('client.update');
            Route::delete('/{id}', 'destroy')->name('client.destroy');
        });
    });

    Route::middleware('role:admin,manager,staff')->group(function () {
        // Client Routes (read-only for staff)
        Route::controller(ClientController::class)->prefix('client')->group(function () {
            Route::get('/', 'index')->name('client');
            Route::get('/datatable', 'datatable')->name('client.datatable');
            Route::get('/{id}', 'show')->name('client.show');
        });

        // Minutes of Meeting Routes
        Route::controller(MinutesOfMeetingController::class)->prefix('minutes-of-meeting')->group(function () {
            Route::get('/', 'index')->name('minutes-of-meeting.index');
            Route::get('/datatable', 'datatable')->name('minutes-of-meeting.datatable');
            Route::get('/create', 'create')->name('minutes-of-meeting.create');
            Route::post('/', 'store')->name('minutes-of-meeting.store');
            Route::get('/file/{filename}', function ($filename) {
                $response = MediaStorage::serveFile(basename($filename), 'minutes-of-meeting', null, 3600);
                abort_unless($response !== null, 404);
                return $response;
            })->name('minutes-of-meeting.file');
            Route::get('/{id}/edit', 'edit')->name('minutes-of-meeting.edit');
            Route::put('/{id}', 'update')->name('minutes-of-meeting.update');
            Route::get('/{id}', 'show')->name('minutes-of-meeting.show');
            Route::delete('/{id}', 'destroy')->name('minutes-of-meeting.destroy');
            Route::get('/{id}/pdf', 'generatePdf')->name('mom.pdf');
        });
    });

    Route::middleware('role:admin,manager')->group(function () {
        // Manager Report Routes
        Route::controller('App\Http\Controllers\ManagerReportController')->prefix('manager-report')->group(function () {
            Route::get('/', 'index')->name('manager-report');
            Route::post('/send', 'sendToAdmin')->name('manager-report.send');
        });

        // Activity Log Routes (append-only, read-only for admin & scoped manager)
        Route::controller(ActivityLogController::class)->prefix('activity-logs')->group(function () {
            Route::get('/', 'index')->name('activity-logs.index');
            Route::get('/datatable', 'datatable')->name('activity-logs.datatable');
            Route::get('/{id}', 'show')->name('activity-logs.show');
        });
    });

    // Project Task Routes (dengan role middleware)
    Route::middleware('role:admin,manager,staff')->group(function () {
        Route::put('/project-task/{id}', [ProjectTaskController::class, 'updateStatus']);
        Route::put('/project-progress/{id}', [ProjectTaskController::class, 'updateProgres']);
    });

    // Notification Routes (Modal & Bell Dropdown for all roles)
    Route::controller('App\Http\Controllers\NotificationController')->prefix('notifications')->group(function () {
        Route::get('/unread', 'unread')->name('notifications.unread');
        Route::put('/{id}/read', 'markAsRead')->name('notifications.read');
        Route::put('/read-all', 'markAllAsRead')->name('notifications.read-all');
        Route::delete('/{id}', 'destroy')->name('notifications.destroy');
    });

    // User Management Routes (dengan role middleware)
    Route::middleware('role:admin,manager')->group(function () {
        Route::controller(UserManagementController::class)->prefix('user-management')->group(function () {
            Route::get('/', 'index')->name('user-management');
            Route::get('/datatable', 'datatable')->name('user-management.datatable');
            Route::get('/create', 'create')->name('user-management.create');
            Route::post('/', 'store')->name('user-management.store');
            Route::get('/{id}', 'show')->name('user-management.show');
            Route::get('/{id}/edit', 'edit')->name('user-management.edit');
            Route::put('/{id}', 'update')->name('user-management.update');
            Route::delete('/{id}', 'destroy')->name('user-management.destroy');
        });
    });
});
