<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display a listing of in-app notifications for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::query()
            ->where('user_id', $user->id)
            ->where('channel', 'in_app')
            ->orderBy('created_at', 'desc');

        // Filter by unread status if specified
        if ($request->has('unread') && $request->unread == 1) {
            $query->where('is_read', false);
        }

        $notifications = $query->paginate(15);

        return response()->json($notifications);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Mark as read
        $notification->is_read = true;
        $notification->read_at = now();
        $notification->save();

        return response()->json($notification);
    }

    /**
     * Get notification statistics for authenticated user.
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        $unreadCount = Notification::query()
            ->where('user_id', $user->id)
            ->where('channel', 'in_app')
            ->where('is_read', false)
            ->count();

        $totalCount = Notification::query()
            ->where('user_id', $user->id)
            ->where('channel', 'in_app')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'total_count' => $totalCount,
        ]);
    }

    /**
     * Mark all notifications as read for authenticated user.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();

        $updated = Notification::query()
            ->where('user_id', $user->id)
            ->where('channel', 'in_app')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'message' => 'All notifications marked as read',
            'updated_count' => $updated,
        ]);
    }
}
