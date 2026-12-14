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
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
