<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $notes = AppNotification::with('permissionRequest.document')->where('user_id', $user->id)->latest()->get();
        return view('notifications.index', compact('notes'));
    }

    public function markAllRead()
    {
        $user = Auth::user();
        AppNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('status', 'Semua notifikasi sudah ditandai sebagai dibaca');
    }

    public function markRead(AppNotification $notification)
    {
        // Ensure the notification belongs to the authenticated user
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $notification->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}
