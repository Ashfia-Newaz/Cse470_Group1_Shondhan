<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Carbon\Carbon;

class NotificationController extends Controller
{
    // Get notifications belonging to the logged-in user
    public function index(Request $request)
    {
        $query = Notification::where('user_id', auth()->id())
            ->latest();

        // Get notifications created at or after the supplied timestamp
        if ($request->filled('since')) {
            $since = Carbon::parse($request->since);

            $query->where('created_at', '>=', $since);
        }

        $notifications = $query->limit(100)->get();

        return response()->json([
            'notifications' => $notifications,

            'unread_count' => Notification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->count(),

            // Current server time for notification polling
            'server_time' => now()->toISOString(),
        ]);
    }

    // Mark a notification as read
    public function markAsRead($id)
    {
        $notification = Notification::where('user_id', auth()->id())
            ->findOrFail($id);

        $notification->update([
            'is_read' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }
}
