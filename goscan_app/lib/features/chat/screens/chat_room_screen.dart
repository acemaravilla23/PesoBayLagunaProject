import 'dart:async';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../../../config/api_config.dart';
import '../../../services/chat_service.dart';
import '../../../services/auth_service.dart';

class ChatRoomScreen extends StatefulWidget {
  final int conversationId;
  final String? title;
  final String? avatarUrl;

  const ChatRoomScreen({
    super.key,
    required this.conversationId,
    this.title,
    this.avatarUrl,
  });

  @override
  State<ChatRoomScreen> createState() => _ChatRoomScreenState();
}

class _ChatRoomScreenState extends State<ChatRoomScreen> {
  final TextEditingController _controller = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  bool _loading = false;
  bool _sending = false;
  List<dynamic> _messages = [];
  Timer? _pollTimer;
  int? _myUserId;
  String _title = 'Chat';
  String? _avatarUrl;
  String? _myAvatarUrl;
  File? _pendingImage;

  String _formatTime(String? raw) {
    if (raw == null || raw.isEmpty) return '';
    final dt = DateTime.tryParse(raw);
    if (dt == null) return '';
    final local = dt.toLocal();
    final hh = local.hour % 12 == 0 ? 12 : local.hour % 12;
    final mm = local.minute.toString().padLeft(2, '0');
    final ap = local.hour >= 12 ? 'PM' : 'AM';
    return '$hh:$mm $ap';
  }

  Future<void> _loadConversationMeta() async {
    try {
      if ((widget.title ?? '').toString().isNotEmpty) {
        setState(() {
          _title = widget.title!;
          _avatarUrl = widget.avatarUrl;
        });
        return;
      }
      final res = await ChatService.listConversations();
      if (res['success'] == true) {
        final conversations = (res['data']?['conversations'] ?? []) as List<dynamic>;
        for (final c in conversations) {
          if (c is Map<String, dynamic> && c['conversation_id'] == widget.conversationId) {
            setState(() {
              _title = (c['title'] ?? 'Chat').toString();
              final url = (c['avatar_url'] ?? '').toString();
              _avatarUrl = url.isEmpty ? null : url;
            });
            break;
          }
        }
      }
    } catch (_) {}
  }

  Future<void> _loadMyProfilePicture() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final userDataString = prefs.getString('user_data');
      if (userDataString == null) return;
      final userData = json.decode(userDataString);
      final email = userData['email'];

