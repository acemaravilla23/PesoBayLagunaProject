import 'dart:io';
import 'dart:typed_data';
import 'dart:math' as math;
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:image/image.dart' as img;
import 'package:goscan_app/services/goscan_service.dart';
import 'package:goscan_app/services/auth_service.dart';
import 'package:goscan_app/models/goscan_result.dart';
import 'package:goscan_app/models/document_type.dart';
import 'package:goscan_app/features/goscan/screens/scan_result_screen.dart';

class DocumentProcessingScreen extends StatefulWidget {
  final XFile imageFile;
  final DocumentType? documentType;
  final bool previewOnly;
  
  const DocumentProcessingScreen({
    super.key,
    required this.imageFile,
    this.documentType,
    this.previewOnly = false,
  });

  @override
  State<DocumentProcessingScreen> createState() => _DocumentProcessingScreenState();
}

class _DocumentProcessingScreenState extends State<DocumentProcessingScreen> {
  bool _isProcessing = false;
  String _currentStep = 'Preparing image...';
  GoScanResult? _result;
  String? _error;
  int _currentStepIndex = 0;
  
  late final List<String> _processingSteps;
  Uint8List? _imageBytes;
  bool _isLandscape = false;
  bool _pendingVerification = false;
  int _pendingTick = 0;

  @override
  void initState() {
    super.initState();
    _processingSteps = _buildSteps();
    if (!widget.previewOnly) {
      _processDocument();
    }
    _loadPreviewBytes();
    _detectOrientation();
  }

