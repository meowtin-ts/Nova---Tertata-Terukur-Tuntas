<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'actor_id',
        'type',
        'title_key',
        'body_key',
        'params',
        'title',
        'body',
        'url',
        'notifiable_type',
        'notifiable_id',
        'read_at',
    ];

    protected $casts = [
        'params' => 'array',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function markAsRead()
    {
        $this->update(['read_at' => now()]);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Resolve target route URL on the server and report whether the target still exists.
     *
     * @return array{has_target: bool, target_available: bool, url: string|null}
     */
    public function resolveTarget(): array
    {
        $type = (string) ($this->notifiable_type ?? '');
        $id = $this->notifiable_id ? (int) $this->notifiable_id : null;

        if ($type !== '' && $id !== null) {
            if ($type === Project::class) {
                $project = Project::find($id);

                return $project
                    ? ['has_target' => true, 'target_available' => true, 'url' => route('project.show', $project->id)]
                    : ['has_target' => true, 'target_available' => false, 'url' => null];
            }

            if ($type === MinutesOfMeeting::class) {
                $mom = MinutesOfMeeting::find($id);

                return $mom
                    ? ['has_target' => true, 'target_available' => true, 'url' => route('minutes-of-meeting.show', $mom->id)]
                    : ['has_target' => true, 'target_available' => false, 'url' => null];
            }

            if ($type === ProjectTask::class) {
                $task = ProjectTask::with('project')->find($id);

                return ($task && $task->project)
                    ? ['has_target' => true, 'target_available' => true, 'url' => route('project.show', $task->project_id)]
                    : ['has_target' => true, 'target_available' => false, 'url' => null];
            }

            if ($type === ProjectDocument::class) {
                $doc = ProjectDocument::with('project')->find($id);

                return ($doc && $doc->project)
                    ? ['has_target' => true, 'target_available' => true, 'url' => route('project.document.download', $doc->id)]
                    : ['has_target' => true, 'target_available' => false, 'url' => null];
            }

            if ($type === User::class) {
                if ($this->type === 'report.submitted') {
                    return ['has_target' => true, 'target_available' => true, 'url' => route('manager-report')];
                }

                $user = User::find($id);

                return $user
                    ? ['has_target' => true, 'target_available' => true, 'url' => route('profile.show', $user->id)]
                    : ['has_target' => true, 'target_available' => false, 'url' => null];
            }
        }

        $rawUrl = trim((string) ($this->url ?? ''));
        if ($rawUrl === '' || $rawUrl === '#') {
            return ['has_target' => false, 'target_available' => false, 'url' => null];
        }

        $path = parse_url($rawUrl, PHP_URL_PATH) ?: $rawUrl;

        if (preg_match('#^/project/(\d+)$#', $path, $m)) {
            $project = Project::find((int) $m[1]);

            return $project
                ? ['has_target' => true, 'target_available' => true, 'url' => route('project.show', $project->id)]
                : ['has_target' => true, 'target_available' => false, 'url' => null];
        }

        if (preg_match('#^/project/document/download/(\d+)$#', $path, $m)) {
            $doc = ProjectDocument::with('project')->find((int) $m[1]);

            return ($doc && $doc->project)
                ? ['has_target' => true, 'target_available' => true, 'url' => route('project.document.download', $doc->id)]
                : ['has_target' => true, 'target_available' => false, 'url' => null];
        }

        if (preg_match('#^/minutes-of-meeting/(\d+)$#', $path, $m)) {
            $mom = MinutesOfMeeting::find((int) $m[1]);

            return $mom
                ? ['has_target' => true, 'target_available' => true, 'url' => route('minutes-of-meeting.show', $mom->id)]
                : ['has_target' => true, 'target_available' => false, 'url' => null];
        }

        if (preg_match('#^/minutes-of-meeting/file/([^/]+)$#', $path, $m)) {
            $filename = basename($m[1]);
            $mom = MinutesOfMeeting::query()
                ->where('attachments', 'like', '%' . $filename . '%')
                ->get()
                ->first(function (MinutesOfMeeting $candidate) use ($filename) {
                    foreach ($candidate->attachments as $attachment) {
                        if (is_string($attachment) && basename($attachment) === $filename) {
                            return true;
                        }
                    }

                    return false;
                });

            return $mom
                ? ['has_target' => true, 'target_available' => true, 'url' => route('minutes-of-meeting.file', $filename)]
                : ['has_target' => true, 'target_available' => false, 'url' => null];
        }

        if ($path === '/manager-report') {
            return ['has_target' => true, 'target_available' => true, 'url' => route('manager-report')];
        }

        return ['has_target' => false, 'target_available' => false, 'url' => null];
    }
}
