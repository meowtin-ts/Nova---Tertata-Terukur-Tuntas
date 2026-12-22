<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class ActivityLogger
{
    private const IGNORED_ATTRIBUTES = [
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
    ];

    private const USER_COSMETIC_ATTRIBUTES = [
        'photo',
        'photo_pos_x',
        'photo_pos_y',
        'photo_zoom',
        'banner',
        'banner_pos_x',
        'banner_pos_y',
        'banner_zoom',
    ];

    private const SENSITIVE_KEY_PATTERN = '/password|remember_token|token|api_?key|secret|credential|authorization|private_?key/i';

    public static function registerAuthListeners(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if (!$event->user instanceof User) {
                return;
            }

            self::record(
                action: 'login',
                subject: $event->user,
                description: 'Masuk ke sistem',
                actor: $event->user,
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (!$event->user instanceof User) {
                return;
            }

            self::record(
                action: 'logout',
                subject: $event->user,
                description: 'Keluar dari sistem',
                actor: $event->user,
            );
        });
    }

    /**
     * Record an append-only activity log entry safely.
     * Failures are logged to the application log without interrupting the primary action.
     */
    public static function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?int $projectId = null,
        ?string $subjectLabel = null,
    ): void {
        try {
            $resolvedActor = $actor ?? self::resolveActor($subject, $action);
            $request = app()->bound('request') ? request() : null;

            $sanitizedOld = self::sanitizeValues($oldValues, $subject);
            $sanitizedNew = self::sanitizeValues($newValues, $subject);

            ActivityLog::create([
                'user_id' => $resolvedActor?->id,
                'actor_name' => $resolvedActor?->name ?? 'System',
                'actor_role' => $resolvedActor?->role ?? 'system',
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subjectLabel ?? self::resolveSubjectLabel($subject),
                'project_id' => $projectId ?? self::resolveProjectId($subject),
                'description' => $description,
                'old_values' => $sanitizedOld,
                'new_values' => $sanitizedNew,
                'ip' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Activity log recording failed', [
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function filterChangedAttributes(array $attributes, ?Model $subject = null): array
    {
        $ignored = self::IGNORED_ATTRIBUTES;
        if ($subject instanceof User) {
            $ignored = array_merge($ignored, self::USER_COSMETIC_ATTRIBUTES);
        }

        $filtered = [];

        foreach ($attributes as $key => $value) {
            if (in_array($key, $ignored, true)) {
                continue;
            }
            $filtered[$key] = $value;
        }

        return $filtered;
    }

    public static function sanitizeValues(?array $values, ?Model $subject = null): ?array
    {
        if ($values === null || $values === []) {
            return null;
        }

        $isSensitiveSetting = $subject instanceof AppSetting
            && preg_match(self::SENSITIVE_KEY_PATTERN, (string) $subject->setting_key) === 1;

        $sanitized = [];

        foreach ($values as $key => $value) {
            $keyStr = (string) $key;

            if ($keyStr === 'remember_token') {
                continue;
            }

            if (preg_match(self::SENSITIVE_KEY_PATTERN, $keyStr) === 1) {
                $sanitized[$keyStr] = '[MASKED]';
                continue;
            }

            if ($isSensitiveSetting && $keyStr === 'setting_value') {
                $sanitized[$keyStr] = '[MASKED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$keyStr] = self::sanitizeNestedArray($value);
                continue;
            }

            $sanitized[$keyStr] = $value;
        }

        return $sanitized === [] ? null : $sanitized;
    }

    public static function resolveSubjectLabel(?Model $subject): ?string
    {
        if ($subject === null) {
            return null;
        }

        return match (true) {
            $subject instanceof Project => $subject->project_name ?: $subject->project_code,
            $subject instanceof Client => $subject->client_name ?: $subject->client_code,
            $subject instanceof MinutesOfMeeting => $subject->topic,
            $subject instanceof ProjectTask => $subject->nama ?: $subject->note,
            $subject instanceof ProjectDocument => $subject->name ?: basename((string) $subject->file_path),
            $subject instanceof User => $subject->name ?: $subject->email,
            $subject instanceof AudioTrack => $subject->title ?: $subject->filename,
            $subject instanceof AppSetting => $subject->setting_label ?: $subject->setting_key,
            $subject instanceof UserSetting => $subject->user?->name
                ? 'Preferensi: ' . $subject->user->name
                : 'Preferensi Pengguna',
            default => (string) $subject->getKey(),
        };
    }

    public static function resolveProjectId(?Model $subject): ?int
    {
        if ($subject === null) {
            return null;
        }

        return match (true) {
            $subject instanceof Project => $subject->id ? (int) $subject->id : null,
            $subject instanceof ProjectDocument,
            $subject instanceof ProjectTask,
            $subject instanceof MinutesOfMeeting => $subject->project_id ? (int) $subject->project_id : null,
            default => null,
        };
    }

    private static function resolveActor(?Model $subject, string $action = 'create'): ?User
    {
        $authUser = Auth::user();
        if ($authUser instanceof User) {
            // Never reference the deleted account itself as the actor.
            if ($subject instanceof User && !$subject->exists && $authUser->id === $subject->id) {
                return null;
            }

            return $authUser;
        }

        // User deletion events happen after the row is gone; using it as actor
        // violates activity_logs.user_id FK and aborts the PostgreSQL transaction.
        if ($subject instanceof User && ($action === 'delete' || !$subject->exists)) {
            return null;
        }

        if ($subject instanceof User) {
            return $subject;
        }

        return null;
    }

    private static function sanitizeNestedArray(array $items): array
    {
        $clean = [];

        foreach ($items as $k => $v) {
            if (is_string($k) && preg_match(self::SENSITIVE_KEY_PATTERN, $k) === 1) {
                $clean[$k] = '[MASKED]';
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitizeNestedArray($v);
            } else {
                $clean[$k] = $v;
            }
        }

        return $clean;
    }
}
