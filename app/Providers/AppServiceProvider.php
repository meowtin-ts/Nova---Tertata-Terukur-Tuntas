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

        Gate::define('manage-clients', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('manage-projects', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('manage-settings', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('manage-users', fn (User $user): bool => $user->role === 'admin');
        Gate::define('view-users', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('view-manager-report', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('view-activity-logs', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('send-manager-report', fn (User $user): bool => $user->role === 'manager');
        Gate::define('submit-manager-report', fn (User $user): bool => in_array($user->role, ['admin', 'manager'], true));

        foreach ([
            Project::class,
            Client::class,
            MinutesOfMeeting::class,
            ProjectTask::class,
            ProjectDocument::class,
            User::class,
            AppSetting::class,
            UserSetting::class,
            AudioTrack::class,
        ] as $trackedModel) {
            $trackedModel::observe(ActivityLogObserver::class);
        }

        ActivityLogger::registerAuthListeners();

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
