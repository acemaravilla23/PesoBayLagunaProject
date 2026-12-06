import 'dart:async';

import 'package:flutter/material.dart';

class ProcessingProgressController {
  final ValueNotifier<double> percent = ValueNotifier<double>(0);
  bool _completed = false;

  bool get completed => _completed;

  void complete() {
    if (_completed) return;
    _completed = true;
    percent.value = 100;
  }
}

class ProcessingProgressDialog extends StatefulWidget {
  final ProcessingProgressController controller;
  final String title;
  final IconData? icon;

  const ProcessingProgressDialog({
    super.key,
    required this.controller,
    required this.title,
    this.icon,
  });

  @override
  State<ProcessingProgressDialog> createState() => _ProcessingProgressDialogState();
}

class _ProcessingProgressDialogState extends State<ProcessingProgressDialog> {
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(milliseconds: 120), _onTick);
  }

  void _onTick(Timer timer) {
    if (!mounted || widget.controller.completed) {
      timer.cancel();
      return;
    }
    final current = widget.controller.percent.value;
    if (current < 100) {
      final next = current + 1.5;
      widget.controller.percent.value = next.clamp(0, 99);
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: () async => false,
      child: Dialog(
        backgroundColor: Colors.white,
        insetPadding: const EdgeInsets.symmetric(horizontal: 40),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
        ),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (widget.icon != null) ...[
                Icon(
                  widget.icon,
                  size: 48,
                  color: const Color(0xFF2563EB),
                ),
                const SizedBox(height: 16),
              ],
              Text(
                widget.title,
                style: const TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: Colors.black,
                ),
              ),
              const SizedBox(height: 24),
              _buildCircleProgress(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCircleProgress() {
    return ValueListenableBuilder<double>(
      valueListenable: widget.controller.percent,
      builder: (context, value, _) {
        final clamped = value.clamp(0, 100);
        final percentText = '${clamped.toStringAsFixed(0)}%';
        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(
              width: 80,
              height: 80,
              child: Stack(
                alignment: Alignment.center,
                children: [
                  CircularProgressIndicator(
                    value: clamped / 100.0,
                    strokeWidth: 6,
                    backgroundColor: const Color(0xFFE5E7EB),
                    valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFF2563EB)),
                  ),
                  Text(
                    percentText,
                    style: const TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Colors.black,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'This may take a few seconds',
              style: TextStyle(
                fontFamily: 'Inter',
                fontSize: 13,
                color: Colors.black54,
              ),
            ),
          ],
        );
      },
    );
  }
}
