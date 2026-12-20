<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    // Send notification to one specific user
    public static function sendToUser($userId, $type, $message, $link = null)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'link' => $link,
        ]);
    }

    // Send notification to all users except the person performing the action
    public static function broadcast($type, $message, $link = null, $excludeUserId = null)
    {
        $users = User::query();

        if ($excludeUserId) {
            $users->where('id', '!=', $excludeUserId);
        }

        $now = now();

        $notifications = $users->pluck('id')->map(function ($userId) use (
            $type,
            $message,
            $link,
            $now
        ) {
            return [
                'user_id' => $userId,
                'type' => $type,
                'message' => $message,
                'link' => $link,
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->all();

        if (!empty($notifications)) {
            Notification::insert($notifications);
        }
    }
}
