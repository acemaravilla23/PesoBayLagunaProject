import 'package:flutter/material.dart';
import '../../../services/chat_service.dart';
import 'chat_room_screen.dart';

class ChatListScreen extends StatefulWidget {
  const ChatListScreen({super.key});

  @override
  State<ChatListScreen> createState() => _ChatListScreenState();
}

class _ChatListScreenState extends State<ChatListScreen> {
  bool _loading = false;
  List<dynamic> _conversations = [];

  String _formatTime(String? raw) {
    if (raw == null || raw.isEmpty) return '';
    final dt = DateTime.tryParse(raw);
    if (dt == null) return '';
    final local = dt.toLocal();
    final now = DateTime.now();
    final sameDay = now.year == local.year && now.month == local.month && now.day == local.day;
    final hh = local.hour % 12 == 0 ? 12 : local.hour % 12;
    final mm = local.minute.toString().padLeft(2, '0');
    final ap = local.hour >= 12 ? 'PM' : 'AM';
    if (sameDay) return '$hh:$mm $ap';
    return '${local.month}/${local.day}/${local.year}';
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
    });
    try {
      final res = await ChatService.listConversations();
      if (res['success'] == true) {
        setState(() {
          _conversations = res['data']?['conversations'] ?? [];
          _conversations.sort((a, b) {
            final ma = (a as Map<String, dynamic>)['last_message'] as Map<String, dynamic>?;
            final mb = (b as Map<String, dynamic>)['last_message'] as Map<String, dynamic>?;
            final sa = (ma?['created_at'] ?? a['updated_at'] ?? '').toString();
            final sb = (mb?['created_at'] ?? b['updated_at'] ?? '').toString();
            final ta = DateTime.tryParse(sa)?.millisecondsSinceEpoch ?? 0;
            final tb = DateTime.tryParse(sb)?.millisecondsSinceEpoch ?? 0;
            return tb.compareTo(ta);
          });
        });
      } else {
        throw Exception(res['message'] ?? 'Failed to load conversations');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString().replaceAll('Exception: ', '')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _loading = false;
        });
      }
    }
  }

  Future<void> _messageAdmin() async {
    try {
      final res = await ChatService.directWithAdmin();
      if (res['success'] == true) {
        final id = res['data']?['conversation_id'];
        if (id != null && mounted) {
          await Navigator.of(context).push(
            MaterialPageRoute(
              builder: (context) => ChatRoomScreen(conversationId: id),
            ),
          );
          await _load();
        }
      } else {
        throw Exception(res['message'] ?? 'Failed to open chat');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString().replaceAll('Exception: ', '')),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(
          'Messages',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w700,
          ),
        ),
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF1F2937),
        elevation: 1,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _loading ? null : _load,
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _conversations.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 120),
                      Center(
                        child: Text(
                          'No conversations yet',
                          style: TextStyle(
                            color: Colors.grey,
                            fontFamily: 'Inter',
                          ),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    itemCount: _conversations.length,
                    separatorBuilder: (_, __) => const Divider(height: 1),
                    itemBuilder: (context, index) {
                      final c = _conversations[index] as Map<String, dynamic>;
                      final title = (c['title'] ?? '').toString();
                      final avatarUrl = (c['avatar_url'] ?? '').toString();
                      final last = c['last_message'] as Map<String, dynamic>?;
                      final preview = (last?['body'] ?? 'No messages yet').toString();
                      final lastAt = (last?['created_at'] ?? c['updated_at'] ?? '').toString();
                      final timeText = _formatTime(lastAt);
                      final unread = (c['unread_count'] ?? 0) as int;

                      return InkWell(
                        onTap: () async {
                          final id = c['conversation_id'];
                          if (id != null) {
                            await Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (context) => ChatRoomScreen(
                                  conversationId: id,
                                  title: title.isEmpty ? 'Chat' : title,
                                  avatarUrl: avatarUrl.isEmpty ? null : avatarUrl,
                                ),
                              ),
                            );
                            await _load();
                          }
                        },
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          child: Row(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Container(
                                  width: 44,
                                  height: 44,
                                  color: const Color(0xFFEFF6FF),
                                  child: avatarUrl.isNotEmpty
                                      ? Image.network(
                                          avatarUrl,
                                          fit: BoxFit.cover,
                                          errorBuilder: (_, __, ___) => Center(
                                            child: Text(
                                              (title.isEmpty ? 'C' : title[0]).toUpperCase(),
                                              style: const TextStyle(
                                                fontWeight: FontWeight.w800,
                                                color: Color(0xFF2563EB),
                                              ),
                                            ),
                                          ),
                                        )
                                      : Center(
                                          child: Text(
                                            (title.isEmpty ? 'C' : title[0]).toUpperCase(),
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w800,
                                              color: Color(0xFF2563EB),
                                            ),
                                          ),
                                        ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            title.isEmpty ? 'Chat' : title,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w700,
                                              fontFamily: 'Inter',
                                              color: Color(0xFF111827),
                                            ),
                                          ),
                                        ),
                                        if (timeText.isNotEmpty)
                                          Text(
                                            timeText,
                                            style: const TextStyle(
                                              fontSize: 12,
                                              color: Color(0xFF6B7280),
                                              fontFamily: 'Inter',
                                            ),
                                          ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            preview,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontFamily: 'Inter',
                                              color: Color(0xFF6B7280),
                                            ),
                                          ),
                                        ),
                                        if (unread > 0) ...[
                                          const SizedBox(width: 10),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFEF4444),
                                              borderRadius: BorderRadius.circular(999),
                                            ),
                                            child: Text(
                                              unread > 99 ? '99+' : unread.toString(),
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontSize: 12,
                                                fontWeight: FontWeight.w700,
                                              ),
                                            ),
                                          ),
                                        ],
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: const Color(0xFF2563EB),
        foregroundColor: Colors.white,
        onPressed: _messageAdmin,
        icon: const Icon(Icons.chat_bubble_outline, color: Colors.white),
        label: const Text(
          'Message Admin',
          style: TextStyle(
            color: Colors.white,
            fontFamily: 'Inter',
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
    );
  }
}
