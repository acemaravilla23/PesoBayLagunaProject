import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import '../config/api_config.dart';
import '../config/network_config.dart';
import 'api_service.dart';
import 'auth_service.dart';

class GoScanService {
  static String get flaskBaseUrl => NetworkConfig.flaskBaseUrl;
  static String get laravelBaseUrl => '${ApiConfig.baseUrl}/goscan';

  static Future<Map<String, dynamic>> getBrgyIndigencyOcrData({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/ocr/brgy-indigency');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      request.fields['options'] = jsonEncode({'return_boxes': true, 'disable_threshold': true});
      final streamed = await request.send().timeout(
        const Duration(seconds: 90),
        onTimeout: () {
          throw Exception('OCR timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get OCR boxes: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting Brgy Indigency OCR boxes: $e');
    }
  }

  static Future<Map<String, dynamic>> processBrgyIndigency({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/process/brgy-indigency');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      
      // Add user info if available
      if (AuthService.currentUser == null) {
        // Attempt to load from storage if not already loaded
        await AuthService.initialize();
      }
      final user = AuthService.currentUser;
      if (user != null) {
        request.fields['email'] = user.email;
        request.fields['first_name'] = user.firstName;
        request.fields['last_name'] = user.lastName;
        request.fields['middle_name'] = user.middleName ?? '';

        String barangay = user.barangay ?? '';
        String municipality = user.municipality ?? '';
        String province = user.province ?? '';

        if (barangay.trim().isEmpty) {
          try {
            final resp = await ApiService.get(
              '/profile/contact?email=${Uri.encodeComponent(user.email)}',
              requiresAuth: true,
            );

            final data = (resp['data'] as Map<String, dynamic>?);
            if (resp['success'] == true && data != null) {
              barangay = (data['barangay'] ?? '').toString();
              municipality = (data['municipality'] ?? '').toString();
              province = (data['province'] ?? '').toString();
            }
          } catch (_) {
            // Ignore and proceed with whatever we have
          }
        }

        if (barangay.trim().isNotEmpty) {
          request.fields['barangay'] = barangay.trim();
        }
        if (municipality.trim().isNotEmpty) {
          request.fields['municipality'] = municipality.trim();
        }
        if (province.trim().isNotEmpty) {
          request.fields['province'] = province.trim();
        }
      }

      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      final streamed = await request.send().timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Processing timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to process image: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error processing Brgy Indigency: $e');
    }
  }

  static Future<Map<String, dynamic>> getFirstSemCogOcrData({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/ocr/1st-sem-cog');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      request.fields['options'] = jsonEncode({'return_boxes': true, 'disable_threshold': true});
      final streamed = await request.send().timeout(
        const Duration(seconds: 90),
        onTimeout: () {
          throw Exception('OCR timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get OCR boxes: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting 1st Sem COG OCR boxes: $e');
    }
  }

  static Future<Map<String, dynamic>> processFirstSemCog({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/process/1st-sem-cog');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      
      // Add user info if available
      if (AuthService.currentUser == null) {
        // Attempt to load from storage if not already loaded
        await AuthService.initialize();
      }
      final user = AuthService.currentUser;
      if (user != null) {
        request.fields['first_name'] = user.firstName;
        request.fields['last_name'] = user.lastName;
        request.fields['middle_name'] = user.middleName ?? '';
      }

      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      final streamed = await request.send().timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Processing timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to process image: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error processing 1st Sem COG: $e');
    }
  }



  /// Submit verified document
  static Future<Map<String, dynamic>> submitDocument({
    required String documentType,
    required double confidenceScore,
    required String results,
    required Map<String, dynamic> extractedData,
    String? reason,
    String? filePath,
    String? capturedImageBase64,
    String? processedImageBase64,
  }) async {
    try {
      final uri = Uri.parse('$laravelBaseUrl/submit-document');
      
      // Get user email
      if (AuthService.currentUser == null) {
        await AuthService.initialize(); 
      }
      final userEmail = AuthService.currentUser?.email;
      if (userEmail == null) {
        throw Exception('User email not found. Please log in.');
      }

      final body = {
        'email': userEmail,
        'document_type': documentType,
        'confidence_score': confidenceScore,
        'results': results,
        'extracted_data': extractedData,
      };
      if (reason != null && reason.isNotEmpty) {
        body['reason'] = reason;
      }
      
      if (capturedImageBase64 != null && capturedImageBase64.isNotEmpty) {
        body['captured_image_base64'] = capturedImageBase64;
      } else if (filePath != null) {
        body['captured_document'] = filePath;
      }
      if (processedImageBase64 != null && processedImageBase64.isNotEmpty) {
        body['processed_image_base64'] = processedImageBase64;
      }

      final response = await http.post(
        uri,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode(body),
      ).timeout(const Duration(seconds: 30));

      if (response.statusCode == 200 || response.statusCode == 201) {
        return jsonDecode(response.body);
      } else {
        // Try to parse error message
        String errorMessage = '${response.statusCode} - ${response.body}';
        try {
          final errorBody = jsonDecode(response.body);
          if (errorBody['message'] != null) {
            errorMessage = errorBody['message'];
            if (errorBody['errors'] != null) {
              errorMessage += ': ${errorBody['errors'].toString()}';
            }
            if (errorBody['error'] != null) {
              errorMessage += ': ${errorBody['error'].toString()}';
            }
          }
        } catch (_) {}
        throw Exception('Failed to submit document: $errorMessage');
      }
    } catch (e) {
      throw Exception('Error submitting document: $e');
    }
  }
  
  /// Test connection to GoScan backend
  static Future<bool> testConnection() async {
    try {
      // Try health endpoint first
      final health = await http.get(
        Uri.parse('$flaskBaseUrl/health'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 5));
      if (health.statusCode == 200) return true;

      // Fallback to base path; accept 200 or 404 as network reachable
      final base = await http.get(
        Uri.parse('$flaskBaseUrl/'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 5));
      return base.statusCode == 200 || base.statusCode == 404;
    } catch (e) {
      print('Connection test failed: $e');
      return false;
    }
  }

  /// Get OCR data (boxes) for Birth Certificate
  static Future<Map<String, dynamic>> getBirthCertOcrData({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/ocr/birth-certificate');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      request.fields['options'] = jsonEncode({'return_boxes': true, 'disable_threshold': true});
      final streamed = await request.send().timeout(
        const Duration(seconds: 90),
        onTimeout: () {
          throw Exception('OCR timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get OCR boxes: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting OCR boxes: $e');
    }
  }

  /// Get OCR data (boxes) for 1st Sem Registration Form
  static Future<Map<String, dynamic>> getFirstSemRegFormOcrData({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/ocr/1st-sem-regform');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      request.fields['options'] = jsonEncode({'return_boxes': true, 'disable_threshold': true});
      final streamed = await request.send().timeout(
        const Duration(seconds: 90),
        onTimeout: () {
          throw Exception('OCR timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get OCR boxes: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting RegForm OCR boxes: $e');
    }
  }
  
  /// Get OCR data (boxes) for 2nd Sem Registration Form

  /// Process birth certificate image and return processed preview
  static Future<Map<String, dynamic>> processBirthCertificate({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/process/birth-certificate');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      final streamed = await request.send().timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Processing timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to process image: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error processing birth certificate: $e');
    }
  }

  /// Process 1st Semester Registration Form image and return processed preview
  static Future<Map<String, dynamic>> processFirstSemRegForm({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/process/1st-sem-regform');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      
      // Add user info if available
      if (AuthService.currentUser == null) {
        // Attempt to load from storage if not already loaded
        await AuthService.initialize();
      }
      final user = AuthService.currentUser;
      if (user != null) {
        request.fields['first_name'] = user.firstName;
        request.fields['last_name'] = user.lastName;
        request.fields['middle_name'] = user.middleName ?? '';
      }

      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      final streamed = await request.send().timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Processing timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to process image: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error processing 1st Sem RegForm: $e');
    }
  }

  /// Verify document using GoScan backend
  static Future<Map<String, dynamic>> verifyDocument({
    required XFile imageFile,
    String? documentType,
    String? userId,
    String? sessionId,
  }) async {
    try {
      // Attempt a lightweight connection check but continue regardless
      await testConnection();
      // Convert image to base64
      final bytes = await imageFile.readAsBytes();
      final base64Image = base64Encode(bytes);
      
      final response = await http.post(
        Uri.parse('$flaskBaseUrl/verify-document'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'image_data': base64Image,
          'document_type': documentType ?? 'application_form',
          'user_id': userId,
          'session_id': sessionId,
        }),
      ).timeout(
        const Duration(seconds: 120), // Increased timeout to 2 minutes
        onTimeout: () {
          throw Exception('Request timed out. Please try again.');
        },
      );
      
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to verify document: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error verifying document: $e');
    }
  }
  
  /// Extract text from document
  static Future<Map<String, dynamic>> extractText({
    required XFile imageFile,
    String? documentType,
  }) async {
    try {
      // Convert image to base64
      final bytes = await imageFile.readAsBytes();
      final base64Image = base64Encode(bytes);
      
      final response = await http.post(
        Uri.parse('$flaskBaseUrl/extract-text'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'image_data': base64Image,
          'document_type': documentType ?? 'application_form',
        }),
      );
      
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to extract text: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error extracting text: $e');
    }
  }
  
  /// Validate extracted fields
  static Future<Map<String, dynamic>> validateFields({
    required Map<String, dynamic> extractedData,
    String? documentType,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$flaskBaseUrl/validate-fields'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'extracted_data': extractedData,
          'document_type': documentType ?? 'application_form',
        }),
      );
      
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to validate fields: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error validating fields: $e');
    }
  }
  
  /// Get available document templates
  static Future<Map<String, dynamic>> getTemplates() async {
    try {
      final response = await http.get(
        Uri.parse('$laravelBaseUrl/templates'),
        headers: {
          'Content-Type': 'application/json',
        },
      );
      
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get templates: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting templates: $e');
    }
  }
  
  /// Save extracted fields to Laravel backend
  static Future<Map<String, dynamic>> saveExtractedFields({
    required Map<String, dynamic> extractedData,
    required String documentType,
    String? userId,
    String? sessionId,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$laravelBaseUrl/save-fields'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'extracted_data': extractedData,
          'document_type': documentType,
          'user_id': userId,
          'session_id': sessionId,
        }),
      );
      
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to save fields: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error saving fields: $e');
    }
  }
  
  /// Verify Barangay Indigency using dedicated endpoint
  static Future<Map<String, dynamic>> verifyBarangayIndigency({
    required XFile imageFile,
    String municipality = 'Bay',
    String? barangay,
    String? expectedApplicantName,
    String? userId,
    String? sessionId,
  }) async {
    try {
      // Attempt a lightweight connection check but continue regardless
      await testConnection();
      final bytes = await imageFile.readAsBytes();
      final base64Image = base64Encode(bytes);

      final payload = {
        'image_data': base64Image,
        'municipality': municipality,
        if (barangay != null && barangay.isNotEmpty) 'barangay': barangay,
        if (expectedApplicantName != null && expectedApplicantName.isNotEmpty)
          'expected_applicant_name': expectedApplicantName,
        'options': {
          'preserve_color': true,
          'deskew': true,
          'contrast_boost': true,
          'sharpen': true,
        },
        'reference': {
          'use_offline_cache': true,
        },
        'session_id': sessionId,
        'user_id': userId,
        'document_type': 'brgy_indigency',
      };

      final response = await http.post(
        Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/verify/brgy-indigency'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode(payload),
      ).timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Request timed out. Please try again.');
        },
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to verify Barangay Indigency: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error verifying Barangay Indigency: $e');
    }
  }

  static Future<Map<String, dynamic>> getSecondSemRegFormOcrData({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/ocr/2nd-sem-regform');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      request.fields['options'] = jsonEncode({'return_boxes': true, 'disable_threshold': true});
      final streamed = await request.send().timeout(
        const Duration(seconds: 90),
        onTimeout: () {
          throw Exception('OCR timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to get OCR boxes: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error getting 2nd Sem RegForm OCR boxes: $e');
    }
  }

  static Future<Map<String, dynamic>> processSecondSemRegForm({
    required XFile imageFile,
  }) async {
    try {
      final uri = Uri.parse('${NetworkConfig.flaskBaseUrl}/documents/process/2nd-sem-regform');
      final request = http.MultipartRequest('POST', uri);
      request.headers['Accept'] = 'application/json';
      
      // Add user info if available
      if (AuthService.currentUser == null) {
        // Attempt to load from storage if not already loaded
        await AuthService.initialize();
      }
      final user = AuthService.currentUser;
      if (user != null) {
        request.fields['first_name'] = user.firstName;
        request.fields['last_name'] = user.lastName;
        request.fields['middle_name'] = user.middleName ?? '';
      }

      request.files.add(await http.MultipartFile.fromPath(
        'file',
        imageFile.path,
        filename: imageFile.name,
      ));
      final streamed = await request.send().timeout(
        const Duration(seconds: 120),
        onTimeout: () {
          throw Exception('Processing timed out. Please try again.');
        },
      );
      final response = await http.Response.fromStream(streamed);
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to process image: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error processing 2nd Sem RegForm: $e');
    }
  }
}
