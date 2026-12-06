<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    // ================================================================================================
    // GET NOTIFICATIONS
    // ================================================================================================

    /**
     * Get notifications for the authenticated user (Scholar/New Applicant)
     */
    public function index(Request $request)
    {
        try {
            \Log::info('=== NOTIFICATION API DEBUG ===');
            \Log::info('Request method: ' . $request->method());
            \Log::info('Query params: ', $request->query());
            \Log::info('All params: ', $request->all());
            \Log::info('Email from input: ' . $request->input('email'));
            \Log::info('Email from query: ' . $request->query('email'));

            // Get email from query parameter
            $email = $request->input('email') ?: $request->query('email');
            \Log::info('Final email: ' . $email);

            if (!$email) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email parameter is required',
                    'debug' => [
                        'query' => $request->query(),
                        'all' => $request->all()
                    ]
                ], 422);
            }

            // Debug: Check all users with similar emails
            $allUsers = DB::table('users')
                ->where('email', 'like', '%' . trim($email) . '%')
                ->get(['user_id', 'email', 'firstname', 'lastname', 'role']);
            \Log::info('Similar users found: ' . $allUsers->count());
            \Log::info('Similar users: ', $allUsers->toArray());

            // Get user by email (exact match)
            $user = DB::table('users')->where('email', $email)->first();
            \Log::info('User lookup - Email: "' . $email . '" (Length: ' . strlen($email) . ')');
            \Log::info('User found: ' . ($user ? 'YES (user_id: ' . $user->user_id . ', email: "' . $user->email . '")' : 'NO'));

            if (!$user) {
                // Try case-insensitive search
                $user = DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
                \Log::info('Case-insensitive search: ' . ($user ? 'FOUND (user_id: ' . $user->user_id . ')' : 'NOT FOUND'));
            }

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'debug' => [
                        'email_received' => $email,
                        'email_length' => strlen($email),
                        'similar_users' => $allUsers
                    ]
                ], 404);
            }

            // Get unread count
            $unreadCount = DB::table('notification_tbl')
                ->where('user_id', $user->user_id)
                ->where('is_read', false)
                ->count();
            \Log::info('Unread count: ' . $unreadCount);

            // Get all notifications (ordered by most recent)
            $notifications = DB::table('notification_tbl')
                ->where('user_id', $user->user_id)
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get()
                ->map(function ($notification) {
                    // Convert is_read from int to bool for Flutter
                    $notification->is_read = (bool) $notification->is_read;
                    return $notification;
                });
            \Log::info('Total notifications found: ' . $notifications->count());
            \Log::info('Sample notification: ' . ($notifications->count() > 0 ? json_encode($notifications->first()) : 'NONE'));

            return response()->json([
                'success' => true,
                'data' => [
                    'unread_count' => $unreadCount,
                    'notifications' => $notifications,
                    'debug' => [
                        'user_id' => $user->user_id,
                        'email' => $email,
                        'total_count' => $notifications->count()
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Exception in notifications API: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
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
            // Validate email parameter
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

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
            // Validate email parameter
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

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
    public function destroy(Request $request, $notificationId)
    {
        try {
            // Validate email parameter
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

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
}

