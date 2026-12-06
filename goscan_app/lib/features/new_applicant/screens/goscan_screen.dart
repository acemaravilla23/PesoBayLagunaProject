import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:goscan_app/features/goscan/screens/document_type_selection_screen.dart';
import 'package:image_picker/image_picker.dart';
import 'package:goscan_app/services/auth_service.dart';
import 'package:goscan_app/services/api_service.dart';
import 'package:goscan_app/services/goscan_service.dart';

class GoScanScreen extends StatefulWidget {
  const GoScanScreen({super.key});

  @override
  State<GoScanScreen> createState() => _GoScanScreenState();
}

class _GoScanScreenState extends State<GoScanScreen> {
  Map<String, dynamic> _documentStatuses = {};
  bool _isLoading = true;
  bool _isUploading = false;

  @override
  void initState() {
    super.initState();
    _fetchDocumentStatuses();
  }

  Future<void> _fetchDocumentStatuses() async {
    try {
      final user = AuthService.currentUser ?? await AuthService.getCurrentUser();
      if (user == null) return;

      final response = await ApiService.post(
        '/goscan/user-documents-status',
        {'email': user.email},
        requiresAuth: true,
      );

      if (response['success'] == true) {
        setState(() {
          _documentStatuses = Map<String, dynamic>.from((response['data'] ?? {}) as Map);
          _isLoading = false;
        });
      }
    } catch (e) {
      debugPrint('Error fetching document statuses: $e');
      setState(() {
        _isLoading = false;
      });
    }
  }

  String _formatDocType(String type) {
    switch (type) {
      case '1st_sem_regform':
        return '1st Sem Registration Form';
      case '2nd_sem_regform':
        return '2nd Sem Registration Form';
      case '1st_sem_cog':
        return '1st Sem Copy of Grades';
      case 'letter_of_verification':
        return 'Letter of Verification';
      case 'brgy_indigency':
        return 'Barangay Indigency';
      default:
        return type;
    }
  }

