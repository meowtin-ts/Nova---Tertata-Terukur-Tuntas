<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::forUser(auth()->id())
            ->with('actor')
            ->latest()
            ->paginate(20);

        return view('pages.notification.index', compact('notifications'));
    }

    public function unread()
    {
        $notifications = Notification::forUser(auth()->id())
            ->unread()
            ->with('actor')
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::forUser(auth()->id())->unread()->count(),
        ]);
    }

    public function markAsRead($id)
    {
        $notification = Notification::forUser(auth()->id())->findOrFail($id);
        $notification->markAsRead();

        return response()->json(['status' => true]);
    }

    public function markAllAsRead()
    {
        Notification::forUser(auth()->id())->unread()->update(['read_at' => now()]);

        return response()->json(['status' => true]);
    }
}
