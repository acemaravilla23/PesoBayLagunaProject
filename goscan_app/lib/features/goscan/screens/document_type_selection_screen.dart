import 'package:flutter/material.dart';
import 'package:goscan_app/models/document_type.dart';
import 'package:goscan_app/features/goscan/screens/camera_capture_screen.dart';
import 'package:goscan_app/services/auth_service.dart';
import 'package:goscan_app/services/api_service.dart';

class DocumentTypeSelectionScreen extends StatefulWidget {
  const DocumentTypeSelectionScreen({super.key});

  @override
  State<DocumentTypeSelectionScreen> createState() =>
      _DocumentTypeSelectionScreenState();
}

class _DocumentTypeSelectionScreenState
    extends State<DocumentTypeSelectionScreen> {
  Map<String, dynamic> _documentStatuses = {};
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchDocumentStatuses();
  }

  Future<void> _fetchDocumentStatuses() async {
    try {
      final user =
          AuthService.currentUser ?? await AuthService.getCurrentUser();
      if (user == null) {
        if (mounted) {
          setState(() {
            _isLoading = false;
          });
        }
        return;
      }

      final response = await ApiService.post(
        '/goscan/user-documents-status',
        {'email': user.email},
        requiresAuth: true,
      );

      if (response['success'] == true && response['data'] != null) {
        if (mounted) {
          setState(() {
            _documentStatuses = response['data'];
            _isLoading = false;
          });
        }
      } else {
        if (mounted) {
          setState(() {
            _isLoading = false;
          });
        }
      }
    } catch (e) {
      debugPrint('Error fetching document statuses: $e');
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey[50],
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF1F2937),
        elevation: 0,
        title: const Text(
          'Select Document Type',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w600,
          ),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 16),
                    Expanded(
                      child: ListView.builder(
                        itemCount: DocumentType.availableTypes.length,
                        itemBuilder: (context, index) {
                          final documentType =
                              DocumentType.availableTypes[index];
                          return _buildDocumentTypeCard(context, documentType);
                        },
                      ),
                    ),
                  ],
                ),
              ),
      ),
    );
  }

  Widget _buildDocumentTypeCard(
      BuildContext context, DocumentType documentType) {
    final docStatus = _documentStatuses[documentType.id];
    
    // Default state (Pending / No Record)
    String statusText = 'Scan this document';
    Color statusColor = Colors.grey[600]!;
    Color badgeColor = Colors.transparent;
    Color iconColor = const Color(0xFF2563EB); // Blue
    Color iconBgColor = const Color(0xFF2563EB).withOpacity(0.1);
    IconData statusIcon = Icons.description_outlined;
    bool canScan = true;
    bool showBadge = false;

    if (docStatus != null) {
      final resultStatus = docStatus['results'] as String? ?? 'Pending';

      if (resultStatus == 'High Confidence') {
        statusText = 'High Confidence';
        statusColor = Colors.white;
        badgeColor = Colors.green;
        iconColor = Colors.green;
        iconBgColor = Colors.green.withOpacity(0.1);
        statusIcon = Icons.check_circle_outline;
        canScan = false;
        showBadge = true;
      } else if (resultStatus == 'Medium Confidence') {
        statusText = 'Medium Confidence';
        statusColor = Colors.white;
        badgeColor = Colors.orange;
        iconColor = Colors.orange;
        iconBgColor = Colors.orange.withOpacity(0.1);
        statusIcon = Icons.pending_actions;
        canScan = true;
        showBadge = true;
      } else if (resultStatus == 'Low Confidence') {
        statusText = 'Low Confidence';
        statusColor = Colors.white;
        badgeColor = Colors.red;
        iconColor = Colors.red;
        iconBgColor = Colors.red.withOpacity(0.1);
        statusIcon = Icons.cancel_outlined;
        canScan = true;
        showBadge = true;
      } else {
        statusText = 'Pending';
        statusColor = Colors.white;
        badgeColor = Colors.grey;
        iconColor = Colors.grey;
        iconBgColor = Colors.grey.withOpacity(0.1);
        statusIcon = Icons.hourglass_empty;
        canScan = true;
        showBadge = true;
      }
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: canScan
              ? () async {
                  try {
                    final user = AuthService.currentUser ??
                        await AuthService.getCurrentUser();
                    if (user == null) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                            content: Text(
                                'Unable to determine current user. Please log in again.')),
                      );
                      return;
                    }

                    final response = await ApiService.post(
                      '/goscan/init-document',
                      {
                        'email': user.email,
                        'document_type': documentType.id,
                        'availment_id': null,
                      },
                      requiresAuth: true,
                    );

                    if (response['success'] != true) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                            content: Text(response['message'] ??
                                'Failed to initialize scanning.')),
                      );
                      return;
                    }

                    final data = response['data'] as Map<String, dynamic>?;
                    final spesDocumentId = data?['spes_document_id'] as int?;

                    if (mounted) {
                      await Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (context) => CameraCaptureScreen(
                            selectedDocumentType: documentType,
                            spesDocumentId: spesDocumentId,
                          ),
                        ),
                      );
                      // Refresh status after returning from camera
                      _fetchDocumentStatuses();
                    }
                  } catch (e) {
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text('Error starting scan: $e')),
                      );
                    }
                  }
                }
              : () {
                  // Optional: Show message explaining why scanning is disabled
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Document is already $statusText')),
                  );
                },
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Row(
              children: [
                // Document icon
                Container(
                  width: 60,
                  height: 60,
                  decoration: BoxDecoration(
                    color: iconBgColor,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    statusIcon,
                    color: iconColor,
                    size: 28,
                  ),
                ),
                const SizedBox(width: 16),
                // Document info
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        documentType.name,
                        style: const TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF1F2937),
                        ),
                      ),
                      const SizedBox(height: 4),
                      showBadge
                          ? Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 8, vertical: 4),
                              decoration: BoxDecoration(
                                color: badgeColor,
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                statusText,
                                style: TextStyle(
                                  fontFamily: 'Inter',
                                  fontSize: 12,
                                  fontWeight: FontWeight.w500,
                                  color: statusColor,
                                ),
                              ),
                            )
                          : Text(
                              statusText, // "Scan this document"
                              style: TextStyle(
                                fontFamily: 'Inter',
                                fontSize: 14,
                                color: statusColor,
                              ),
                            ),
                      const SizedBox(height: 8),
                    ],
                  ),
                ),
                // Arrow icon (hide if cannot scan?)
                if (canScan)
                  Icon(
                    Icons.arrow_forward_ios,
                    color: Colors.grey[400],
                    size: 16,
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
