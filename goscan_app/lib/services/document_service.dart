import 'package:url_launcher/url_launcher.dart';
import 'package:http/http.dart' as http;
import '../config/api_config.dart';
import 'api_service.dart';
import 'auth_service.dart';

class DocumentService {
  
  /// Download a document from the Laravel API
  static Future<bool> downloadDocument(String documentType, String fileName, {Map<String, dynamic>? queryParams}) async {
    try {
      // Get the API endpoint for the document type
      String endpoint = _getDocumentEndpoint(documentType);
      
      // Append user email for filled documents generation
      if (documentType == 'application_form' || documentType == 'letter_of_verification') {
        final user = AuthService.currentUser;
        if (user == null || user.email.isEmpty) {
          throw Exception('No logged-in user. Please log in first.');
        }
        final emailParam = Uri.encodeComponent(user.email);
        if (!endpoint.contains('?')) {
          endpoint = '$endpoint?email=$emailParam';
        } else if (!endpoint.contains('email=')) {
          endpoint = '$endpoint&email=$emailParam';
        }
      } else if (documentType == 'certificate_employment' || documentType == 'school_certification' || documentType == 'rules_undertaking' || documentType == 'endorsement_renewal') {
        final user = AuthService.currentUser;
        if (user != null && user.email.isNotEmpty) {
          final emailParam = Uri.encodeComponent(user.email);
          if (!endpoint.contains('?')) {
            endpoint = '$endpoint?email=$emailParam';
          } else if (!endpoint.contains('email=')) {
            endpoint = '$endpoint&email=$emailParam';
          }
        }
      }

      // Append additional query parameters
      if (queryParams != null) {
        queryParams.forEach((key, value) {
          final val = Uri.encodeComponent(value.toString());
          if (!endpoint.contains('?')) {
            endpoint = '$endpoint?$key=$val';
          } else {
            endpoint = '$endpoint&$key=$val';
          }
        });
      }

      // Create the download URL
      final url = '${ApiService.baseUrl}$endpoint';
      final uri = Uri.parse(url);
      
      // Launch the download URL in the browser/download manager
      if (await canLaunchUrl(uri)) {
        await launchUrl(
          uri,
          mode: LaunchMode.externalApplication,
        );
        return true;
      } else {
        throw Exception('Cannot open download URL');
      }
    } catch (e) {
      print('Error downloading document: $e');
      throw Exception('Download failed: $e');
    }
  }

  /// Get list of available documents from API
  static Future<List<Map<String, dynamic>>> getDocumentsList() async {
    try {
      final response = await ApiService.get('/documents/list');
      
      if (response['success'] == true) {
        final documents = response['data']['documents'] as List;
        return documents.cast<Map<String, dynamic>>();
      } else {
        throw Exception(response['message'] ?? 'Failed to get documents list');
      }
    } catch (e) {
      print('Error getting documents list: $e');
      rethrow;
    }
  }

  /// Check if a document is available for download
  static Future<bool> checkDocumentAvailability(String documentId) async {
    try {
      final response = await ApiService.get('/documents/check-availability?document_id=$documentId');
      
      if (response['success'] == true) {
        return response['data']['is_available'] ?? false;
      } else {
        return false;
      }
    } catch (e) {
      print('Error checking document availability: $e');
      return false;
    }
  }

