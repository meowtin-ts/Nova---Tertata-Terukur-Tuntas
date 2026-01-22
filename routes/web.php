<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\MinutesOfMeetingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\projectTask;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Routing\Router;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('project/document/download/{id}', [ProjectController::class, 'downloadDocument'])->name('project.document.download');

Route::namespace('App\Http\Controllers')->group(function () {
    Route::middleware('auth')->group(function () {

        Route::controller('DashboardController')->group(function () {
            Route::get('/', 'index')->name('dashboard');
        });

        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'index'])->name('index');
            // Route::get('/{id}/edit', 'edit')->name('profile.edit');
            Route::put('/update', [ProfileController::class, 'update'])->name('update');
            Route::delete('/remove-photo', [ProfileController::class, 'removePhoto'])->name('remove-photo');
        });


        Route::controller(ProjectController::class)->group(function () {
            Route::prefix('project')->group(function () {
                // List
                Route::get('/', 'index')->name('project.index');
                Route::get('/datatable', 'datatable')->name('project.datatable');

                // Create
                Route::get('/create', 'create')->name('project.create');
                Route::post('/', 'store')->name('project.store');

                // Detail
                Route::get('/{id}', 'show')->name('project.show');

                // Edit & Update (AJAX)
                Route::get('/{id}/edit', 'edit')->name('project.edit');
                Route::put('/{id}', 'update')->name('project.update');

                Route::delete('/task/delete/{id}', 'deleteTask')->name('project.task.delete');

                // Delete
                Route::delete('/{id}', 'destroy')->name('project.destroy');

                Route::delete('/file/{id}', 'deleteDocument')->name('project.document.delete');
            });
        });


        Route::controller(ClientController::class)->group(function () {
            Route::prefix('client')->group(function () {
                Route::get('/', 'index')->name('client');
                Route::get('/datatable', 'datatable')->name('client.datatable');
                Route::post('/store', 'store')->name('client.store');
                Route::get('/{id}', 'show')->name('client.show');
                Route::get('/{id}/edit', 'edit')->name('client.edit');
                Route::put('/{id}', 'update')->name('client.update');
                Route::delete('/{id}', 'destroy')->name('client.destroy');
            });
        });

        //Photo
        Route::get('/user-photo/{filename}', function ($filename) {
            $path = storage_path('app/public/users/' . $filename);

            abort_unless(file_exists($path), 404);

            return response()->file($path);
        });


        Route::controller(MinutesOfMeetingController::class)
            ->prefix('minutes-of-meeting')
            ->group(function () {

                Route::get('/', 'index')->name('minutes-of-meeting.index');
                Route::get('/datatable', 'datatable')->name('minutes-of-meeting.datatable');
                Route::get('/create', 'create')->name('minutes-of-meeting.create');
                Route::post('/', 'store')->name('minutes-of-meeting.store');
                Route::get('/{id}/edit', 'edit')->name('minutes-of-meeting.edit');
                Route::put('/{id}', 'update')->name('minutes-of-meeting.update');
                Route::get('/{id}', 'show')->name('minutes-of-meeting.show');
                Route::delete('/{id}', 'destroy')->name('minutes-of-meeting.destroy');
                Route::get('/minutes-of-meeting/{id}/pdf', [MinutesOfMeetingController::class, 'generatePdf'])->name('mom.pdf');
            });


        Route::controller('ManagerReportController')->group(function () {
            Route::prefix('manager-report')->group(function () {
                Route::get('/', 'index')->name('manager-report');
            });
        });

        Route::middleware(('role:admin,manager,staff'))->group(function () {
            Route::put('/project-task/{id}', [ProjectTask::class, 'updateStatus']);
            Route::put('/project-progress/{id}', [ProjectTask::class, 'updateProgres']);
        });

        Route::controller(UserManagementController::class)->group(function () {
            Route::middleware('role:admin,manager')->prefix('user-management')->group(function () {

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
});
