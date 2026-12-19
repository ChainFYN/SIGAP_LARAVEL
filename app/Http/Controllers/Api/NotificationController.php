<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()
            ->latest()
            ->limit(50)
            ->get()
            ->map(function ($notif) {
                $data = is_array($notif->data) ? $notif->data : [];

                return [
                    'id' => $notif->id,
                    'tipe' => $data['tipe'] ?? $data['type'] ?? 'info',
                    'judul' => $data['judul'] ?? $data['title'] ?? 'Pemberitahuan',
                    'pesan' => $data['pesan'] ?? $data['message'] ?? '',
                    'id_laporan' => $data['id_laporan'] ?? $data['laporan_id'] ?? null,
                    'is_read' => ! is_null($notif->read_at),
                    'read_at' => $notif->read_at,
                    'created_at' => optional($notif->created_at)->toIso8601String(),
                    'data' => $data,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $items,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id)
    {
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();
        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }
        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'unread_count' => 0,
        ]);
    }
}