  Future<void> _uploadLetterOfVerification() async {
    if (_isUploading) return;
    if (!mounted) return;

    final user = AuthService.currentUser ?? await AuthService.getCurrentUser();
    if (user == null) return;

    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (ctx) {
        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ListTile(
                leading: const Icon(Icons.photo_camera),
                title: const Text('Camera'),
                onTap: () => Navigator.of(ctx).pop(ImageSource.camera),
              ),
              ListTile(
                leading: const Icon(Icons.photo_library),
                title: const Text('Gallery'),
                onTap: () => Navigator.of(ctx).pop(ImageSource.gallery),
              ),
            ],
          ),
        );
      },
    );

    if (!mounted) return;
    if (source == null) return;

    final picker = ImagePicker();
    final image = await picker.pickImage(source: source, imageQuality: 85);
    if (!mounted) return;
    if (image == null) return;

    setState(() {
      _isUploading = true;
    });

    try {
      final bytes = await image.readAsBytes();
      final b64 = base64Encode(bytes);

      final resp = await GoScanService.submitDocument(
        documentType: 'letter_of_verification',
        confidenceScore: 0,
        results: 'Pending',
        extractedData: {},
        capturedImageBase64: b64,
      );

      if (resp['success'] == true && mounted) {
        await _fetchDocumentStatuses();
        if (!mounted) return;
        final messenger = ScaffoldMessenger.of(context);
        messenger.showSnackBar(
          const SnackBar(
            content: Text('Letter of Verification uploaded successfully'),
            backgroundColor: Colors.green,
            duration: Duration(seconds: 3),
          ),
        );
      } else {
        throw Exception(resp['message'] ?? 'Upload failed');
      }
    } catch (e) {
      if (mounted) {
        final messenger = ScaffoldMessenger.of(context);
        messenger.showSnackBar(
          SnackBar(
            content: Text(e.toString().replaceAll('Exception: ', '')),
            backgroundColor: Colors.red,
            duration: const Duration(seconds: 4),
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isUploading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final orderedTypes = <String>[
      'letter_of_verification',
      '1st_sem_regform',
      '2nd_sem_regform',
      '1st_sem_cog',
      'brgy_indigency',
    ];

    return Scaffold(
      backgroundColor: Colors.grey[50],
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'GoScan',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 24,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1F2937),
                ),
              ),
              const SizedBox(height: 24),
              const Text(
                'Document Status',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF1F2937),
                ),
              ),
              const SizedBox(height: 12),
              Expanded(
                child: _isLoading
                    ? const Center(
                        child: Padding(
                          padding: EdgeInsets.all(20.0),
                          child: CircularProgressIndicator(),
                        ),
                      )
                    : SingleChildScrollView(
                        child: _documentStatuses.isEmpty
                            ? Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(20),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: Colors.grey[200]!),
                                ),
                                child: Center(
                                  child: Text(
                                    'No documents scanned yet.',
                                    style: TextStyle(
                                      fontFamily: 'Inter',
                                      fontSize: 14,
                                      color: Colors.grey[500],
                                    ),
                                  ),
                                ),
                              )
                            : Container(
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: Colors.grey[200]!),
                                ),
                                child: ListView.separated(
                                  shrinkWrap: true,
                                  physics: const NeverScrollableScrollPhysics(),
                                  itemCount: orderedTypes.length,
                                  separatorBuilder: (context, index) => Divider(height: 1, color: Colors.grey[200]),
                                  itemBuilder: (context, index) {
                                    final type = orderedTypes[index];
                                    final raw = _documentStatuses[type];
                                    final status = raw is Map ? Map<String, dynamic>.from(raw as Map) : <String, dynamic>{};
                                    final resultStatus = (status['results'] ?? 'Pending').toString();
                                    final rawUploadStatus = (status['status'] ?? '').toString();

                                    Color statusColor;
                                    switch (resultStatus) {
                                      case 'High Confidence':
                                        statusColor = Colors.green;
                                        break;
                                      case 'Medium Confidence':
                                        statusColor = Colors.orange;
                                        break;
                                      case 'Low Confidence':
                                        statusColor = Colors.red;
                                        break;
                                      default:
                                        statusColor = Colors.grey;
                                    }

                                    return Padding(
                                      padding: const EdgeInsets.all(16),
                                      child: Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              _formatDocType(type),
                                              style: const TextStyle(
                                                fontFamily: 'Inter',
                                                fontSize: 14,
                                                fontWeight: FontWeight.w500,
                                                color: Color(0xFF374151),
                                              ),
                                            ),
                                          ),
                                          if (type == 'letter_of_verification')
                                            (() {
                                              final isUploaded = rawUploadStatus == 'Uploaded' ||
                                                  rawUploadStatus == 'For Verification' ||
                                                  rawUploadStatus == 'Need Manual Review' ||
                                                  rawUploadStatus == 'Processing';
                                              return ElevatedButton(
                                                onPressed: _isUploading ? null : _uploadLetterOfVerification,
                                                style: ElevatedButton.styleFrom(
                                                  backgroundColor: const Color(0xFF2563EB),
                                                  foregroundColor: Colors.white,
                                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                                  textStyle: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w700, fontSize: 12),
                                                ),
                                                child: _isUploading
                                                    ? const SizedBox(
                                                        width: 16,
                                                        height: 16,
                                                        child: CircularProgressIndicator(
                                                          strokeWidth: 2,
                                                          valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                                        ),
                                                      )
                                                    : Text(isUploaded ? 'Re-upload' : 'Upload'),
                                              );
                                            })()
                                          else
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: statusColor.withOpacity(0.1),
                                                borderRadius: BorderRadius.circular(20),
                                              ),
                                              child: Text(
                                                resultStatus,
                                                style: TextStyle(
                                                  fontFamily: 'Inter',
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w600,
                                                  color: statusColor,
                                                ),
                                              ),
                                            ),
                                        ],
                                      ),
                                    );
                                  },
                                ),
                              ),
                      ),
              ),
              SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.only(top: 12, bottom: 4),
                  child: SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () async {
                        try {
                          final user = AuthService.currentUser ?? await AuthService.getCurrentUser();
                          if (user == null) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Unable to determine current user. Please log in again.')),
                            );
                            return;
                          }

                          final response = await ApiService.post(
                            '/goscan/init-document',
                            {
                              'email': user.email,
                              'document_type': '1st_sem_regform',
                              'availment_id': null,
                            },
                            requiresAuth: true,
                          );

                          if (response['success'] != true) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text(response['message'] ?? 'Failed to initialize scanning.')),
                            );
                            return;
                          }

                          Navigator.of(context)
                              .push(
                                MaterialPageRoute(
                                  builder: (context) => const DocumentTypeSelectionScreen(),
                                ),
                              )
                              .then((_) => _fetchDocumentStatuses());
                        } catch (e) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Error starting scan: $e')),
                          );
                        }
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF2563EB),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 48,
                          vertical: 16,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        elevation: 2,
                      ),
                      child: const Text(
                        'Start Scanning',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
