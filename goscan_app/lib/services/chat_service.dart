import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import 'dart:io';
import 'api_service.dart';
import 'auth_service.dart';

class ChatService {
  static Future<String?> _getEmail() async {
    // 1. Check in-memory session first (for non-persisted logins)
    if (AuthService.currentUser != null) {
      return AuthService.currentUser!.email;
    }

    // 2. Fallback to SharedPreferences for persisted sessions
    final prefs = await SharedPreferences.getInstance();
    final userDataString = prefs.getString('user_data');
    if (userDataString == null) return null;
    
    try {
      final userData = json.decode(userDataString);
      return userData['email'];
    } catch (e) {
      return null;
    }
  }

  static Future<Map<String, dynamic>> listConversations() async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }
    return ApiService.get('/chat/conversations?email=${Uri.encodeComponent(email)}');
  }

  static Future<Map<String, dynamic>> getMessages(int conversationId, {int limit = 50, int? beforeId}) async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }
    var endpoint = '/chat/conversations/$conversationId/messages?email=${Uri.encodeComponent(email)}&limit=$limit';
    if (beforeId != null) {
      endpoint += '&before_id=$beforeId';
    }
    return ApiService.get(endpoint);
  }

  static Future<Map<String, dynamic>> sendMessage(int conversationId, String body) async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }
    return ApiService.post('/chat/messages', {
      'email': email,
      'conversation_id': conversationId,
      'body': body,
    });
  }

  static Future<Map<String, dynamic>> sendImageMessage(
    int conversationId,
    File imageFile, {
    String? body,
  }) async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }

    final payload = <String, String>{
      'email': email,
      'conversation_id': conversationId.toString(),
    };

    final trimmed = (body ?? '').trim();
    if (trimmed.isNotEmpty) {
      payload['body'] = trimmed;
    }

    return ApiService.uploadFile(
      '/chat/messages',
      imageFile,
      'image',
      additionalData: payload,
    );
  }

  static Future<Map<String, dynamic>> markRead(int conversationId) async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }
    return ApiService.post('/chat/conversations/$conversationId/read', {
      'email': email,
    });
  }

  static Future<Map<String, dynamic>> directWithAdmin() async {
    final email = await _getEmail();
    if (email == null) {
      return {'success': false, 'message': 'Not logged in'};
    }
    return ApiService.post('/chat/direct-with-admin', {
      'email': email,
    });
  }
}
