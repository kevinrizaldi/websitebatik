<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Get list of notifications for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = collect();
        $unreadCount = 0;

        if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            try {
                $notifications = $user->notifications()
                    ->latest()
                    ->limit(30)
                    ->get()
                    ->map(function ($notif) {
                        $data = $notif->data ?? [];

                        return [
                            'id' => (string) $notif->id,
                            'title' => $data['title'] ?? 'Pemberitahuan Pesanan',
                            'message' => $data['message'] ?? '',
                            'status' => $data['status'] ?? '',
                            'order_id' => $data['order_id'] ?? null,
                            'order_code' => $data['order_code'] ?? null,
                            'icon' => $data['icon'] ?? 'info',
                            'read' => $notif->read_at !== null,
                            'read_at' => $notif->read_at?->toIso8601String(),
                            'created_at' => $notif->created_at?->diffForHumans() ?? 'Baru saja',
                            'timestamp' => $notif->created_at?->toIso8601String(),
                        ];
                    });

                $unreadCount = $user->unreadNotifications()->count();
            } catch (\Throwable $e) {
                $notifications = collect();
                $unreadCount = 0;
            }
        }

        return response()->json([
            'data' => $notifications,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json([
            'message' => 'Notifikasi ditandai telah dibaca.',
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'Semua notifikasi ditandai telah dibaca.',
            'unread_count' => 0,
        ]);
    }

    /**
     * Delete a specific notification.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'message' => 'Notifikasi berhasil dihapus.',
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Delete all notifications for the authenticated user.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $request->user()->notifications()->delete();

        return response()->json([
            'message' => 'Semua notifikasi berhasil dihapus.',
            'unread_count' => 0,
        ]);
    }

    /**
     * Register or update the user's FCM device token for push notifications.
     */
    public function registerDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $request->user()->update([
            'fcm_token' => $validated['fcm_token'],
        ]);

        return response()->json([
            'message' => 'Token perangkat berhasil didaftarkan.',
        ]);
    }
}
