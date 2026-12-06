import 'package:flutter/material.dart';
import 'dart:io';
import 'dart:convert';
import '../../../../services/goscan_service.dart';
import '../../../../services/auth_service.dart';
import '../../../scholar/screens/scholar_dashboard.dart';
import '../../../new_applicant/screens/new_applicant_dashboard.dart';

class FirstSemCogVerificationScreen extends StatefulWidget {
  final Map<String, dynamic> validationResults;
  final String verdict;
  final int retryCount;
  final double confidenceScore;
  final String imagePath;
  final String? originalImagePath;
  final String? processedImageBase64;

  const FirstSemCogVerificationScreen({
    super.key,
    required this.validationResults,
    required this.verdict,
    required this.retryCount,
    this.confidenceScore = 0.0,
    required this.imagePath,
    this.originalImagePath,
    this.processedImageBase64,
  });

  @override
  State<FirstSemCogVerificationScreen> createState() => _FirstSemCogVerificationScreenState();
}

class _FirstSemCogVerificationScreenState extends State<FirstSemCogVerificationScreen> {
  bool _isSubmitting = false;
  static const int _maxAttempts = 5;

  final Map<String, String> _helpTips = {
    'Document Title Correct': 'Ensure the document title is clearly visible and reads "CERTIFICATE OF GRADES" or "REPORT OF GRADES".',
    'Name Matched': 'Ensure the name on the document matches the applicant\'s name.',
    'Semester Matched': 'Ensure the semester and year are correct (1st Semester).',
    'School Year Matched': 'Ensure the school year matches the current SPES batch.',
    'Dry Seal Presence': 'Make sure that the embossed dry seal is completely visible when captured.\nAdjust lights not very bright and not very dim.',
    'Stamp Presence': 'Ensure the official stamp is visible and clear.',
  };

  List<String> _extractForbiddenGrades(Map<String, dynamic> validation) {
    final found = <String>{};
    try {
      final fromField = validation['forbidden_grades_found'];
      if (fromField is List) {
        for (final v in fromField) {
          final s = (v ?? '').toString().trim();
          if (s == 'INC' || s == '4.00' || s == '5.00') {
            found.add(s);
          }
        }
      }
    } catch (_) {}
    return found.toList();
  }

