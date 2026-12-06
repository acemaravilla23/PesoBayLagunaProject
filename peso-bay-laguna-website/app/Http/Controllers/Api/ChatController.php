<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    private function createNotification(int $userId, string $title, string $message, string $type = 'Information'): void
    {
        DB::table('notification_tbl')->insert([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function notifyUsers(array $userIds, string $title, string $message, string $type = 'Information'): void
    {
        $unique = collect($userIds)->map(fn ($v) => (int) $v)->unique()->values();
        foreach ($unique as $uid) {
            $this->createNotification((int) $uid, $title, $message, $type);
        }
    }

    private function getDisplayName($user): string
    {
        return trim(((string) ($user->firstname ?? '')) . ' ' . ((string) ($user->lastname ?? '')));
    }

    private function formatNameList(array $names): string
    {
        $names = array_values(array_filter(array_map(fn ($n) => trim((string) $n), $names)));
        if (count($names) === 0) {
            return '';
        }
        if (count($names) <= 5) {
            return implode(', ', $names);
        }
        $first = array_slice($names, 0, 5);
        $remaining = count($names) - 5;
        return implode(', ', $first) . ' and ' . $remaining . ' others';
    }

    private function createSystemMessage(int $conversationId, int $senderUserId, string $body): void
    {
        DB::table('chat_message_tbl')->insert([
            'conversation_id' => $conversationId,
            'sender_user_id' => $senderUserId,
            'type' => 'system',
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update([
            'updated_at' => now(),
        ]);
    }

    private function resolvePublicUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        $p = trim((string) $path);
        if ($p === '') {
            return null;
        }
        if (preg_match('/^https?:\/\//i', $p)) {
            return $p;
        }
        if (!str_starts_with($p, '/')) {
            $p = '/' . $p;
        }
        return url($p);
    }

    private function resolveUserAvatarUrl(int $userId, ?string $role): ?string
    {
        $path = null;
        if (($role ?? '') === 'Admin') {
            $path = DB::table('admin_personalinfo_tbl')->where('user_id', $userId)->value('profile_picture');
        } else {
            $path = DB::table('spes_info_tbl')
                ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                ->where('spes_info_tbl.user_id', $userId)
                ->value('personal_info_tbl.profile_pic');
        }

        if (!$path || trim((string) $path) === '') {
            return null;
        }
        $pathStr = (string) $path;
        if (preg_match('/^https?:\/\//i', $pathStr)) {
            return $pathStr;
        }
        return url($pathStr);
    }

    private function resolveConversationAvatarUrl(?string $path): ?string
    {
        if (!$path || trim((string) $path) === '') {
            return null;
        }
        $pathStr = (string) $path;
        if (preg_match('/^https?:\/\//i', $pathStr)) {
            return $pathStr;
        }
        return url($pathStr);
    }

    private function getUserByEmail(string $email)
    {
        return DB::table('users')->where('email', $email)->where('status', '!=', 'Archived')->first();
    }

    private function isAdmin($user): bool
    {
        return $user && ($user->role ?? '') === 'Admin';
    }

    private function ensureParticipant(int $conversationId, int $userId): bool
    {
        return DB::table('chat_participant_tbl')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->exists();
    }

    private function getDefaultAdminUser()
    {
        return DB::table('users')
            ->where('role', 'Admin')
            ->where('status', 'Active')
            ->orderBy('created_at', 'asc')
            ->first();
    }

    public function listConversations(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'include_archived' => 'nullable|boolean',
            'archived_only' => 'nullable|boolean',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        if ($this->isAdmin($user)) {
            $missingGroupIds = DB::table('chat_conversation_tbl as c')
                ->where('c.type', 'group')
                ->whereNotExists(function ($q) use ($user) {
                    $q->select(DB::raw(1))
                        ->from('chat_participant_tbl as cp')
                        ->whereColumn('cp.conversation_id', 'c.conversation_id')
                        ->where('cp.user_id', $user->user_id);
                })
                ->pluck('c.conversation_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            if (!empty($missingGroupIds)) {
                $rows = [];
                foreach ($missingGroupIds as $cid) {
                    $rows[] = [
                        'conversation_id' => $cid,
                        'user_id' => $user->user_id,
                        'last_read_message_id' => null,
                        'archived_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                DB::table('chat_participant_tbl')->insert($rows);
            }
        }

        $includeArchived = $request->boolean('include_archived');
        $archivedOnly = $request->boolean('archived_only');

        $rowsQuery = DB::table('chat_participant_tbl as cp')
            ->join('chat_conversation_tbl as c', 'cp.conversation_id', '=', 'c.conversation_id')
            ->where('cp.user_id', $user->user_id)
            ->select([
                'c.conversation_id',
                'c.type',
                'c.title',
                'c.avatar_path',
                'c.created_by_user_id',
                'c.updated_at',
                'cp.last_read_message_id',
                'cp.archived_at',
            ])
            ->orderByDesc('c.updated_at');

        if ($archivedOnly) {
            $rowsQuery->whereNotNull('cp.archived_at');
        } elseif (!$includeArchived) {
            $rowsQuery->whereNull('cp.archived_at');
        }

        $rows = $rowsQuery->get();

        $conversationIds = $rows->pluck('conversation_id')->all();
        if (empty($conversationIds)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'conversations' => [],
                ],
            ], 200);
        }

        $lastMessages = DB::table('chat_message_tbl as m')
            ->join(DB::raw('(SELECT conversation_id, MAX(message_id) AS last_message_id FROM chat_message_tbl GROUP BY conversation_id) lm'), function ($join) {
                $join->on('m.conversation_id', '=', 'lm.conversation_id')->on('m.message_id', '=', 'lm.last_message_id');
            })
            ->whereIn('m.conversation_id', $conversationIds)
            ->select(['m.conversation_id', 'm.message_id', 'm.body', 'm.image_path', 'm.created_at', 'm.sender_user_id'])
            ->get()
            ->keyBy('conversation_id');

        $participants = DB::table('chat_participant_tbl as cp')
            ->join('users as u', 'cp.user_id', '=', 'u.user_id')
            ->whereIn('cp.conversation_id', $conversationIds)
            ->select([
                'cp.conversation_id',
                'u.user_id',
                'u.firstname',
                'u.lastname',
                'u.role',
            ])
            ->get()
            ->groupBy('conversation_id');

        $data = $rows->map(function ($c) use ($user, $lastMessages, $participants) {
            $last = $lastMessages->get($c->conversation_id);
            $participantList = $participants->get($c->conversation_id, collect());

            $displayTitle = $c->title;
            $avatarUrl = $this->resolveConversationAvatarUrl($c->avatar_path ?? null);
            if (($c->type ?? '') === 'direct') {
                $other = $participantList->first(function ($p) use ($user) {
                    return (int) $p->user_id !== (int) $user->user_id;
                });
                if ($other) {
                    $displayTitle = trim(($other->firstname ?? '') . ' ' . ($other->lastname ?? ''));
                    $avatarUrl = $this->resolveUserAvatarUrl((int) $other->user_id, $other->role ?? null);
                }
            } else {
                if (!$displayTitle || trim($displayTitle) === '') {
                    $displayTitle = 'Group Chat';
                }
            }

            $unread = 0;
            if ($last) {
                $lastReadId = (int) ($c->last_read_message_id ?? 0);
                $unread = DB::table('chat_message_tbl')
                    ->where('conversation_id', $c->conversation_id)
                    ->where('message_id', '>', $lastReadId)
                    ->where('sender_user_id', '!=', $user->user_id)
                    ->count();
            }

            return [
                'conversation_id' => (int) $c->conversation_id,
                'type' => $c->type,
                'title' => $displayTitle,
                'raw_title' => $c->title,
                'updated_at' => $c->updated_at,
                'avatar_url' => $avatarUrl,
                'is_archived' => $c->archived_at !== null,
                'last_message' => $last ? [
                    'message_id' => (int) $last->message_id,
                    'body' => ($last->image_path ?? null) ? 'Photo' : $last->body,
                    'image_url' => $this->resolvePublicUrl($last->image_path ?? null),
                    'created_at' => $last->created_at,
                    'sender_user_id' => (int) $last->sender_user_id,
                ] : null,
                'unread_count' => $unread,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'conversations' => $data,
            ],
        ], 200);
    }

    public function getMessages(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'before_id' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $limit = (int) ($request->input('limit') ?? 30);
        $beforeId = $request->input('before_id');

        $query = DB::table('chat_message_tbl as m')
            ->join('users as u', 'm.sender_user_id', '=', 'u.user_id')
            ->where('m.conversation_id', $conversationId)
            ->orderByDesc('m.message_id')
            ->select([
                'm.message_id',
                'm.sender_user_id',
                'm.type',
                'm.body',
                'm.image_path',
                'm.created_at',
                'u.firstname',
                'u.lastname',
                'u.role',
            ]);

        if ($beforeId) {
            $query->where('m.message_id', '<', (int) $beforeId);
        }

        $messages = $query->limit($limit)->get()->reverse()->values();

        $senderIds = $messages->pluck('sender_user_id')->map(fn ($v) => (int) $v)->unique()->values();
        $senderRoles = DB::table('users')->whereIn('user_id', $senderIds)->pluck('role', 'user_id');
        $avatarMap = [];
        foreach ($senderIds as $uid) {
            $avatarMap[(int) $uid] = $this->resolveUserAvatarUrl((int) $uid, $senderRoles[(int) $uid] ?? null);
        }

        $messages = $messages->map(function ($m) use ($avatarMap) {
            $m->sender_avatar_url = $avatarMap[(int) $m->sender_user_id] ?? null;
            $m->image_url = $this->resolvePublicUrl($m->image_path ?? null);
            return $m;
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'messages' => $messages,
            ],
        ], 200);
    }

    public function getParticipants(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $participants = DB::table('chat_participant_tbl as cp')
            ->join('users as u', 'cp.user_id', '=', 'u.user_id')
            ->where('cp.conversation_id', $conversationId)
            ->where('u.status', '!=', 'Archived')
            ->select([
                'u.user_id',
                'u.firstname',
                'u.lastname',
                'u.email',
                'u.role',
            ])
            ->orderBy('u.role')
            ->orderBy('u.lastname')
            ->orderBy('u.firstname')
            ->get();

        $data = $participants->map(function ($p) {
            return [
                'user_id' => (int) $p->user_id,
                'firstname' => $p->firstname,
                'lastname' => $p->lastname,
                'email' => $p->email,
                'role' => $p->role,
                'avatar_url' => $this->resolveUserAvatarUrl((int) $p->user_id, (string) $p->role),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'participants' => $data,
            ],
        ], 200);
    }

    public function archiveConversation(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        DB::table('chat_participant_tbl')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $user->user_id)
            ->update([
                'archived_at' => now(),
                'updated_at' => now(),
            ]);

        return response()->json(['success' => true], 200);
    }

    public function unarchiveConversation(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        DB::table('chat_participant_tbl')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $user->user_id)
            ->update([
                'archived_at' => null,
                'updated_at' => now(),
            ]);

        return response()->json(['success' => true], 200);
    }

    public function adminUpdateGroupAvatar(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $admin = $this->getUserByEmail($request->email);
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->isAdmin($admin)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $conversation = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->first();
        if (!$conversation) {
            return response()->json(['success' => false, 'message' => 'Conversation not found'], 404);
        }
        if (($conversation->type ?? '') !== 'group') {
            return response()->json(['success' => false, 'message' => 'Only group chats can have an avatar'], 422);
        }

        $uploadPath = public_path('uploads/chat/groups');
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $file = $request->file('avatar');
        $filename = $conversationId . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadPath, $filename);
        $relativePath = 'uploads/chat/groups/' . $filename;

        $oldPath = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->value('avatar_path');
        if ($oldPath) {
            $oldFull = public_path($oldPath);
            if (file_exists($oldFull)) {
                @unlink($oldFull);
            }
        }

        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update([
            'avatar_path' => $relativePath,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'avatar_url' => $this->resolveConversationAvatarUrl($relativePath),
            ],
        ], 200);
    }

    public function sendMessage(Request $request)
    {
        $validator = Validator::make(array_merge($request->all(), $request->allFiles()), [
            'email' => 'required|email',
            'conversation_id' => 'required|integer|min:1',
            'body' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:5120',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $hasImage = $request->hasFile('image');
        $body = trim((string) ($request->body ?? ''));
        if (!$hasImage && $body === '') {
            return response()->json([
                'success' => false,
                'message' => 'Message body or image is required',
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $conversationId = (int) $request->conversation_id;
        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $conversation = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->first();
        if (!$conversation) {
            return response()->json(['success' => false, 'message' => 'Conversation not found'], 404);
        }

        if (($conversation->type ?? '') === 'direct') {
            $roles = DB::table('chat_participant_tbl as cp')
                ->join('users as u', 'cp.user_id', '=', 'u.user_id')
                ->where('cp.conversation_id', $conversationId)
                ->pluck('u.role')
                ->map(fn ($r) => (string) $r)
                ->all();
            if (!in_array('Admin', $roles, true)) {
                return response()->json(['success' => false, 'message' => 'Direct chat requires an Admin'], 403);
            }
        }

        $imagePath = null;
        if ($hasImage) {
            $file = $request->file('image');
            $dir = public_path('uploads/chat/messages');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $name = 'chat_' . $conversationId . '_' . now()->format('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $file->move($dir, $name);
            $imagePath = 'uploads/chat/messages/' . $name;
        }

        $messageId = DB::table('chat_message_tbl')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_user_id' => $user->user_id,
            'type' => 'text',
            'body' => $body,
            'image_path' => $imagePath,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update([
            'updated_at' => now(),
        ]);

        if ($this->isAdmin($user)) {
            $conversation = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->first();
            $title = ($conversation && ($conversation->type ?? '') === 'group' && trim((string) ($conversation->title ?? '')) !== '')
                ? (string) $conversation->title
                : 'Chat';
            $nonAdminIds = DB::table('chat_participant_tbl as cp')
                ->join('users as u', 'cp.user_id', '=', 'u.user_id')
                ->where('cp.conversation_id', $conversationId)
                ->where('cp.user_id', '!=', $user->user_id)
                ->where('u.role', '!=', 'Admin')
                ->pluck('cp.user_id')
                ->map(fn ($v) => (int) $v)
                ->all();
            if (!empty($nonAdminIds)) {
                $this->notifyUsers($nonAdminIds, 'New Message', 'Admin ' . $this->getDisplayName($user) . ' sent a message in "' . $title . '".', 'Information');
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'message_id' => (int) $messageId,
                'image_url' => $this->resolvePublicUrl($imagePath),
            ],
        ], 200);
    }

    public function markRead(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->ensureParticipant($conversationId, $user->user_id)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $lastId = (int) (DB::table('chat_message_tbl')->where('conversation_id', $conversationId)->max('message_id') ?? 0);
        DB::table('chat_participant_tbl')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $user->user_id)
            ->update([
                'last_read_message_id' => $lastId > 0 ? $lastId : null,
                'updated_at' => now(),
            ]);

        return response()->json(['success' => true], 200);
    }

    public function createOrGetDirectWithAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $admin = $this->getDefaultAdminUser();
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'No active Admin found'], 404);
        }

        $existing = DB::table('chat_conversation_tbl as c')
            ->join('chat_participant_tbl as p1', function ($join) use ($user) {
                $join->on('c.conversation_id', '=', 'p1.conversation_id')
                    ->where('p1.user_id', '=', $user->user_id);
            })
            ->join('chat_participant_tbl as p2', function ($join) use ($admin) {
                $join->on('c.conversation_id', '=', 'p2.conversation_id')
                    ->where('p2.user_id', '=', $admin->user_id);
            })
            ->where('c.type', 'direct')
            ->select('c.conversation_id')
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'data' => [
                    'conversation_id' => (int) $existing->conversation_id,
                    'existed' => true,
                ],
            ], 200);
        }

        $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
            'type' => 'direct',
            'title' => null,
            'created_by_user_id' => $this->isAdmin($user) ? $user->user_id : $admin->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chat_participant_tbl')->insert([
            [
                'conversation_id' => $conversationId,
                'user_id' => $user->user_id,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'conversation_id' => $conversationId,
                'user_id' => $admin->user_id,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'conversation_id' => (int) $conversationId,
                'existed' => false,
            ],
        ], 201);
    }

    public function createOrGetDirect(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'other_user_id' => 'required|integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $this->getUserByEmail($request->email);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $other = DB::table('users')
            ->where('user_id', (int) $request->other_user_id)
            ->where('status', '!=', 'Archived')
            ->first();
        if (!$other) {
            return response()->json(['success' => false, 'message' => 'Target user not found'], 404);
        }

        $userIsAdmin = $this->isAdmin($user);
        $otherIsAdmin = $this->isAdmin($other);
        if (!$userIsAdmin && !$otherIsAdmin) {
            return response()->json(['success' => false, 'message' => 'Direct chat requires an Admin'], 403);
        }

        $existing = DB::table('chat_conversation_tbl as c')
            ->join('chat_participant_tbl as p1', function ($join) use ($user) {
                $join->on('c.conversation_id', '=', 'p1.conversation_id')
                    ->where('p1.user_id', '=', $user->user_id);
            })
            ->join('chat_participant_tbl as p2', function ($join) use ($other) {
                $join->on('c.conversation_id', '=', 'p2.conversation_id')
                    ->where('p2.user_id', '=', $other->user_id);
            })
            ->where('c.type', 'direct')
            ->select('c.conversation_id')
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'data' => [
                    'conversation_id' => (int) $existing->conversation_id,
                    'existed' => true,
                ],
            ], 200);
        }

        $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
            'type' => 'direct',
            'title' => null,
            'created_by_user_id' => $user->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chat_participant_tbl')->insert([
            [
                'conversation_id' => $conversationId,
                'user_id' => $user->user_id,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'conversation_id' => $conversationId,
                'user_id' => $other->user_id,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'conversation_id' => (int) $conversationId,
                'existed' => false,
            ],
        ], 201);
    }

    public function adminCreateGroup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'title' => 'required|string|max:255',
            'participant_user_ids' => 'required|array|min:1',
            'participant_user_ids.*' => 'integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $admin = $this->getUserByEmail($request->email);
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->isAdmin($admin)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $ids = collect($request->participant_user_ids)->map(fn ($v) => (int) $v)->unique()->values();
        $adminIds = DB::table('users')->where('role', 'Admin')->where('status', 'Active')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        $ids = $ids->merge($adminIds)->unique()->values();

        $validUsers = DB::table('users')->whereIn('user_id', $ids)->where('status', '!=', 'Archived')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        if (count($validUsers) < 2) {
            return response()->json(['success' => false, 'message' => 'Invalid participants'], 422);
        }

        $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
            'type' => 'group',
            'title' => $request->title,
            'created_by_user_id' => $admin->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $participantRows = [];
        foreach ($validUsers as $uid) {
            $participantRows[] = [
                'conversation_id' => $conversationId,
                'user_id' => $uid,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('chat_participant_tbl')->insert($participantRows);

        $this->createSystemMessage((int) $conversationId, (int) $admin->user_id, 'Admin ' . $this->getDisplayName($admin) . ' has created the group.');

        $nonAdminIds = DB::table('users')->whereIn('user_id', $validUsers)->where('role', '!=', 'Admin')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        if (!empty($nonAdminIds)) {
            $this->notifyUsers($nonAdminIds, 'Added to Group Chat', 'Admin ' . $this->getDisplayName($admin) . ' added you to the group chat "' . $request->title . '".', 'Information');
        }

        $addedNames = DB::table('users')->whereIn('user_id', $nonAdminIds)->select(['firstname', 'lastname'])->get()->map(function ($u) {
            return trim(((string) ($u->firstname ?? '')) . ' ' . ((string) ($u->lastname ?? '')));
        })->all();
        if (!empty($addedNames)) {
            $this->createSystemMessage((int) $conversationId, (int) $admin->user_id, 'Admin ' . $this->getDisplayName($admin) . ' added ' . $this->formatNameList($addedNames) . ' to the group.');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'conversation_id' => (int) $conversationId,
            ],
        ], 201);
    }

    public function adminAddParticipants(Request $request, int $conversationId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'participant_user_ids' => 'required|array|min:1',
            'participant_user_ids.*' => 'integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $admin = $this->getUserByEmail($request->email);
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->isAdmin($admin)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $conversation = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->first();
        if (!$conversation) {
            return response()->json(['success' => false, 'message' => 'Conversation not found'], 404);
        }
        if (($conversation->type ?? '') !== 'group') {
            return response()->json(['success' => false, 'message' => 'Participants can only be added to group chats'], 422);
        }

        $existingIds = DB::table('chat_participant_tbl')->where('conversation_id', $conversationId)->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        $ids = collect($request->participant_user_ids)->map(fn ($v) => (int) $v)->unique()->values();
        $validUsers = DB::table('users')->whereIn('user_id', $ids)->where('status', '!=', 'Archived')->pluck('user_id')->map(fn ($v) => (int) $v)->all();

        $newUserIds = [];
        foreach ($validUsers as $uid) {
            if (!in_array((int) $uid, $existingIds, true)) {
                $newUserIds[] = (int) $uid;
            }
            DB::table('chat_participant_tbl')->updateOrInsert(
                ['conversation_id' => $conversationId, 'user_id' => $uid],
                ['last_read_message_id' => null, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $adminIds = DB::table('users')->where('role', 'Admin')->where('status', 'Active')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
        foreach ($adminIds as $aid) {
            DB::table('chat_participant_tbl')->updateOrInsert(
                ['conversation_id' => $conversationId, 'user_id' => $aid],
                ['last_read_message_id' => null, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update(['updated_at' => now()]);

        if (!empty($newUserIds)) {
            $nonAdminIds = DB::table('users')->whereIn('user_id', $newUserIds)->where('role', '!=', 'Admin')->pluck('user_id')->map(fn ($v) => (int) $v)->all();
            $groupTitle = (string) (DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->value('title') ?? 'Group Chat');
            if (!empty($nonAdminIds)) {
                $this->notifyUsers($nonAdminIds, 'Added to Group Chat', 'Admin ' . $this->getDisplayName($admin) . ' added you to the group chat "' . $groupTitle . '".', 'Information');
            }

            $addedNames = DB::table('users')->whereIn('user_id', $nonAdminIds)->select(['firstname', 'lastname'])->get()->map(function ($u) {
                return trim(((string) ($u->firstname ?? '')) . ' ' . ((string) ($u->lastname ?? '')));
            })->all();
            if (!empty($addedNames)) {
                $this->createSystemMessage((int) $conversationId, (int) $admin->user_id, 'Admin ' . $this->getDisplayName($admin) . ' added ' . $this->formatNameList($addedNames) . ' to the group.');
            }
        }

        return response()->json(['success' => true], 200);
    }

    public function adminRemoveParticipant(Request $request, int $conversationId, int $userId)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $admin = $this->getUserByEmail($request->email);
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->isAdmin($admin)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $conversation = DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->first();
        if (!$conversation) {
            return response()->json(['success' => false, 'message' => 'Conversation not found'], 404);
        }
        if (($conversation->type ?? '') !== 'group') {
            return response()->json(['success' => false, 'message' => 'Remove Participant is for group chats only'], 422);
        }

        $target = DB::table('users')->where('user_id', $userId)->first();
        if (!$target) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (($target->role ?? '') === 'Admin') {
            return response()->json(['success' => false, 'message' => 'Admin cannot be removed from group chats'], 422);
        }

        DB::table('chat_participant_tbl')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->delete();

        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update(['updated_at' => now()]);

        $groupTitle = (string) ($conversation->title ?? 'Group Chat');
        $targetName = trim(((string) ($target->firstname ?? '')) . ' ' . ((string) ($target->lastname ?? '')));
        $this->notifyUsers([(int) $userId], 'Removed from Group Chat', 'Admin ' . $this->getDisplayName($admin) . ' removed you from the group chat "' . $groupTitle . '".', 'Information');
        $this->createSystemMessage((int) $conversationId, (int) $admin->user_id, 'Admin ' . $this->getDisplayName($admin) . ' removed ' . ($targetName !== '' ? $targetName : 'a participant') . ' from the group.');

        return response()->json(['success' => true], 200);
    }

    public function adminSearchUsers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'q' => 'nullable|string|max:100',
            'role' => 'nullable|string|in:SPES,Applicant,Admin',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $admin = $this->getUserByEmail($request->email);
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
        if (!$this->isAdmin($admin)) {
            return response()->json(['success' => false, 'message' => 'Access denied'], 403);
        }

        $q = trim((string) $request->input('q', ''));
        $role = $request->input('role');
        $limit = (int) ($request->input('limit') ?? 20);

        $query = DB::table('users')
            ->where('status', '!=', 'Archived')
            ->select(['user_id', 'firstname', 'lastname', 'email', 'role']);

        if ($role) {
            $query->where('role', $role);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('firstname', 'like', '%' . $q . '%')
                    ->orWhere('lastname', 'like', '%' . $q . '%')
                    ->orWhere('email', 'like', '%' . $q . '%');
            });
        }

        $users = $query->orderBy('lastname')->orderBy('firstname')->limit($limit)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
            ],
        ], 200);
    }
}
