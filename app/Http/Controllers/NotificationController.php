<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()
            ->appNotifications()
            ->paginate(15)
            ->through(fn ($notif) => [
                'id' => $notif->id,
                'title' => $notif->title,
                'message' => $notif->message,
                'is_read' => (bool) $notif->is_read,
                'link' => $notif->link,
                'created_at_human' => $notif->created_at?->diffForHumans(),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->update(['is_read' => true]);

        if ($notification->link) {
            return redirect($notification->link);
        }

        return back()->with('success', 'Notifikasi ditandai telah dibaca.');
    }

    public function markAllAsRead()
    {
        Notification::where('user_id', Auth::id())->where('is_read', false)->update(['is_read' => true]);
        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }

    /**
     * Hapus satu notifikasi milik user
     */
    public function destroy(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Bersihkan / hapus seluruh notifikasi milik user saat ini
     */
    public function clearAll()
    {
        $count = Notification::where('user_id', Auth::id())->count();
        Notification::where('user_id', Auth::id())->delete();

        return back()->with('success', "{$count} notifikasi berhasil dibersihkan.");
    }
}

