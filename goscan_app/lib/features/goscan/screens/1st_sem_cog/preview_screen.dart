import 'dart:io';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:image/image.dart' as img;
import 'package:goscan_app/services/goscan_service.dart';
import 'package:goscan_app/features/goscan/screens/processing_progress_dialog.dart';
import 'verification_screen.dart';

class FirstSemCogPreviewScreen extends StatefulWidget {
  final String imagePath;
  final XFile? originalImage;
  final List<Map<String, dynamic>>? initialBoxes;
  final Uint8List? previewBytes;
  final int retryCount;

  const FirstSemCogPreviewScreen({
    super.key,
    required this.imagePath,
    this.originalImage,
    this.initialBoxes,
    this.previewBytes,
    required this.retryCount,
  });

  @override
  State<FirstSemCogPreviewScreen> createState() => _FirstSemCogPreviewScreenState();
}

class _FirstSemCogPreviewScreenState extends State<FirstSemCogPreviewScreen> {
  int _quarterTurns = 0;
  Uint8List? _displayBytes;
  int _imgW = 0;
  int _imgH = 0;
  List<Map<String, dynamic>> _boxes = [];
  bool _loadingOcr = true;

  @override
  void initState() {
    super.initState();
    _primeFromInitial();
    if (_boxes.isEmpty) {
      _loadingOcr = true;
      _loadOcr();
    }
  }

  void _primeFromInitial() {
    try {
      final bytes = widget.previewBytes;
      final boxes = widget.initialBoxes;
      if (bytes != null) {
        _displayBytes = bytes;
        final decoded = img.decodeImage(bytes);
        if (decoded != null) {
          _imgW = decoded.width;
          _imgH = decoded.height;
        }
      } else {
        final fb = File(widget.imagePath).readAsBytesSync();
        _displayBytes = fb;
        final decoded = img.decodeImage(fb);
        if (decoded != null) {
          _imgW = decoded.width;
          _imgH = decoded.height;
        }
      }
      if (boxes != null) {
        _boxes = boxes;
      }
      _loadingOcr = false;
    } catch (_) {
      _displayBytes = null;
      _boxes = [];
      _loadingOcr = true;
    }
  }

