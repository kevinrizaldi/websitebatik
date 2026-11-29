<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Show notification list page or return JSON for AJAX dropdown.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $notifications = collect();
        $unreadCount = 0;

        if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            try {
                $notifications = $user->notifications()
                    ->latest()
                    ->limit(30)
                    ->get();

                $unreadCount = $user->unreadNotifications()->count();
            } catch (\Throwable $e) {
                $notifications = collect();
                $unreadCount = 0;
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'notifications' => $notifications->map(function ($notif) {
                    $data = $notif->data ?? [];

                    return [
                        'id' => (string) $notif->id,
                        'title' => $data['title'] ?? 'Pemberitahuan Pesanan',
                        'message' => $data['message'] ?? '',
                        'status' => $data['status'] ?? '',
                        'order_id' => $data['order_id'] ?? null,
                        'order_code' => $data['order_code'] ?? null,
                        'icon' => $data['icon'] ?? 'info',
                        'url' => $data['url'] ?? route('pesanan.index'),
                        'read' => $notif->read_at !== null,
                        'time' => $notif->created_at?->diffForHumans() ?? 'Baru saja',
                    ];
                }),
                'unread_count' => $unreadCount,
            ]);
        }

        return view('notifikasi.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notif = $request->user()->notifications()->where('id', $id)->first();

        if ($notif) {
            $notif->markAsRead();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back();
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
