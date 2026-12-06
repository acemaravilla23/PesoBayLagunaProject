<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AdminNotificationController extends Controller
{
    // ================================================================================================
    // GET NOTIFICATIONS
    // ================================================================================================

    /**
     * Get notifications for the authenticated admin user
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            // Get unread count
            $unreadCount = DB::table('notification_tbl')
                ->where('user_id', $user->user_id)
                ->where('is_read', false)
                ->count();

            // Get recent notifications (limit to 10)
            $notifications = DB::table('notification_tbl')
                ->where('user_id', $user->user_id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'unread_count' => $unreadCount,
                    'notifications' => $notifications
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notifications',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // MARK AS READ
    // ================================================================================================

    /**
     * Mark a notification as read
     */
    public function markAsRead(Request $request, $notificationId)
    {
        try {
            $user = Auth::user();

            $updated = DB::table('notification_tbl')
                ->where('notification_id', $notificationId)
                ->where('user_id', $user->user_id)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // MARK ALL AS READ
    // ================================================================================================

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        try {
            $user = Auth::user();

            DB::table('notification_tbl')
                ->where('user_id', $user->user_id)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark all notifications as read',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // DELETE NOTIFICATION
    // ================================================================================================

    /**
     * Delete a notification
     */
    public function destroy($notificationId)
    {
        try {
            $user = Auth::user();

            DB::table('notification_tbl')
                ->where('notification_id', $notificationId)
                ->where('user_id', $user->user_id)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Notification deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete notification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // CREATE TEST NOTIFICATION
    // ================================================================================================

    /**
     * Create a test notification for the authenticated admin user
     */
    public function createTestNotification(Request $request)
    {
        try {
            $user = Auth::user();

            DB::table('notification_tbl')->insert([
                'user_id' => $user->user_id,
                'title' => 'Test Notification',
                'message' => 'This is a test notification created at ' . now()->format('Y-m-d H:i:s'),
                'type' => 'Information',
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Test notification created successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create test notification',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