  Future<void> _loadPreviewBytes() async {
    try {
      Uint8List bytes = await widget.imageFile.readAsBytes();
      if (bytes.isEmpty) {
        bytes = await File(widget.imageFile.path).readAsBytes();
      }
      // Show image as-is; no re-encode
      if (mounted) {
        setState(() {
          _imageBytes = bytes;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Failed to load preview image';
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
        title: Text(
          widget.previewOnly ? 'Preview Image' : 'Processing Document',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w600,
          ),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              // Document preview
              Container(
                width: double.infinity,
                height: 320,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(12),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withOpacity(0.1),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: Transform.rotate(
                    angle: _isLandscape ? math.pi / 2 : 0,
                    child: _imageBytes != null
                        ? Image.memory(
                            _imageBytes!,
                            fit: BoxFit.contain,
                            gaplessPlayback: true,
                            errorBuilder: (context, error, stackTrace) {
                              return Center(
                                child: Text(
                                  'Preview failed',
                                  style: TextStyle(
                                    color: Colors.black.withOpacity(0.6),
                                    fontFamily: 'Inter',
                                  ),
                                ),
                              );
                            },
                          )
                        : Image.file(
                            File(widget.imageFile.path),
                            fit: BoxFit.contain,
                            errorBuilder: (context, error, stackTrace) {
                              return Center(
                                child: Text(
                                  'Preview failed',
                                  style: TextStyle(
                                    color: Colors.black.withOpacity(0.6),
                                    fontFamily: 'Inter',
                                  ),
                                ),
                              );
                            },
                          ),
                  ),
                ),
              ),
              
              const SizedBox(height: 32),
              if (widget.previewOnly) ...[
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    OutlinedButton(
                      onPressed: () => Navigator.of(context).pop(),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 20),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Retake'),
                    ),
                    const SizedBox(width: 12),
                    ElevatedButton(
                      onPressed: () => Navigator.of(context).pop(widget.imageFile),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF2563EB),
                        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 20),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Done'),
                    ),
                  ],
                ),
              ],
              
              // Processing status
              if (!widget.previewOnly && _isProcessing) ...[
                const CircularProgressIndicator(
                  valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF2563EB)),
                ),
                const SizedBox(height: 24),
                Text(
                  _currentStep,
                  style: const TextStyle(
                    fontFamily: 'Poppins',
                    fontSize: 16,
                    fontWeight: FontWeight.w500,
                    color: Color(0xFF1F2937),
                  ),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 8),
                Text(
                  'Step ${_currentStepIndex + 1} of ${_processingSteps.length}',
                  style: TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 14,
                    color: Colors.grey[600],
                  ),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 24),
                // Processing steps list
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.grey[200]!),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Processing Steps',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF1F2937),
                        ),
                      ),
                      const SizedBox(height: 12),
                      ..._processingSteps.asMap().entries.map((entry) {
                        int index = entry.key;
                        String step = entry.value;
                        bool isCompleted = index < _currentStepIndex;
                        bool isCurrent = index == _currentStepIndex;
                        
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: Row(
                            children: [
                              Container(
                                width: 20,
                                height: 20,
                                decoration: BoxDecoration(
                                  color: isCompleted 
                                    ? Colors.green 
                                    : isCurrent 
                                      ? const Color(0xFF2563EB)
                                      : Colors.grey[300],
                                  shape: BoxShape.circle,
                                ),
                                child: isCompleted
                                  ? const Icon(Icons.check, color: Colors.white, size: 12)
                                  : isCurrent
                                    ? const SizedBox(
                                        width: 8,
                                        height: 8,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                        ),
                                      )
                                    : null,
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Text(
                                  step,
                                  style: TextStyle(
                                    fontFamily: 'Inter',
                                    fontSize: 14,
                                    color: isCompleted 
                                      ? Colors.green[700]
                                      : isCurrent 
                                        ? const Color(0xFF2563EB)
                                        : Colors.grey[600],
                                    fontWeight: isCurrent ? FontWeight.w500 : FontWeight.normal,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        );
                      }).toList(),
                    ],
                  ),
                ),
              ],
              
              // Error state
              if (!widget.previewOnly && _error != null) ...[
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.red[50],
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.red[200]!),
                  ),
                  child: Column(
                    children: [
                      Icon(
                        Icons.error_outline,
                        color: Colors.red[600],
                        size: 48,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Processing Failed',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.red[800],
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        _error!,
                        style: TextStyle(
                          fontFamily: 'Inter',
                          fontSize: 14,
                          color: Colors.red[700],
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () => Navigator.of(context).pop(),
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text('Try Again'),
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: _retryProcessing,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text('Retry'),
                      ),
                    ),
                  ],
                ),
              ],
              
              // Success state
              if (!widget.previewOnly && _result != null && !_isProcessing) ...[
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.green[50],
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.green[200]!),
                  ),
                  child: Column(
                    children: [
                      Icon(
                        Icons.check_circle_outline,
                        color: Colors.green[600],
                        size: 48,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Processing Complete',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.green[800],
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Document processed successfully',
                        style: TextStyle(
                          fontFamily: 'Inter',
                          fontSize: 14,
                          color: Colors.green[700],
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 24),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: _viewResults,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: const Text(
                      'View Results',
                      style: TextStyle(
                        fontFamily: 'Poppins',
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _processDocument() async {
    setState(() {
      _isProcessing = true;
      _error = null;
      _currentStepIndex = 0;
      _currentStep = _processingSteps[0];
      _pendingVerification = false;
      _pendingTick = 0;
    });

    try {
      // Test connection first
      setState(() {
        _currentStep = 'Testing connection to verification service...';
      });
      
      final isConnected = await GoScanService.testConnection();
      if (!isConnected && mounted) {
        setState(() {
          _currentStep = 'Connection check failed, continuing with verification...';
        });
      }

      setState(() {
        _pendingVerification = true;
        _currentStepIndex = _processingSteps.length > 1 ? 1 : 0;
        _currentStep = _processingSteps[_currentStepIndex];
      });

      Map<String, dynamic> result;
      final verifyFuture = () async {
      if (widget.documentType?.id == 'brgy_indigency') {
        final user = AuthService.currentUser ?? await AuthService.getCurrentUser();
        final expectedName = user != null ? '${user.firstName} ${user.lastName}'.toUpperCase() : null;
        return await GoScanService.verifyBarangayIndigency(
          imageFile: widget.imageFile,
          municipality: user?.municipality ?? 'Bay',
          barangay: user?.barangay,
          expectedApplicantName: expectedName,
        );
      } else {
        return await GoScanService.verifyDocument(
          imageFile: widget.imageFile,
          documentType: widget.documentType?.id,
        );
      }
      }();

      while (_pendingVerification && mounted) {
        await Future.any([
          verifyFuture,
          Future.delayed(const Duration(milliseconds: 250)),
        ]);

        if (!mounted || !_pendingVerification) {
          break;
        }

        if (_pendingTick % 3 == 0) {
          final nextIndex = (_currentStepIndex + 1).clamp(0, (_processingSteps.length - 2).clamp(0, _processingSteps.length - 1));
          setState(() {
            _currentStepIndex = nextIndex;
            _currentStep = _processingSteps[_currentStepIndex];
          });
        }
        _pendingTick++;
      }

      result = await verifyFuture;
      if (mounted) {
        setState(() {
          _pendingVerification = false;
        });
      }
      
      if (result['success'] == true) {
        setState(() {
          _currentStep = 'Processing complete!';
          _currentStepIndex = _processingSteps.isNotEmpty ? _processingSteps.length - 1 : 0;
          _result = GoScanResult.fromJson(result);
        });
      } else {
        throw Exception(result['message'] ?? 'Document verification failed');
      }
      
    } catch (e) {
      setState(() {
        _error = e.toString();
      });
    } finally {
      setState(() {
        _pendingVerification = false;
        _isProcessing = false;
      });
    }
  }

  void _retryProcessing() {
    _processDocument();
  }

  void _viewResults() {
    if (_result != null) {
      Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => ScanResultScreen(
            result: _result!,
            imageFile: widget.imageFile,
            documentType: widget.documentType,
          ),
        ),
      );
    }
  }
  
  List<String> _buildSteps() {
    if (widget.documentType?.id == 'brgy_indigency') {
      return [
        'Testing connection to verification service...',
        'Uploading and enhancing image...',
        'Extracting text via OCR...',
        'Detecting seal or stamp...',
        'Validating fields and scoring...',
        'Generating verification report...',
      ];
    }
    return [
      'Testing connection to verification service...',
      'Uploading and enhancing image...',
      'Detecting document template...',
      'Extracting key fields...',
      'Validating and scoring...',
      'Generating verification report...',
    ];
  }
  Future<void> _detectOrientation() async {
    try {
      final bytes = await File(widget.imageFile.path).readAsBytes();
      final decoded = img.decodeImage(bytes);
      final isLandscape = decoded != null && decoded.width > decoded.height;
      if (mounted) {
        setState(() {
          _isLandscape = isLandscape;
        });
      }
    } catch (_) {
      // ignore orientation errors; default portrait
    }
  }
}
