import 'dart:io';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:goscan_app/features/goscan/screens/document_processing_screen.dart';
import 'package:goscan_app/models/document_type.dart';
import 'package:goscan_app/services/goscan_service.dart';
import 'package:goscan_app/features/goscan/screens/birth_cert/preview_screen.dart';
import 'package:goscan_app/features/goscan/screens/1st_sem_regform/preview_screen.dart';
import 'package:goscan_app/features/goscan/screens/2nd_sem_regform/preview_screen.dart';
import 'package:goscan_app/features/goscan/screens/1st_sem_cog/preview_screen.dart';
import 'package:goscan_app/features/goscan/screens/brgy_indigency/preview_screen.dart';
import 'package:goscan_app/features/goscan/screens/processing_progress_dialog.dart';
import 'package:path_provider/path_provider.dart';
import 'package:image/image.dart' as img;

class CameraCaptureScreen extends StatefulWidget {
  final DocumentType? selectedDocumentType;
  final int? spesDocumentId;
  
  const CameraCaptureScreen({
    super.key,
    this.selectedDocumentType,
    this.spesDocumentId,
  });

  @override
  State<CameraCaptureScreen> createState() => _CameraCaptureScreenState();
}

class _CameraCaptureScreenState extends State<CameraCaptureScreen> {
  final ImagePicker _picker = ImagePicker();
  bool _isLoading = false;
  XFile? _lastCapturedImage;
  String? _previewImagePath;
  Uint8List? _prefetchedPreviewBytes;
  List<Map<String, dynamic>>? _prefetchedBoxes;
  int _retryCount = 0;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        title: const Text(
          'Capture Document',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w600,
          ),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: Column(
          children: [
            // Document type info
            if (widget.selectedDocumentType != null)
              Container(
                width: double.infinity,
                margin: const EdgeInsets.all(16),
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.white.withOpacity(0.2)),
                ),
                child: Row(
                  children: [
                    Text(
                      widget.selectedDocumentType!.icon,
                      style: const TextStyle(fontSize: 24),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            widget.selectedDocumentType!.name,
                            style: const TextStyle(
                              fontFamily: 'Poppins',
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: Colors.white,
                            ),
                          ),
                          Text(
                            widget.selectedDocumentType!.description,
                            style: TextStyle(
                              fontFamily: 'Inter',
                              fontSize: 14,
                              color: Colors.white.withOpacity(0.8),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            
            // Camera instructions
            Expanded(
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    if (_lastCapturedImage == null) ...[
                      Container(
                        width: 200,
                        height: 200,
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(
                            color: Colors.white.withOpacity(0.3),
                            width: 2,
                          ),
                        ),
                        child: const Icon(
                          Icons.camera_alt_outlined,
                          size: 80,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 32),
                      const Text(
                        'Position the document within the frame',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.white,
                        ),
                        textAlign: TextAlign.center,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Ensure good lighting and clear text',
                        style: TextStyle(
                          fontFamily: 'Inter',
                          fontSize: 14,
                          color: Colors.white.withOpacity(0.8),
                        ),
                        textAlign: TextAlign.center,
                      ),
                      const SizedBox(height: 16),
                      Container(
                        margin: const EdgeInsets.symmetric(horizontal: 32),
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withOpacity(0.2)),
                        ),
                        child: Column(
                          children: const [
                            Text(
                              'Quality Requirements',
                              style: TextStyle(
                                fontFamily: 'Poppins',
                                fontSize: 16,
                                fontWeight: FontWeight.w600,
                                color: Colors.white,
                              ),
                            ),
                            SizedBox(height: 8),
                            Text(
                              '• Document must be FLAT and STRAIGHT\n• Good lighting, no shadows or glare\n• Fill the entire frame completely\n• Ensure all corners are visible\n• Make sure when capturing the embossed dry seal is visible',
                              style: TextStyle(
                                fontFamily: 'Inter',
                                fontSize: 12,
                                color: Colors.white,
                                height: 1.4,
                              ),
                              textAlign: TextAlign.left,
                            ),
                          ],
                        ),
                      ),
                    ] else ...[
                      // Preview processed image
                      Container(
                        width: double.infinity,
                        margin: const EdgeInsets.symmetric(horizontal: 16),
                        height: 320,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(12),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withOpacity(0.3),
                              blurRadius: 12,
                              offset: const Offset(0, 6),
                            ),
                          ],
                        ),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: _previewImagePath != null
                              ? Image.file(
                                  File(_previewImagePath!),
                                  fit: BoxFit.contain,
                                  gaplessPlayback: true,
                                  key: ValueKey<String>(_previewImagePath!),
                                  errorBuilder: (context, error, stackTrace) {
                                    return Center(
                                      child: Text(
                                        'Preview unavailable',
                                        style: TextStyle(
                                          color: Colors.white.withOpacity(0.8),
                                          fontFamily: 'Inter',
                                        ),
                                      ),
                                    );
                                  },
                                )
                              : const SizedBox.shrink(),
                      ),
                      ),
                      const SizedBox(height: 16),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          OutlinedButton(
                            onPressed: _isLoading ? null : _captureFromCamera,
                            style: OutlinedButton.styleFrom(
                              foregroundColor: Colors.white,
                              side: BorderSide(color: Colors.white.withOpacity(0.6)),
                              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Retake'),
                          ),
                          const SizedBox(width: 12),
                          ElevatedButton(
                            onPressed: _isLoading
                                ? null
                                : () async {
                                    if (_lastCapturedImage == null && _previewImagePath == null) {
                                      return;
                                    }
                                    await _goToPreviewFromCaptured();
                                  },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF2563EB),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Done'),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
            
            // Capture button
            Padding(
              padding: const EdgeInsets.all(24),
              child: SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: _isLoading ? null : _captureFromCamera,
                  icon: const Icon(Icons.camera_alt),
                  label: const Text('Camera'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2563EB),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _captureFromCamera() async {
    await _pickImage(ImageSource.camera);
  }

  Future<void> _goToPreviewFromCaptured() async {
    if (!mounted) return;
    final toPreview = _previewImagePath != null
        ? XFile(_previewImagePath!)
        : _lastCapturedImage;
    if (toPreview == null) {
      return;
    }

    if (widget.selectedDocumentType?.id == 'birth_cert') {
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => BirthCertPreviewScreen(
            imagePath: toPreview.path,
            originalImage: _lastCapturedImage ?? toPreview,
          ),
        ),
      );
    } else if (widget.selectedDocumentType?.id == '1st_sem_regform') {
      final result = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => FirstSemRegFormPreviewScreen(
            imagePath: toPreview.path,
            originalImage: _lastCapturedImage ?? toPreview,
            initialBoxes: _prefetchedBoxes,
            previewBytes: _prefetchedPreviewBytes,
            retryCount: _retryCount,
          ),
        ),
      );
      if (result == 'retry' && mounted) {
        setState(() {
          _retryCount++;
          _lastCapturedImage = null;
          _previewImagePath = null;
        });
      }
    } else if (widget.selectedDocumentType?.id == '2nd_sem_regform') {
      final result = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => SecondSemRegFormPreviewScreen(
            imagePath: toPreview.path,
            originalImage: _lastCapturedImage ?? toPreview,
            initialBoxes: _prefetchedBoxes,
            previewBytes: _prefetchedPreviewBytes,
            retryCount: _retryCount,
          ),
        ),
      );
      if (result == 'retry' && mounted) {
        setState(() {
          _retryCount++;
          _lastCapturedImage = null;
          _previewImagePath = null;
        });
      }
    } else if (widget.selectedDocumentType?.id == '1st_sem_cog') {
      final result = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => FirstSemCogPreviewScreen(
            imagePath: toPreview.path,
            originalImage: _lastCapturedImage ?? toPreview,
            initialBoxes: _prefetchedBoxes,
            previewBytes: _prefetchedPreviewBytes,
            retryCount: _retryCount,
          ),
        ),
      );
      if (result == 'retry' && mounted) {
        setState(() {
          _retryCount++;
          _lastCapturedImage = null;
          _previewImagePath = null;
        });
      }
    } else if (widget.selectedDocumentType?.id == 'brgy_indigency') {
      final result = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => BrgyIndigencyPreviewScreen(
            imagePath: toPreview.path,
            originalImage: _lastCapturedImage ?? toPreview,
            initialBoxes: _prefetchedBoxes,
            previewBytes: _prefetchedPreviewBytes,
            retryCount: _retryCount,
          ),
        ),
      );
      if (result == 'retry' && mounted) {
        setState(() {
          _retryCount++;
          _lastCapturedImage = null;
          _previewImagePath = null;
        });
      }
    }
  }

  Future<void> _pickImage(ImageSource source) async {
    setState(() {
      _isLoading = true;
    });

    try {
      final XFile? image = await _picker.pickImage(
        source: source,
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1080,
      );

      if (image != null && mounted) {
        final controller = ProcessingProgressController();
        showDialog(
          context: context,
          barrierDismissible: false,
          builder: (context) => ProcessingProgressDialog(
            controller: controller,
            title: 'Detecting',
            icon: Icons.document_scanner_outlined,
          ),
        );

        try {
          XFile toPreview = image;
          if (widget.selectedDocumentType?.id == 'birth_cert') {
            try {
              final res = await GoScanService.processBirthCertificate(imageFile: image);
              final b64 = (res['processed_image_base64'] as String?) ?? '';
              if (b64.isNotEmpty) {
                final bytes = base64Decode(b64);
                final dir = await getTemporaryDirectory();
                final outPath = '${dir.path}/scan_${DateTime.now().millisecondsSinceEpoch}.png';
                final file = File(outPath);
                await file.writeAsBytes(bytes, flush: true);
                toPreview = XFile(file.path);
                _previewImagePath = file.path;
                _lastCapturedImage = image;
              }
            } catch (e) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Processing error: $e'),
                  backgroundColor: Colors.red,
                ),
              );
            }
          } else if (widget.selectedDocumentType?.id == '1st_sem_regform') {
            try {
              final results = await Future.wait([
                GoScanService.processFirstSemRegForm(imageFile: image),
                GoScanService.getFirstSemRegFormOcrData(imageFile: image),
              ]);
              final res = results[0] as Map<String, dynamic>;
              final ocr = results[1] as Map<String, dynamic>;
              final b64 = (res['processed_image_base64'] as String?) ?? '';
              if (b64.isNotEmpty) {
                final bytes = base64Decode(b64);
                final dir = await getTemporaryDirectory();
                final outPath = '${dir.path}/regform1_${DateTime.now().millisecondsSinceEpoch}.png';
                final file = File(outPath);
                await file.writeAsBytes(bytes, flush: true);
                toPreview = XFile(file.path);
                _previewImagePath = file.path;
                _lastCapturedImage = image;
              }
              Map<String, dynamic>? ocrData;
              Uint8List? previewBytes;
              List<Map<String, dynamic>> initialBoxes = [];
              try {
                final ob64 = (ocr['preview_image_base64'] as String?) ?? '';
                if (ob64.isNotEmpty) {
                  previewBytes = base64Decode(ob64);
                  final dir = await getTemporaryDirectory();
                  final outPath = '${dir.path}/regform1_prev_${DateTime.now().millisecondsSinceEpoch}.png';
                  final f = File(outPath);
                  await f.writeAsBytes(previewBytes, flush: true);
                  toPreview = XFile(f.path);
                  _previewImagePath = f.path;
                }
                ocrData = ocr;
                final boxes = ((ocrData['ocr']?['boxes']) as List?) ?? [];
                final stamps = ((ocrData['ocr']?['stamp_boxes']) as List?) ?? [];
                final seals = ((ocrData['ocr']?['seal_boxes']) as List?) ?? [];
                final merged = <Map<String, dynamic>>[];
                for (final b in boxes) {
                  try {
                    final m = Map<String, dynamic>.from(b);
                    m['color'] = 0xFF10B981;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final s in stamps) {
                  try {
                    final m = Map<String, dynamic>.from(s);
                    m['color'] = 0xFFF59E0B;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final se in seals) {
                  try {
                    final m = Map<String, dynamic>.from(se);
                    m['color'] = 0xFF7C3AED;
                    merged.add(m);
                  } catch (_) {}
                }
                initialBoxes = merged;
              } catch (_) {
                ocrData = null;
                previewBytes = null;
                initialBoxes = [];
              }
              _prefetchedPreviewBytes = previewBytes;
              _prefetchedBoxes = initialBoxes;
            } catch (e) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Processing error: $e'),
                  backgroundColor: Colors.red,
                ),
              );
            }
          } else if (widget.selectedDocumentType?.id == '2nd_sem_regform') {
            try {
              final results = await Future.wait([
                GoScanService.processSecondSemRegForm(imageFile: image),
                GoScanService.getSecondSemRegFormOcrData(imageFile: image),
              ]);
              final res = results[0] as Map<String, dynamic>;
              final ocr = results[1] as Map<String, dynamic>;
              final b64 = (res['processed_image_base64'] as String?) ?? '';
              if (b64.isNotEmpty) {
                final bytes = base64Decode(b64);
                final dir = await getTemporaryDirectory();
                final outPath = '${dir.path}/regform2_${DateTime.now().millisecondsSinceEpoch}.png';
                final file = File(outPath);
                await file.writeAsBytes(bytes, flush: true);
                toPreview = XFile(file.path);
                _previewImagePath = file.path;
                _lastCapturedImage = image;
              }
              Map<String, dynamic>? ocrData;
              Uint8List? previewBytes;
              List<Map<String, dynamic>> initialBoxes = [];
              try {
                final ob64 = (ocr['preview_image_base64'] as String?) ?? '';
                if (ob64.isNotEmpty) {
                  previewBytes = base64Decode(ob64);
                  final dir = await getTemporaryDirectory();
                  final outPath = '${dir.path}/regform2_prev_${DateTime.now().millisecondsSinceEpoch}.png';
                  final f = File(outPath);
                  await f.writeAsBytes(previewBytes, flush: true);
                  toPreview = XFile(f.path);
                  _previewImagePath = f.path;
                }
                ocrData = ocr;
                final boxes = ((ocrData['ocr']?['boxes']) as List?) ?? [];
                final stamps = ((ocrData['ocr']?['stamp_boxes']) as List?) ?? [];
                final seals = ((ocrData['ocr']?['seal_boxes']) as List?) ?? [];
                final merged = <Map<String, dynamic>>[];
                for (final b in boxes) {
                  try {
                    final m = Map<String, dynamic>.from(b);
                    m['color'] = 0xFF10B981;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final s in stamps) {
                  try {
                    final m = Map<String, dynamic>.from(s);
                    m['color'] = 0xFFF59E0B;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final se in seals) {
                  try {
                    final m = Map<String, dynamic>.from(se);
                    m['color'] = 0xFF7C3AED;
                    merged.add(m);
                  } catch (_) {}
                }
                initialBoxes = merged;
              } catch (_) {
                ocrData = null;
                previewBytes = null;
                initialBoxes = [];
              }
              _prefetchedPreviewBytes = previewBytes;
              _prefetchedBoxes = initialBoxes;
            } catch (e) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Processing error: $e'),
                  backgroundColor: Colors.red,
                ),
              );
            }
          } else if (widget.selectedDocumentType?.id == '1st_sem_cog') {
            try {
              final results = await Future.wait([
                GoScanService.processFirstSemCog(imageFile: image),
                GoScanService.getFirstSemCogOcrData(imageFile: image),
              ]);
              final res = results[0] as Map<String, dynamic>;
              final ocr = results[1] as Map<String, dynamic>;
              final b64 = (res['processed_image_base64'] as String?) ?? '';
              if (b64.isNotEmpty) {
                final bytes = base64Decode(b64);
                final dir = await getTemporaryDirectory();
                final outPath = '${dir.path}/cog1_${DateTime.now().millisecondsSinceEpoch}.png';
                final file = File(outPath);
                await file.writeAsBytes(bytes, flush: true);
                toPreview = XFile(file.path);
                _previewImagePath = file.path;
                _lastCapturedImage = image;
              }
              Map<String, dynamic>? ocrData;
              Uint8List? previewBytes;
              List<Map<String, dynamic>> initialBoxes = [];
              try {
                final ob64 = (ocr['overlay_image_base64'] as String?) ?? (ocr['preview_image_base64'] as String?) ?? '';
                if (ob64.isNotEmpty) {
                  previewBytes = base64Decode(ob64);
                  final dir = await getTemporaryDirectory();
                  final outPath = '${dir.path}/cog1_prev_${DateTime.now().millisecondsSinceEpoch}.png';
                  final f = File(outPath);
                  await f.writeAsBytes(previewBytes, flush: true);
                  toPreview = XFile(f.path);
                  _previewImagePath = f.path;
                }
                ocrData = ocr;
                final boxes = ((ocrData['ocr']?['boxes']) as List?) ?? [];
                final stamps = ((ocrData['ocr']?['stamp_boxes']) as List?) ?? [];
                final seals = ((ocrData['ocr']?['seal_boxes']) as List?) ?? [];
                final merged = <Map<String, dynamic>>[];
                for (final b in boxes) {
                  try {
                    final m = Map<String, dynamic>.from(b);
                    m['color'] = 0xFF10B981;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final s in stamps) {
                  try {
                    final m = Map<String, dynamic>.from(s);
                    m['color'] = 0xFFF59E0B;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final se in seals) {
                  try {
                    final m = Map<String, dynamic>.from(se);
                    m['color'] = 0xFF7C3AED;
                    merged.add(m);
                  } catch (_) {}
                }
                initialBoxes = merged;
              } catch (_) {
                ocrData = null;
                previewBytes = null;
                initialBoxes = [];
              }
              _prefetchedPreviewBytes = previewBytes;
              _prefetchedBoxes = initialBoxes;
            } catch (e) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Processing error: $e'),
                  backgroundColor: Colors.red,
                ),
              );
            }
          } else if (widget.selectedDocumentType?.id == 'brgy_indigency') {
            try {
              final results = await Future.wait([
                GoScanService.processBrgyIndigency(imageFile: image),
                GoScanService.getBrgyIndigencyOcrData(imageFile: image),
              ]);
              final res = results[0] as Map<String, dynamic>;
              final ocr = results[1] as Map<String, dynamic>;
              final b64 = (res['processed_image_base64'] as String?) ?? '';
              if (b64.isNotEmpty) {
                final bytes = base64Decode(b64);
                final dir = await getTemporaryDirectory();
                final outPath = '${dir.path}/brgy_indigency_${DateTime.now().millisecondsSinceEpoch}.png';
                final file = File(outPath);
                await file.writeAsBytes(bytes, flush: true);
                toPreview = XFile(file.path);
                _previewImagePath = file.path;
                _lastCapturedImage = image;
              }
              Map<String, dynamic>? ocrData;
              Uint8List? previewBytes;
              List<Map<String, dynamic>> initialBoxes = [];
              try {
                final ob64 = (ocr['preview_image_base64'] as String?) ?? '';
                if (ob64.isNotEmpty) {
                  previewBytes = base64Decode(ob64);
                  final dir = await getTemporaryDirectory();
                  final outPath = '${dir.path}/brgy_indigency_prev_${DateTime.now().millisecondsSinceEpoch}.png';
                  final f = File(outPath);
                  await f.writeAsBytes(previewBytes, flush: true);
                  toPreview = XFile(f.path);
                  _previewImagePath = f.path;
                }
                ocrData = ocr;
                final boxes = ((ocrData['ocr']?['boxes']) as List?) ?? [];
                final stamps = ((ocrData['ocr']?['stamp_boxes']) as List?) ?? [];
                final seals = ((ocrData['ocr']?['seal_boxes']) as List?) ?? [];
                final merged = <Map<String, dynamic>>[];
                for (final b in boxes) {
                  try {
                    final m = Map<String, dynamic>.from(b);
                    m['color'] = 0xFF10B981;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final s in stamps) {
                  try {
                    final m = Map<String, dynamic>.from(s);
                    m['color'] = 0xFFF59E0B;
                    merged.add(m);
                  } catch (_) {}
                }
                for (final se in seals) {
                  try {
                    final m = Map<String, dynamic>.from(se);
                    m['color'] = 0xFF7C3AED;
                    merged.add(m);
                  } catch (_) {}
                }
                initialBoxes = merged;
              } catch (_) {
                ocrData = null;
                previewBytes = null;
                initialBoxes = [];
              }
              _prefetchedPreviewBytes = previewBytes;
              _prefetchedBoxes = initialBoxes;
            } catch (e) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Processing error: $e'),
                  backgroundColor: Colors.red,
                ),
              );
            }
          }
          final ok = await _validateDocumentQuality(toPreview);
          if (!ok) {
            _showQualityWarningDialog();
          }
          if (widget.selectedDocumentType?.id == 'birth_cert') {
            final path = _previewImagePath ?? toPreview.path;
            Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => BirthCertPreviewScreen(
                  imagePath: path,
                  originalImage: _lastCapturedImage ?? toPreview,
                ),
              ),
            );
          } else if (widget.selectedDocumentType?.id == '1st_sem_regform') {
            final path = _previewImagePath ?? toPreview.path;
            final result = await Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => FirstSemRegFormPreviewScreen(
                  imagePath: path,
                  originalImage: _lastCapturedImage ?? toPreview,
                  initialBoxes: _prefetchedBoxes,
                  previewBytes: _prefetchedPreviewBytes,
                  retryCount: _retryCount,
                ),
              ),
            );
            
            if (result == 'retry') {
              setState(() {
                _retryCount++;
                _lastCapturedImage = null; // Reset captured image to show camera preview again
                _previewImagePath = null;
              });
            }
          } else if (widget.selectedDocumentType?.id == '2nd_sem_regform') {
            final path = _previewImagePath ?? toPreview.path;
            final result = await Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => SecondSemRegFormPreviewScreen(
                  imagePath: path,
                  originalImage: _lastCapturedImage ?? toPreview,
                  initialBoxes: _prefetchedBoxes,
                  previewBytes: _prefetchedPreviewBytes,
                  retryCount: _retryCount,
                ),
              ),
            );
            
            if (result == 'retry') {
              setState(() {
                _retryCount++;
                _lastCapturedImage = null; // Reset captured image to show camera preview again
                _previewImagePath = null;
              });
            }
          } else if (widget.selectedDocumentType?.id == '1st_sem_cog') {
            final path = _previewImagePath ?? toPreview.path;
            final result = await Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => FirstSemCogPreviewScreen(
                  imagePath: path,
                  originalImage: _lastCapturedImage ?? toPreview,
                  initialBoxes: _prefetchedBoxes,
                  previewBytes: _prefetchedPreviewBytes,
                  retryCount: _retryCount,
                ),
              ),
            );
            
            if (result == 'retry') {
              setState(() {
                _retryCount++;
                _lastCapturedImage = null; // Reset captured image to show camera preview again
                _previewImagePath = null;
              });
            }
          } else if (widget.selectedDocumentType?.id == 'brgy_indigency') {
            final path = _previewImagePath ?? toPreview.path;
            final result = await Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => BrgyIndigencyPreviewScreen(
                  imagePath: path,
                  originalImage: _lastCapturedImage ?? toPreview,
                  initialBoxes: _prefetchedBoxes,
                  previewBytes: _prefetchedPreviewBytes,
                  retryCount: _retryCount,
                ),
              ),
            );

            if (result == 'retry') {
              setState(() {
                _retryCount++;
                _lastCapturedImage = null;
                _previewImagePath = null;
              });
            }
          } else {
            Navigator.of(context).push(
              MaterialPageRoute(
                builder: (context) => DocumentProcessingScreen(
                  imageFile: toPreview,
                  documentType: widget.selectedDocumentType,
                  previewOnly: true,
                ),
              ),
            );
          }
        } finally {
          controller.complete();
          await Future.delayed(const Duration(milliseconds: 300));
          if (mounted && Navigator.of(context, rootNavigator: true).canPop()) {
            Navigator.of(context, rootNavigator: true).pop();
          }
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Error capturing image: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  Future<bool> _validateDocumentQuality(XFile image) async {
    return true;
  }

  void _showQualityWarningDialog() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text(
          'Document Quality Warning',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w600,
          ),
        ),
        content: const Text(
          'The captured image may not meet the quality requirements for SPES Application Form verification.\n\nPlease ensure:\n• Document is flat and straight\n• Good lighting with no shadows\n• Document fills the entire frame\n• All corners are visible',
          style: TextStyle(
            fontFamily: 'Inter',
            height: 1.4,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Retake Photo'),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(context).pop();
              // Proceed anyway - let the backend validation handle it
              _previewImagePath = _lastCapturedImage?.path;
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF2563EB),
              foregroundColor: Colors.white,
            ),
            child: const Text('Proceed Anyway'),
          ),
        ],
      ),
    );
  }

  Future<XFile> _postProcessImage(XFile image) async {
    final bytes = await image.readAsBytes();
    final decoded = img.decodeImage(bytes);
    if (decoded == null) return image;

    final oriented = img.bakeOrientation(decoded);
    final adjusted = img.adjustColor(oriented,
        contrast: 1.2,
        saturation: 1.1,
        brightness: 0.02,
        gamma: 1.0);

    final jpg = img.encodeJpg(adjusted, quality: 90);
    final dir = await getTemporaryDirectory();
    final outPath = '${dir.path}/scan_${DateTime.now().millisecondsSinceEpoch}.jpg';
    final file = File(outPath);
    await file.writeAsBytes(jpg, flush: true);
    return XFile(file.path);
  }

  Future<XFile> _enhanceSealFriendly(XFile image) async {
    final bytes = await image.readAsBytes();
    final decoded = img.decodeImage(bytes);
    if (decoded == null) return image;

    img.Image oriented = img.bakeOrientation(decoded);
    if (oriented.width > oriented.height) {
      oriented = img.copyRotate(oriented, angle: 90);
    }
    final adjusted = img.adjustColor(
      oriented,
      contrast: 1.35,
      saturation: 0.2,
      brightness: 0.02,
      gamma: 1.0,
    );

    final jpg = img.encodeJpg(adjusted, quality: 90);
    final dir = await getTemporaryDirectory();
    final outPath = '${dir.path}/scan_${DateTime.now().millisecondsSinceEpoch}.jpg';
    final file = File(outPath);
    await file.writeAsBytes(jpg, flush: true);
    return XFile(file.path);
  }
}