  @override
  void initState() {
    super.initState();

    final forbidden = _extractForbiddenGrades(widget.validationResults);
    if (forbidden.isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        showDialog(
          context: context,
          barrierDismissible: true,
          builder: (context) => AlertDialog(
            backgroundColor: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            insetPadding: const EdgeInsets.symmetric(horizontal: 24),
            titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 0),
            contentPadding: const EdgeInsets.fromLTRB(24, 12, 24, 0),
            actionsPadding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
            title: Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: const BoxDecoration(
                    color: Color(0x1FF59E0B),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.warning_amber_rounded,
                    color: Color(0xFFF59E0B),
                  ),
                ),
                const SizedBox(height: 12),
                const Text(
                  'Warning',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontFamily: 'Poppins',
                    fontSize: 18,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1F2937),
                  ),
                ),
              ],
            ),
            content: Text(
              'Detected grade(s): ${forbidden.join(', ')}. Please review before submitting.',
              style: TextStyle(
                fontFamily: 'Inter',
                fontSize: 14,
                color: Colors.grey[700],
              ),
            ),
            actions: [
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: () => Navigator.of(context).pop(),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFF59E0B),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  child: const Text(
                    'OK',
                    style: TextStyle(
                      fontFamily: 'Poppins',
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ],
          ),
        );
      });
    }
  }

  Future<void> _showTruthConsentDialogAndSubmit({required String title, required String message}) async {
    bool confirmed = false;

    await showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) {
        bool checked = false;
        return StatefulBuilder(
          builder: (context, setLocalState) {
            return AlertDialog(
              backgroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              insetPadding: const EdgeInsets.symmetric(horizontal: 24),
              titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 0),
              contentPadding: const EdgeInsets.fromLTRB(24, 12, 24, 0),
              actionsPadding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
              title: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: const BoxDecoration(
                      color: Color(0x1F2563EB),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.verified_outlined,
                      color: Color(0xFF2563EB),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    title,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontFamily: 'Poppins',
                      fontSize: 18,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF1F2937),
                    ),
                  ),
                ],
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    message,
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      color: Colors.grey[700],
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 12),
                  CheckboxListTile(
                    value: checked,
                    onChanged: (v) => setLocalState(() => checked = v ?? false),
                    controlAffinity: ListTileControlAffinity.leading,
                    contentPadding: EdgeInsets.zero,
                    activeColor: const Color(0xFF2563EB),
                    title: const Text(
                      'I confirm this document is true and unaltered.',
                      style: TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 13,
                        color: Color(0xFF374151),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
              actions: [
                Row(
                  children: [
                    Expanded(
                      child: TextButton(
                        onPressed: () => Navigator.pop(context),
                        style: TextButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 12),
                        ),
                        child: Text(
                          'Cancel',
                          style: TextStyle(
                            fontFamily: 'Inter',
                            fontSize: 14,
                            color: Colors.grey[700],
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: checked
                            ? () {
                                confirmed = true;
                                Navigator.pop(context);
                              }
                            : null,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          elevation: 0,
                        ),
                        child: const Text(
                          'Submit',
                          style: TextStyle(
                            fontFamily: 'Poppins',
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            );
          },
        );
      },
    );

    if (!mounted) return;
    if (confirmed) {
      await _submitDocument();
    }
  }

  Future<void> _submitDocument() async {
    setState(() {
      _isSubmitting = true;
    });

    try {
      // Determine status based on confidence score
      String status;
      if (widget.confidenceScore >= 91) {
        status = 'High Confidence';
      } else if (widget.confidenceScore >= 75) {
        status = 'Medium Confidence';
      } else {
        status = 'Low Confidence';
      }

      String? capturedB64;
      try {
        final path = widget.originalImagePath ?? widget.imagePath;
        if (path.isNotEmpty) {
          final bytes = await File(path).readAsBytes();
          capturedB64 = base64Encode(bytes);
        }
      } catch (_) {}

      await GoScanService.submitDocument(
        documentType: '1st_sem_cog',
        confidenceScore: widget.confidenceScore,
        results: status,
        extractedData: widget.validationResults,
        capturedImageBase64: capturedB64,
        processedImageBase64: widget.processedImageBase64,
      );

      if (!mounted) return;

      // Show success dialog
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => AlertDialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          insetPadding: const EdgeInsets.symmetric(horizontal: 24),
          titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 0),
          contentPadding: const EdgeInsets.fromLTRB(24, 12, 24, 0),
          actionsPadding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
          title: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: const BoxDecoration(
                  color: Color(0x1F2563EB),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.check_circle_outline,
                  color: Color(0xFF2563EB),
                ),
              ),
              const SizedBox(height: 12),
              const Text(
                'Submission Successful',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF1F2937),
                ),
              ),
            ],
          ),
          content: Text(
            'Your document has been submitted successfully.',
            style: TextStyle(
              fontFamily: 'Inter',
              fontSize: 14,
              color: Colors.grey[700],
            ),
          ),
          actions: [
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () {
                  Navigator.of(context).pop(); // Close dialog
                  
                  final userRole = AuthService.currentUser?.role;
                  if (userRole == 'SPES') {
                    Navigator.of(context).pushAndRemoveUntil(
                      MaterialPageRoute(
                        builder: (context) => const ScholarDashboard(initialIndex: 2),
                      ),
                      (route) => false,
                    );
                  } else if (userRole == 'Applicant') {
                    Navigator.of(context).pushAndRemoveUntil(
                      MaterialPageRoute(
                        builder: (context) => const NewApplicantDashboard(initialIndex: 2),
                      ),
                      (route) => false,
                    );
                  } else {
                    Navigator.of(context).popUntil((route) => route.isFirst);
                  }
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF2563EB),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  elevation: 0,
                ),
                child: const Text(
                  'OK',
                  style: TextStyle(
                    fontFamily: 'Poppins',
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ),
          ],
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Submission failed: $e')),
      );
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  void _showMediumConfidenceWarning() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
        ),
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 0),
        contentPadding: const EdgeInsets.fromLTRB(24, 12, 24, 0),
        actionsPadding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            Container(
              width: 48,
              height: 48,
              decoration: const BoxDecoration(
                color: Color(0x1FF59E0B),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.warning_amber_rounded,
                color: Color(0xFFF59E0B),
              ),
            ),
            const SizedBox(height: 12),
            const Text(
              'Confirm Submission',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Poppins',
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: Color(0xFF1F2937),
              ),
            ),
          ],
        ),
        content: Text(
          'Your document has a medium confidence score. Submitting it now will require manual admin review, which may take longer.\n\nAre you sure you want to submit, or would you like to try capturing the document again?',
          style: TextStyle(
            fontFamily: 'Inter',
            fontSize: 14,
            color: Colors.grey[700],
          ),
        ),
        actions: [
          Row(
            children: [
              Expanded(
                child: TextButton(
                  onPressed: () => Navigator.pop(context),
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  child: Text(
                    'Cancel',
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      color: Colors.grey[700],
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: ElevatedButton(
                  onPressed: () async {
                    Navigator.pop(context);
                    await Future.delayed(const Duration(milliseconds: 100));
                    if (!mounted) return;
                    await _showTruthConsentDialogAndSubmit(
                      title: 'Confirm Submission',
                      message:
                          'This document will be submitted and may require manual review by the admin and/or school.\n\nPlease confirm that this document is true and unaltered before submitting.',
                    );
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2563EB),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  child: const Text(
                    'Submit Anyway',
                    style: TextStyle(
                      fontFamily: 'Poppins',
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final int attemptsUsed = widget.retryCount + 1;
    final int attemptsLeft = _maxAttempts - attemptsUsed;
    final bool canRetry = attemptsLeft > 0;
    final bool isFinalAttempt = attemptsLeft <= 0;
    
    // Determine text based on score
    String confidenceLevel;
    if (widget.confidenceScore >= 91) {
      confidenceLevel = 'High Confidence';
    } else if (widget.confidenceScore >= 75) {
      confidenceLevel = 'Medium Confidence';
    } else {
      confidenceLevel = 'Low Confidence';
    }

    const primaryBlue = Color(0xFF2563EB);

    final extractedData = widget.validationResults['extracted_data'] ?? {};
    final extractedSemester = extractedData['semester'];
    final extractedYear = extractedData['school_year'];
    final extractedName = extractedData['student_name'];

    return Scaffold(
      backgroundColor: const Color(0xFFF9FAFB),
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF1F2937),
        elevation: 0,
        title: const Text(
          'Verification Result',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w600,
          ),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: _isSubmitting
            ? const Center(child: CircularProgressIndicator())
            : SingleChildScrollView(
                padding: const EdgeInsets.all(24.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Score Card
                    Container(
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(24),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.05),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          Stack(
                            alignment: Alignment.center,
                            children: [
                              SizedBox(
                                width: 120,
                                height: 120,
                                child: CircularProgressIndicator(
                                  value: widget.confidenceScore / 100,
                                  strokeWidth: 12,
                                  backgroundColor: const Color(0xFFF3F4F6),
                                  color: const Color(0xFF2563EB), // Primary Blue
                                  strokeCap: StrokeCap.round,
                                ),
                              ),
                              Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    '${widget.confidenceScore.toStringAsFixed(1)}%',
                                    style: const TextStyle(
                                      fontFamily: 'Poppins',
                                      fontSize: 28,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF2563EB), // Primary Blue
                                    ),
                                  ),
                                  const Text(
                                    'Confidence',
                                    style: TextStyle(
                                      fontFamily: 'Inter',
                                      fontSize: 12,
                                      color: Color(0xFF6B7280),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                          const SizedBox(height: 24),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                            decoration: BoxDecoration(
                              color: primaryBlue.withOpacity(0.1),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Text(
                              confidenceLevel.toUpperCase(),
                              style: const TextStyle(
                                fontFamily: 'Poppins',
                                fontSize: 16,
                                fontWeight: FontWeight.w600,
                                color: primaryBlue,
                                letterSpacing: 1.2,
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          Text(
                            widget.confidenceScore >= 91
                                ? 'Excellent! This document is verified.'
                                : widget.confidenceScore >= 75
                                    ? 'Good. Pending admin review.'
                                    : isFinalAttempt
                                        ? 'Maximum attempts reached. This scan will be submitted for manual review.'
                                        : 'Verification failed. Please try again.',
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontFamily: 'Inter',
                              fontSize: 14,
                              color: Color(0xFF6B7280),
                            ),
                          ),
                        ],
                      ),
                    ),
                    
                    const SizedBox(height: 24),
                    
                    const Text(
                      'Validation Checklist',
                      style: TextStyle(
                        fontFamily: 'Poppins',
                        fontSize: 18,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1F2937),
                      ),
                    ),
                    const SizedBox(height: 16),
                    
                    _buildCheckItem('Document Title Correct', widget.validationResults['document_title_correct'], 15),
                    _buildCheckItem('Name Matched', widget.validationResults['name_matched'], 20, extractedValue: extractedName),
                    _buildCheckItem('Semester Matched', widget.validationResults['semester_matched'], 10, extractedValue: extractedSemester),
                    _buildCheckItem('School Year Matched', widget.validationResults['school_year_matched'], 10, extractedValue: extractedYear),
                    _buildCheckItem('Dry Seal Presence', widget.validationResults['dry_seal_presence'], 25),
                    _buildCheckItem('Stamp Presence', widget.validationResults['stamp_presence'], 20),

                    const SizedBox(height: 24),
                    
                    // Dynamic Buttons
                    if (widget.confidenceScore >= 91)
                      // High Confidence: Submit Only
                      ElevatedButton(
                        onPressed: () async {
                          await _showTruthConsentDialogAndSubmit(
                            title: 'Confirm Submission',
                            message:
                                'This document will be submitted as verified.\n\nPlease confirm that this document is true and unaltered before submitting.',
                          );
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          elevation: 0,
                        ),
                        child: const Text(
                          'Submit Document',
                          style: TextStyle(
                            fontFamily: 'Poppins',
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      )
                    else if (widget.confidenceScore >= 75)
                      // Medium Confidence: Try Again + Submit (with warning)
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          ElevatedButton(
                            onPressed: _showMediumConfidenceWarning,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF2563EB),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(vertical: 16),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              elevation: 0,
                            ),
                            child: const Text(
                              'Submit Anyway',
                              style: TextStyle(
                                fontFamily: 'Poppins',
                                fontSize: 16,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          if (canRetry)
                            OutlinedButton(
                              onPressed: () {
                                Navigator.pop(context, 'retry');
                              },
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFF2563EB),
                                side: const BorderSide(color: Color(0xFF2563EB)),
                                padding: const EdgeInsets.symmetric(vertical: 16),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: Text(
                                'Try Again ($attemptsLeft attempts left)',
                                style: const TextStyle(
                                  fontFamily: 'Poppins',
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                        ],
                      )
                    else
                      // Low Confidence: Try Again Only
                      if (canRetry)
                        ElevatedButton(
                          onPressed: () {
                            Navigator.pop(context, 'retry');
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2563EB),
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            elevation: 0,
                          ),
                          child: Text(
                            'Try Again ($attemptsLeft attempts left)',
                            style: const TextStyle(
                              fontFamily: 'Poppins',
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: Colors.white,
                            ),
                          ),
                        )
                      else
                        ElevatedButton(
                          onPressed: () async {
                            await _showTruthConsentDialogAndSubmit(
                              title: 'Final Submission',
                              message:
                                  'You have reached the maximum attempts.\n\nThis scan will be submitted for manual review. Please confirm that this document is true and unaltered before submitting.',
                            );
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2563EB),
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            elevation: 0,
                          ),
                          child: const Text(
                            'Submit for Review',
                            style: TextStyle(
                              fontFamily: 'Poppins',
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                  ],
                ),
              ),
      ),
    );
  }

  Widget _buildCheckItem(String label, bool? isPassed, int weight, {String? extractedValue}) {
    final passed = isPassed ?? false;
    
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: passed ? const Color(0xFFECFDF5) : const Color(0xFFFEF2F2),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.02),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: passed ? const Color(0xFFECFDF5) : const Color(0xFFFEF2F2),
              shape: BoxShape.circle,
            ),
            child: Icon(
              passed ? Icons.check : Icons.close,
              color: passed ? const Color(0xFF10B981) : const Color(0xFFEF4444),
              size: 20,
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 15,
                    fontWeight: FontWeight.w500,
                    color: Color(0xFF374151),
                  ),
                ),
                if (!passed && extractedValue != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                      'Detected: $extractedValue',
                      style: const TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFFDC2626),
                      ),
                    ),
                  ),
                if (!passed && _helpTips.containsKey(label))
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                      _helpTips[label]!,
                      style: const TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 12,
                        color: Color(0xFFEF4444),
                        fontStyle: FontStyle.italic,
                      ),
                    ),
                  ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: const Color(0xFFF3F4F6),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              '$weight%',
              style: const TextStyle(
                fontFamily: 'Inter',
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: Color(0xFF6B7280),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
