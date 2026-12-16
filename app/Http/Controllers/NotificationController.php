<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function unread(Request $request)
    {
        $userId = Auth::id();
        $limit = max(1, min(50, (int) $request->query('limit', 15)));
        $onlyUnread = $request->boolean('only_unread', false);

        $query = Notification::forUser($userId)->with('actor');
        if ($onlyUnread) {
            $query->unread();
        } else {
            $query->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END');
        }

        $notifications = $query
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function (Notification $n) {
                $actorPhoto = $n->actor && $n->actor->photo
                    ? url('/user-photo/' . basename($n->actor->photo))
                    : asset('media/avatars/blank.png');
                $target = $n->resolveTarget();

                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'body' => $n->body,
                    'url' => $target['url'],
                    'has_target' => $target['has_target'],
                    'target_available' => $target['target_available'],
                    'read_at' => $n->read_at,
                    'created_at' => $n->created_at,
                    'actor' => [
                        'id' => $n->actor?->id,
                        'name' => $n->actor?->name ?? 'System',
                        'photo' => $actorPhoto,
                    ],
                ];
            });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::forUser($userId)->unread()->count(),
        ]);
    }

    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        Gate::authorize('update', $notification);

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $target = $notification->resolveTarget();

        return response()->json([
            'status' => true,
            'unread_count' => Notification::forUser(Auth::id())->unread()->count(),
            'url' => $target['url'],
            'has_target' => $target['has_target'],
            'target_available' => $target['target_available'],
        ]);
    }

    public function markAllAsRead()
    {
        Notification::forUser(Auth::id())->unread()->update(['read_at' => now()]);

        return response()->json([
            'status' => true,
            'unread_count' => 0,
        ]);
    }

    public function destroy($id)
    {
        $notification = Notification::findOrFail($id);
        Gate::authorize('delete', $notification);

        $notification->delete();

        return response()->json([
            'status' => true,
            'unread_count' => Notification::forUser(Auth::id())->unread()->count(),
        ]);
    }
}