  Future<void> _loadOcr() async {
    try {
      final src = widget.originalImage ?? XFile(widget.imagePath);
      final data = await GoScanService.getFirstSemCogOcrData(imageFile: src);
      final b64 = (data['overlay_image_base64'] as String?) ?? (data['preview_image_base64'] as String?) ?? '';
      Uint8List bytes;
      if (b64.isNotEmpty) {
        bytes = base64Decode(b64);
      } else {
        bytes = await File(widget.imagePath).readAsBytes();
      }
      final decoded = img.decodeImage(bytes);
      if (decoded != null) {
        _imgW = decoded.width;
        _imgH = decoded.height;
      }
      _displayBytes = bytes;
      final boxes = ((data['ocr']?['boxes']) as List?) ?? [];
      final stamps = ((data['stamp_boxes']) as List?) ?? ((data['ocr']?['stamp_boxes']) as List?) ?? [];
      final seals = ((data['seal_boxes']) as List?) ?? ((data['ocr']?['seal_boxes']) as List?) ?? [];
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
          m['label'] = 'Stamp';
          merged.add(m);
        } catch (_) {}
      }
      for (final se in seals) {
        try {
          final m = Map<String, dynamic>.from(se);
          m['color'] = 0xFF7C3AED;
          m['label'] = 'Dry Seal';
          merged.add(m);
        } catch (_) {}
      }
      _boxes = merged;
    } catch (_) {
      try {
        final bytes = await File(widget.imagePath).readAsBytes();
        final decoded = img.decodeImage(bytes);
        if (decoded != null) {
          _imgW = decoded.width;
          _imgH = decoded.height;
        }
        _displayBytes = bytes;
      } catch (_) {}
      _boxes = [];
    } finally {
      if (mounted) {
        setState(() {
          _loadingOcr = false;
        });
      }
    }
  }

  Future<void> _processAndVerify() async {
    final controller = ProcessingProgressController();
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => ProcessingProgressDialog(
        controller: controller,
        title: 'Validating Document...',
        icon: Icons.fact_check_rounded,
      ),
    );

    try {
      final src = widget.originalImage ?? XFile(widget.imagePath);
      final result = await GoScanService.processFirstSemCog(imageFile: src);
      if (!mounted) return;
      controller.complete();
      await Future.delayed(const Duration(milliseconds: 300));
      Navigator.of(context, rootNavigator: true).pop();

      // Navigate to verification screen
      final navResult = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) {
            final validation = result['validation'] ?? {};
            
            // Robust confidence score parsing
            double confidence = 0.0;
            final rawScore = validation['confidence_score'];
            if (rawScore is num) {
              confidence = rawScore.toDouble();
            } else if (rawScore is String) {
              confidence = double.tryParse(rawScore) ?? 0.0;
            }

            final processedB64 = (result['processed_image_base64'] as String?) ?? '';
            return FirstSemCogVerificationScreen(
              validationResults: validation,
              verdict: result['verdict'] ?? 'FAIL',
              retryCount: widget.retryCount,
              confidenceScore: confidence,
              imagePath: widget.imagePath,
              originalImagePath: widget.originalImage?.path ?? widget.imagePath,
              processedImageBase64: processedB64,
            );
          },
        ),
      );

      if (navResult == 'retry' && mounted) {
        Navigator.pop(context, 'retry');
      }
    } catch (e) {
      if (!mounted) return;
      controller.complete();
      await Future.delayed(const Duration(milliseconds: 300));
      Navigator.of(context, rootNavigator: true).pop();
      
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Error: ${e.toString().replaceAll('Exception: ', '')}'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Widget _buildLegendItem(String label, Color color) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 12,
          height: 12,
          decoration: BoxDecoration(
            color: color,
            shape: BoxShape.circle,
          ),
        ),
        const SizedBox(width: 8),
        Text(
          label,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 12,
            fontWeight: FontWeight.w500,
            fontFamily: 'Poppins',
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF1F2937),
        elevation: 0,
        title: const Text(
          'Preview Image',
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
            Expanded(
              child: LayoutBuilder(
                builder: (context, constraints) {
                  final cw = constraints.maxWidth;
                  final ch = constraints.maxHeight;
                  final rot = _quarterTurns % 2 == 1;
                  final iw = rot ? _imgH : _imgW;
                  final ih = rot ? _imgW : _imgH;
                  double s = 1.0;
                  double dw = cw;
                  double dh = ch;
                  if (iw > 0 && ih > 0) {
                    s = (cw / iw < ch / ih) ? cw / iw : ch / ih;
                    dw = iw * s;
                    dh = ih * s;
                  }
                  final dx = (cw - dw) / 2.0;
                  final dy = (ch - dh) / 2.0;
                  return Stack(
                    children: [
                      Container(
                        width: double.infinity,
                        height: double.infinity,
                        color: const Color(0xFFF3F4F6),
                        alignment: Alignment.center,
                        child: RotatedBox(
                          quarterTurns: _quarterTurns,
                          child: _displayBytes != null
                              ? Image.memory(
                                  _displayBytes!,
                                  fit: BoxFit.contain,
                                  gaplessPlayback: true,
                                )
                              : Image.file(
                                  File(widget.imagePath),
                                  fit: BoxFit.contain,
                                  gaplessPlayback: true,
                                ),
                        ),
                      ),
                      Positioned.fill(
                        child: IgnorePointer(
                          child: CustomPaint(
                            painter: _BoxesPainter(
                              boxes: _boxes,
                              imageW: _imgW,
                              imageH: _imgH,
                              quarterTurns: _quarterTurns,
                              dx: dx,
                              dy: dy,
                              scale: s,
                            ),
                          ),
                        ),
                      ),
                      // Legend Overlay
                      Positioned(
                        left: 16,
                        bottom: 16,
                        child: Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.black.withOpacity(0.7),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _buildLegendItem('Text', const Color(0xFF10B981)),
                              const SizedBox(height: 8),
                              _buildLegendItem('Stamp', const Color(0xFFF59E0B)),
                              const SizedBox(height: 8),
                              _buildLegendItem('Dry Seal', const Color(0xFF7C3AED)),
                            ],
                          ),
                        ),
                      ),
                      if (_loadingOcr)
                        const Positioned.fill(
                          child: Center(
                            child: CircularProgressIndicator(
                              valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF2563EB)),
                            ),
                          ),
                        ),
                    ],
                  );
                },
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(20),
              child: Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () {
                        setState(() {
                          _quarterTurns = (_quarterTurns + 1) % 4;
                        });
                      },
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        side: const BorderSide(color: Color(0xFFCBD5E1), width: 1.5),
                        foregroundColor: const Color(0xFF6B7280),
                        backgroundColor: Colors.white,
                      ),
                      child: const Text(
                        'Rotate',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.of(context).pop(),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        side: const BorderSide(color: Color(0xFFCBD5E1), width: 1.5),
                        foregroundColor: const Color(0xFF6B7280),
                        backgroundColor: Colors.white,
                      ),
                      child: const Text(
                        'Retake',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: () => _processAndVerify(),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF2563EB),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text(
                        'Done',
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BoxesPainter extends CustomPainter {
  final List<Map<String, dynamic>> boxes;
  final int imageW;
  final int imageH;
  final int quarterTurns;
  final double dx;
  final double dy;
  final double scale;

  _BoxesPainter({
    required this.boxes,
    required this.imageW,
    required this.imageH,
    required this.quarterTurns,
    required this.dx,
    required this.dy,
    required this.scale,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..strokeWidth = 1
      ..style = PaintingStyle.stroke;
    for (final b in boxes) {
      final box = (b['box'] as Map?) ?? {};
      final x = (box['x'] ?? 0).toDouble();
      final y = (box['y'] ?? 0).toDouble();
      final w = (box['w'] ?? 0).toDouble();
      final h = (box['h'] ?? 0).toDouble();
      final cVal = (b['color'] ?? 0xFF10B981);
      paint.color = Color(cVal is int ? cVal : 0xFF10B981);
      double rx = x, ry = y, rw = w, rh = h;
      if (quarterTurns % 4 == 1) {
        rx = imageH.toDouble() - y - h;
        ry = x;
        rw = h;
        rh = w;
      } else if (quarterTurns % 4 == 2) {
        rx = imageW.toDouble() - x - w;
        ry = imageH.toDouble() - y - h;
      } else if (quarterTurns % 4 == 3) {
        rx = y;
        ry = imageW.toDouble() - x - w;
        rw = h;
        rh = w;
      }
      final left = dx + rx * scale;
      final top = dy + ry * scale;
      final rect = Rect.fromLTWH(left, top, rw * scale, rh * scale);
      canvas.drawRect(rect, paint);
    }
  }

  @override
  bool shouldRepaint(covariant _BoxesPainter oldDelegate) {
    return oldDelegate.boxes != boxes ||
        oldDelegate.imageW != imageW ||
        oldDelegate.imageH != imageH ||
        oldDelegate.quarterTurns != quarterTurns ||
        oldDelegate.dx != dx ||
        oldDelegate.dy != dy ||
        oldDelegate.scale != scale;
  }
}
