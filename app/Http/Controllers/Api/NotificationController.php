<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    /**
     * GET /api/v1/notifications
     */
    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => true,
            'message' => 'Daftar notifikasi berhasil diambil.',
            'data' => [
                'notifications' => NotificationService::unreadFor(
                    $user,
                    (int) $request->query('limit', 15),
                    $request->boolean('only_unread', false)
                ),
                'unread_count' => NotificationService::unreadCount($user),
            ],
        ]);
    }

    /**
     * PUT /api/v1/notifications/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::findOrFail($id);

        if (Gate::forUser($request->user())->denies('update', $notification)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses ke notifikasi ini.',
            ], 403);
        }

        NotificationService::markAsRead($notification);

        $target = $notification->resolveTarget();

        return response()->json([
            'status' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data' => [
                'id' => $notification->id,
                'read_at' => $notification->fresh()->read_at,
                'unread_count' => NotificationService::unreadCount($request->user()),
                'url' => $target['url'],
                'has_target' => $target['has_target'],
                'target_available' => $target['target_available'],
            ],
        ]);
    }

    /**
     * PUT /api/v1/notifications/read-all
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $affected = NotificationService::markAllAsRead($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'data' => [
                'marked' => $affected,
                'unread_count' => 0,
            ],
        ]);
    }

    /**
     * DELETE /api/v1/notifications/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $notification = Notification::findOrFail($id);

        if (Gate::forUser($request->user())->denies('delete', $notification)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses ke notifikasi ini.',
            ], 403);
        }

        $notification->delete();

        return response()->json([
            'status' => true,
            'message' => 'Notifikasi berhasil dihapus.',
            'data' => [
                'unread_count' => NotificationService::unreadCount($request->user()),
            ],
        ]);
    }
}