      final response = await http.get(
        Uri.parse('${ApiConfig.baseUrl}/profile/details?email=${Uri.encodeComponent(email)}'),
      );
      if (response.statusCode != 200) return;
      final data = json.decode(response.body);
      if (data['success'] == true && data['data']?['profile_pic'] != null && data['data']['profile_pic'].toString().isNotEmpty) {
        setState(() {
          _myAvatarUrl = '${ApiConfig.staticUrl}/${data['data']['profile_pic']}';
        });
      }
    } catch (_) {}
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
    });
    try {
      final res = await ChatService.getMessages(widget.conversationId, limit: 80);
      if (res['success'] == true) {
        final msgs = res['data']?['messages'] ?? [];
        setState(() {
          _messages = msgs;
        });
        await ChatService.markRead(widget.conversationId);
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (_scrollController.hasClients) {
            _scrollController.jumpTo(_scrollController.position.maxScrollExtent);
          }
        });
      } else {
        throw Exception(res['message'] ?? 'Failed to load messages');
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

  Future<void> _send() async {
    final text = _controller.text.trim();
    if (_sending) return;
    if (text.isEmpty && _pendingImage == null) return;

    setState(() {
      _sending = true;
    });

    try {
      final res = _pendingImage != null
          ? await ChatService.sendImageMessage(
              widget.conversationId,
              _pendingImage!,
              body: text.isEmpty ? null : text,
            )
          : await ChatService.sendMessage(widget.conversationId, text);
      if (res['success'] == true) {
        _controller.clear();
        setState(() {
          _pendingImage = null;
        });
        await _load();
      } else {
        throw Exception(res['message'] ?? 'Failed to send');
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
          _sending = false;
        });
      }
    }
  }

  Future<void> _pickImage() async {
    try {
      final picker = ImagePicker();
      final picked = await picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
      );
      if (picked == null) return;
      if (!mounted) return;
      setState(() {
        _pendingImage = File(picked.path);
      });
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceAll('Exception: ', '')),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _openImageViewer(String url) {
    if (url.isEmpty) return;
    showDialog(
      context: context,
      builder: (context) {
        return Dialog(
          insetPadding: const EdgeInsets.all(12),
          backgroundColor: Colors.black,
          child: Stack(
            children: [
              Positioned.fill(
                child: InteractiveViewer(
                  minScale: 0.8,
                  maxScale: 4,
                  child: Image.network(url, fit: BoxFit.contain),
                ),
              ),
              Positioned(
                top: 8,
                right: 8,
                child: IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close, color: Colors.white),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  bool _isMine(Map<String, dynamic> m) {
    final senderId = m['sender_user_id'];
    if (_myUserId == null || senderId == null) return false;
    return senderId == _myUserId;
  }

  @override
  void initState() {
    super.initState();
    _myUserId = AuthService.currentUser?.id;
    _title = widget.title ?? 'Chat';
    _avatarUrl = widget.avatarUrl;
    _loadConversationMeta();
    _loadMyProfilePicture();
    _load();
    _pollTimer = Timer.periodic(const Duration(seconds: 3), (_) {
      _load();
    });
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _controller.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: Container(
                width: 36,
                height: 36,
                color: const Color(0xFFEFF6FF),
                child: _avatarUrl != null
                    ? Image.network(
                        _avatarUrl!,
                        fit: BoxFit.cover,
                        errorBuilder: (_, __, ___) => Center(
                          child: Text(
                            _title.isNotEmpty ? _title[0].toUpperCase() : 'C',
                            style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF2563EB)),
                          ),
                        ),
                      )
                    : Center(
                        child: Text(
                          _title.isNotEmpty ? _title[0].toUpperCase() : 'C',
                          style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF2563EB)),
                        ),
                      ),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                _title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontFamily: 'Poppins', fontWeight: FontWeight.w700),
              ),
            ),
          ],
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
      body: Column(
        children: [
          Expanded(
            child: _loading && _messages.isEmpty
                ? const Center(child: CircularProgressIndicator())
                : ListView.builder(
                    controller: _scrollController,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    itemCount: _messages.length,
                    itemBuilder: (context, index) {
                      final m = _messages[index] as Map<String, dynamic>;
                      final mine = _isMine(m);
                      final type = (m['type'] ?? 'text').toString();
                      final body = (m['body'] ?? '').toString();
                      final createdAt = (m['created_at'] ?? '').toString();
                      final senderName = '${m['lastname'] ?? ''}${(m['firstname'] ?? '').toString().isNotEmpty ? ', ${m['firstname']}' : ''}';
                      final senderAvatarUrl = (m['sender_avatar_url'] ?? '').toString();
                      final imageUrl = (m['image_url'] ?? '').toString();

                      if (type == 'system') {
                        return Padding(
                          padding: const EdgeInsets.symmetric(vertical: 6),
                          child: Center(
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF3F4F6),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                body,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: Color(0xFF6B7280),
                                  fontFamily: 'Inter',
                                ),
                              ),
                            ),
                          ),
                        );
                      }

                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          mainAxisAlignment: mine ? MainAxisAlignment.end : MainAxisAlignment.start,
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            if (!mine) ...[
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Container(
                                  width: 30,
                                  height: 30,
                                  color: const Color(0xFFEFF6FF),
                                  child: senderAvatarUrl.isNotEmpty
                                      ? Image.network(
                                          senderAvatarUrl,
                                          fit: BoxFit.cover,
                                          errorBuilder: (_, __, ___) => Center(
                                            child: Text(
                                              senderName.trim().isEmpty ? 'U' : senderName.trim()[0].toUpperCase(),
                                              style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF2563EB)),
                                            ),
                                          ),
                                        )
                                      : Center(
                                          child: Text(
                                            senderName.trim().isEmpty ? 'U' : senderName.trim()[0].toUpperCase(),
                                            style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF2563EB)),
                                          ),
                                        ),
                                ),
                              ),
                              const SizedBox(width: 8),
                            ],
                            Flexible(
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                decoration: BoxDecoration(
                                  color: mine ? const Color(0xFF2563EB) : const Color(0xFFF3F4F6),
                                  borderRadius: BorderRadius.circular(14),
                                ),
                                child: Column(
                                  crossAxisAlignment: mine ? CrossAxisAlignment.end : CrossAxisAlignment.start,
                                  children: [
                                    if (!mine && senderName.trim().isNotEmpty)
                                      Text(
                                        senderName.trim(),
                                        style: const TextStyle(
                                          fontSize: 11,
                                          color: Color(0xFF6B7280),
                                          fontWeight: FontWeight.w600,
                                          fontFamily: 'Inter',
                                        ),
                                      ),
                                    if (imageUrl.isNotEmpty)
                                      GestureDetector(
                                        onTap: () => _openImageViewer(imageUrl),
                                        child: ClipRRect(
                                          borderRadius: BorderRadius.circular(12),
                                          child: Container(
                                            constraints: const BoxConstraints(maxHeight: 220, maxWidth: 260),
                                            child: Image.network(
                                              imageUrl,
                                              fit: BoxFit.cover,
                                              errorBuilder: (_, __, ___) => Container(
                                                height: 120,
                                                width: 180,
                                                color: mine ? const Color(0xFF1D4ED8) : const Color(0xFFE5E7EB),
                                                alignment: Alignment.center,
                                                child: Icon(
                                                  Icons.broken_image,
                                                  color: mine ? Colors.white70 : Colors.black45,
                                                ),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ),
                                    if (imageUrl.isNotEmpty && body.trim().isNotEmpty) const SizedBox(height: 8),
                                    if (body.trim().isNotEmpty)
                                      Text(
                                        body,
                                        style: TextStyle(
                                          color: mine ? Colors.white : const Color(0xFF111827),
                                          fontFamily: 'Inter',
                                        ),
                                      ),
                                    const SizedBox(height: 4),
                                    Text(
                                      _formatTime(createdAt),
                                      style: TextStyle(
                                        fontSize: 10,
                                        color: mine ? Colors.white70 : Colors.black45,
                                        fontFamily: 'Inter',
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            if (mine) ...[
                              const SizedBox(width: 8),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Container(
                                  width: 30,
                                  height: 30,
                                  color: const Color(0xFFEFF6FF),
                                  child: (_myAvatarUrl ?? '').isNotEmpty
                                      ? Image.network(
                                          _myAvatarUrl!,
                                          fit: BoxFit.cover,
                                          errorBuilder: (_, __, ___) => const Icon(Icons.person, color: Color(0xFF2563EB), size: 18),
                                        )
                                      : const Icon(Icons.person, color: Color(0xFF2563EB), size: 18),
                                ),
                              ),
                            ],
                          ],
                        ),
                      );
                    },
                  ),
          ),
          SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (_pendingImage != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF3F4F6),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Row(
                          children: [
                            ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.file(
                                _pendingImage!,
                                width: 52,
                                height: 52,
                                fit: BoxFit.cover,
                              ),
                            ),
                            const SizedBox(width: 10),
                            const Expanded(
                              child: Text(
                                'Photo attached',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(fontFamily: 'Inter', fontSize: 12, color: Color(0xFF374151)),
                              ),
                            ),
                            IconButton(
                              onPressed: _sending
                                  ? null
                                  : () {
                                      setState(() {
                                        _pendingImage = null;
                                      });
                                    },
                              icon: const Icon(Icons.close),
                            ),
                          ],
                        ),
                      ),
                    ),
                  Row(
                    children: [
                      IconButton(
                        onPressed: _sending ? null : _pickImage,
                        icon: const Icon(Icons.photo),
                        color: const Color(0xFF2563EB),
                      ),
                      Expanded(
                        child: TextField(
                          controller: _controller,
                          textInputAction: TextInputAction.send,
                          onSubmitted: (_) => _send(),
                          decoration: InputDecoration(
                            hintText: 'Type a message...',
                            filled: true,
                            fillColor: const Color(0xFFF3F4F6),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      ElevatedButton(
                        onPressed: _sending ? null : _send,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: _sending
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                              )
                            : const Icon(Icons.send, size: 18),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