class _FrameOverlayPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final rect = Rect.fromLTWH(0, 0, size.width, size.height);
    final frameRect = rect.deflate(8);
    final paint = Paint()
      ..color = const Color(0xFF2563EB)
      ..strokeWidth = 3
      ..style = PaintingStyle.stroke;
    final cornerPaint = Paint()
      ..color = const Color(0xFF2563EB)
      ..strokeWidth = 5
      ..style = PaintingStyle.stroke;

    canvas.drawRRect(
      RRect.fromRectAndRadius(frameRect, const Radius.circular(16)),
      paint,
    );

    const cornerLen = 24.0;
    final tl = frameRect.topLeft;
    final tr = frameRect.topRight;
    final bl = frameRect.bottomLeft;
    final br = frameRect.bottomRight;

    canvas.drawLine(tl, tl + const Offset(cornerLen, 0), cornerPaint);
    canvas.drawLine(tl, tl + const Offset(0, cornerLen), cornerPaint);
    canvas.drawLine(tr, tr + const Offset(-cornerLen, 0), cornerPaint);
    canvas.drawLine(tr, tr + const Offset(0, cornerLen), cornerPaint);
    canvas.drawLine(bl, bl + const Offset(cornerLen, 0), cornerPaint);
    canvas.drawLine(bl, bl + const Offset(0, -cornerLen), cornerPaint);
    canvas.drawLine(br, br + const Offset(-cornerLen, 0), cornerPaint);
    canvas.drawLine(br, br + const Offset(0, -cornerLen), cornerPaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
