<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use App\Observers\ActivityLogObserver;
use App\Policies\ActivityLogPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\ProjectTaskPolicy;
use App\Policies\UserPolicy;
use App\Services\ActivityLogger;
use App\View\Composers\ShellComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ProjectTask::class, ProjectTaskPolicy::class);

        $permissionGates = [
            'view-clients' => 'view_clients',
            'manage-clients' => 'manage_clients',
            'view-projects' => 'view_projects',
            'manage-projects' => 'manage_projects',
            'view-mom' => 'view_mom',
            'manage-mom' => 'manage_mom',
            'manage-tasks' => 'manage_tasks',
            'view-mom-leave' => 'view_mom_leave',
            'manage-mom-leave' => 'manage_mom_leave',
            'view-tickets' => 'view_tickets',
            'manage-tickets' => 'manage_tickets',
            'manage-project-members' => 'manage_project_members',
            'manage-settings' => 'manage_settings',
            'manage-users' => 'manage_users',
            'manage-permissions' => 'manage_permissions',
            'view-users' => 'view_users',
            'view-manager-report' => 'view_manager_report',
            'view-activity-logs' => 'view_activity_logs',
            'send-manager-report' => 'send_manager_report',
            'submit-manager-report' => 'send_manager_report',
        ];

        foreach ($permissionGates as $ability => $permission) {
            Gate::define($ability, fn (User $user): bool => $user->hasPermission($permission));
        }

        foreach ([
            Project::class,
            Client::class,
            MinutesOfMeeting::class,
            ProjectTask::class,
            ProjectDocument::class,
            User::class,
            AppSetting::class,
        ] as $trackedModel) {
            $trackedModel::observe(ActivityLogObserver::class);
        }

        ActivityLogger::registerAuthListeners();

        View::share('currentYear', date('Y'));

        View::composer([
            'layouts.app',
            'layouts.head',
            'components.header',
            'components.sidebar',
            'components.login-splash',
            'pages.minutes-of-meeting.partials.timeline',
        ], ShellComposer::class);
        // Memaksa semua URL menggunakan HTTPS jika tidak di lokal
        if (config('app.env') !== 'local') {
            URL::forceScheme('https');
        }

        // ATAU: Jika kamu di lokal tapi pakai HTTPS (Valet/Laragon)
        if (str_contains(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
