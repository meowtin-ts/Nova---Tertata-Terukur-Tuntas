<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function unread(Request $request)
    {
        $user = Auth::user();

        return response()->json([
            'notifications' => NotificationService::unreadFor(
                $user,
                (int) $request->query('limit', 15),
                $request->boolean('only_unread', false)
            ),
            'unread_count' => NotificationService::unreadCount($user),
        ]);
    }

    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        Gate::authorize('update', $notification);

        NotificationService::markAsRead($notification);

        $target = $notification->resolveTarget();

        return response()->json([
            'status' => true,
            'unread_count' => NotificationService::unreadCount(Auth::user()),
            'url' => $target['url'],
            'has_target' => $target['has_target'],
            'target_available' => $target['target_available'],
        ]);
    }

    public function markAllAsRead()
    {
        NotificationService::markAllAsRead(Auth::user());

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
            'unread_count' => NotificationService::unreadCount(Auth::user()),
        ]);
    }
}
