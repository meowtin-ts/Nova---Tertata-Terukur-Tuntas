<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function unread(Request $request)
    {
        $userId = auth()->id();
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

                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'body' => $n->body,
                    'url' => $n->url,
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
        $notification = Notification::forUser(auth()->id())->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'status' => true,
            'unread_count' => Notification::forUser(auth()->id())->unread()->count(),
        ]);
    }

    public function markAllAsRead()
    {
        Notification::forUser(auth()->id())->unread()->update(['read_at' => now()]);

        return response()->json([
            'status' => true,
            'unread_count' => 0,
        ]);
    }
}