  /// Download specific documents and mark as submitted
  static Future<bool> downloadApplicationForm() async {
    final flaskOk = await _flaskAvailable();
    if (flaskOk) {
      final success = await downloadDocument('application_form', 'SPES Application Form.docx');
      if (success) {
        await _markDocumentAsSubmitted('application_form', 'folder1');
      }
      return success;
    }
    try {
      final user = AuthService.currentUser;
      if (user == null || user.email.isEmpty) {
        throw Exception('No logged-in user. Please log in first.');
      }
      String endpoint = '/documents/application-form/pdf-html';
      final emailParam = Uri.encodeComponent(user.email);
      endpoint = endpoint.contains('?') ? '$endpoint&email=$emailParam' : '$endpoint?email=$emailParam';
      final url = '${ApiService.baseUrl}$endpoint';
      final uri = Uri.parse(url);
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
        await _markDocumentAsSubmitted('application_form', 'folder1');
        return true;
      } else {
        throw Exception('Cannot open download URL');
      }
    } catch (e) {
      throw Exception('Download failed: $e');
    }
  }

  static Future<bool> downloadCertificateOfEmployment({DateTime? startDate, DateTime? endDate}) async {
    Map<String, dynamic>? params;
    if (startDate != null && endDate != null) {
      params = {
        'start_date': "${startDate.year}-${startDate.month.toString().padLeft(2, '0')}-${startDate.day.toString().padLeft(2, '0')}",
        'end_date': "${endDate.year}-${endDate.month.toString().padLeft(2, '0')}-${endDate.day.toString().padLeft(2, '0')}",
      };
    }
    final success = await downloadDocument('certificate_employment', 'Certificate of Employment.pdf', queryParams: params);
    if (success) {
      await _markDocumentAsSubmitted('employment_cert', 'folder1');
    }
    return success;
  }

  static Future<bool> downloadSchoolCertification() async {
    final success = await downloadDocument('school_certification', 'School Certification.docx');
    if (success) {
      await _markDocumentAsSubmitted('school_cert', 'folder1');
    }
    return success;
  }

  static Future<bool> downloadLetterOfVerification() async {
    final success = await downloadDocument('letter_of_verification', 'Letter of Verification.pdf');
    if (success) {
      await _markDocumentAsSubmitted('letter_of_verification', 'folder2');
    }
    return success;
  }

  /// Download School Certification with required user inputs (GWA and Principal)
  static Future<bool> downloadSchoolCertificationWithInputs(String gwa, String principal) async {
    try {
      final user = AuthService.currentUser;
      if (user == null || user.email.isEmpty) {
        throw Exception('No logged-in user. Please log in first.');
      }

      // Build endpoint with query params
      String endpoint = _getDocumentEndpoint('school_certification');
      final emailParam = Uri.encodeComponent(user.email);
      final gwaParam = Uri.encodeComponent(gwa);
      final principalParam = Uri.encodeComponent(principal);
      if (!endpoint.contains('?')) {
        endpoint = '$endpoint?email=$emailParam&gwa=$gwaParam&principal=$principalParam';
      } else {
        // Unlikely, but ensure parameters exist
        if (!endpoint.contains('email=')) {
          endpoint = '$endpoint&email=$emailParam';
        }
        if (!endpoint.contains('gwa=')) {
          endpoint = '$endpoint&gwa=$gwaParam';
        }
        if (!endpoint.contains('principal=')) {
          endpoint = '$endpoint&principal=$principalParam';
        }
      }

      final url = '${ApiService.baseUrl}$endpoint';
      final uri = Uri.parse(url);
      if (await canLaunchUrl(uri)) {
        await launchUrl(
          uri,
          mode: LaunchMode.externalApplication,
        );
        await _markDocumentAsSubmitted('school_cert', 'folder1');
        return true;
      } else {
        throw Exception('Cannot open download URL');
      }
    } catch (e) {
      print('Error downloading School Certification: $e');
      throw Exception('Download failed: $e');
    }
  }

  static Future<bool> downloadRulesAndUndertaking() async {
    final success = await downloadDocument('rules_undertaking', 'Rules and Undertaking.docx');
    if (success) {
      // Rules and Undertaking is a general template, not folder-specific
      await _markDocumentAsSubmitted('rules_undertaking', 'folder1');
    }
    return success;
  }

  static Future<bool> downloadRequirementsChecklist() async {
    final success = await downloadDocument('requirements_checklist', 'SPES Requirements Checklist.docx');
    if (success) {
      // Requirements Checklist is a general template, not folder-specific
      await _markDocumentAsSubmitted('requirements_checklist', 'folder1');
    }
    return success;
  }

  static Future<bool> downloadProvincialEndorsement() async {
    return await downloadDocument('provincial_endorsement', 'SPES Provincial Endorsement Renewal 2025.docx');
  }

  static Future<bool> downloadEndorsementRenewal() async {
    final success = await downloadDocument('endorsement_renewal', 'SPES-PROVL.-ENDORSEMENT-RENEWAL-2025.docx');
    if (success) {
      await _markDocumentAsSubmitted('endorsement_renewal', 'folder4');
    }
    return success;
  }

  /// Get the API endpoint for a document type
  static String _getDocumentEndpoint(String documentType) {
    switch (documentType) {
      case 'application_form':
        // Use DOCX-rendered PDF via Flask proxy (requires email)
        return '/documents/application-form/pdf-docx';
      case 'certificate_employment':
        return '/documents/certificate-employment/pdf-docx';
      case 'school_certification':
        return '/documents/school-certification';
      case 'letter_of_verification':
        return '/documents/letter-of-verification/pdf-docx';
      case 'rules_undertaking':
        return '/documents/rules-undertaking/pdf-docx';
      case 'requirements_checklist':
        return '/documents/requirements-checklist';
      case 'provincial_endorsement':
        return '/documents/provincial-endorsement';
      case 'endorsement_renewal':
        return '/documents/endorsement-renewal';
      default:
        throw Exception('Unknown document type: $documentType');
    }
  }


  /// Mark a document as submitted in the backend
  static Future<void> _markDocumentAsSubmitted(String documentType, String folder) async {
    try {
      final user = AuthService.currentUser;
      if (user == null) {
        print('No user logged in, cannot mark document as submitted');
        return;
      }

      final response = await ApiService.post('/documents/mark-submitted', {
        'email': user.email,
        'document_type': documentType,
        'folder': folder,
      });

      if (response['success'] == true) {
        print('Document $documentType marked as submitted in $folder');
      } else {
        print('Failed to mark document as submitted: ${response['message']}');
      }
    } catch (e) {
      print('Error marking document as submitted: $e');
      // Don't throw error - this is not critical for the download functionality
    }
  }

  static Future<bool> _flaskAvailable() async {
    try {
      final uri = Uri.parse('http://${ApiConfig.serverIp}:5000/health/');
      final response = await http.get(uri).timeout(const Duration(seconds: 5));
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  /// Get file size in human readable format
  static String getFileSizeString(int bytes) {
    if (bytes < 1024) return '$bytes B';
    if (bytes < 1024 * 1024) return '${(bytes / 1024).toStringAsFixed(1)} KB';
    if (bytes < 1024 * 1024 * 1024) return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
    return '${(bytes / (1024 * 1024 * 1024)).toStringAsFixed(1)} GB';
  }
}
