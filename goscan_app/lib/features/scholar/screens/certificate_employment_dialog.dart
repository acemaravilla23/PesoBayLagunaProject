
import 'package:flutter/material.dart';
import '../../../services/spes_service.dart';
import '../../../services/document_service.dart';

class CertificateOfEmploymentDialog extends StatefulWidget {
  const CertificateOfEmploymentDialog({super.key});

  @override
  State<CertificateOfEmploymentDialog> createState() => _CertificateOfEmploymentDialogState();
}

class _CertificateOfEmploymentDialogState extends State<CertificateOfEmploymentDialog> {
  bool _isLoading = true;
  bool _isDownloading = false;
  DateTime? _startDate;
  DateTime? _endDate;
  DateTime? _minDate;
  DateTime? _maxDate;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetchBatchDates();
  }

  Future<void> _fetchBatchDates() async {
    try {
      final data = await SpesService.getBatchDates();
      if (mounted) {
        setState(() {
          if (data['start_date'] != null) {
            _minDate = DateTime.parse(data['start_date']);
          }
          if (data['end_date'] != null) {
            _maxDate = DateTime.parse(data['end_date']);
          }
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString().replaceAll('Exception: ', '');
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _selectDate(bool isStart) async {
    if (_minDate == null || _maxDate == null) return;

    final initialDate = isStart 
        ? (_startDate ?? _minDate!) 
        : (_endDate ?? _maxDate!);
    
    // Ensure initialDate is within range (it might not be if _minDate changed, theoretically)
    final validInitialDate = initialDate.isBefore(_minDate!) ? _minDate! : (initialDate.isAfter(_maxDate!) ? _maxDate! : initialDate);

    final picked = await showDatePicker(
      context: context,
      initialDate: validInitialDate,
      firstDate: _minDate!,
      lastDate: _maxDate!,
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: Color(0xFF2563EB),
              onPrimary: Colors.white,
              onSurface: Color(0xFF1F2937),
            ),
          ),
          child: child!,
        );
      },
    );

    if (picked != null && mounted) {
      setState(() {
        if (isStart) {
          _startDate = picked;
          // Reset end date if it's before start date
          if (_endDate != null && _endDate!.isBefore(_startDate!)) {
            _endDate = null;
          }
        } else {
          _endDate = picked;
          // Reset start date if it's after end date
           if (_startDate != null && _startDate!.isAfter(_endDate!)) {
            _startDate = null;
          }
        }
      });
    }
  }

  Future<void> _download() async {
    if (_startDate == null || _endDate == null) return;
    
    setState(() => _isDownloading = true);
    
    try {
      final success = await DocumentService.downloadCertificateOfEmployment(
        startDate: _startDate, 
        endDate: _endDate
      );
      
      if (success && mounted) {
        Navigator.of(context).pop();
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Row(
              children: [
                Icon(Icons.check_circle, color: Colors.white, size: 16),
                SizedBox(width: 8),
                Text('Certificate of Employment Downloaded Successfully'),
              ],
            ),
            backgroundColor: Colors.green,
            duration: Duration(seconds: 3),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Download failed: ${e.toString().replaceAll('Exception: ', '')}'),
            backgroundColor: Colors.red,
            duration: const Duration(seconds: 4),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isDownloading = false);
    }
  }

  String _formatDate(DateTime? date) {
    if (date == null) return 'Select Date';
    return "${date.month}/${date.day}/${date.year}";
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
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
            decoration: BoxDecoration(
              color: const Color(0xFF2563EB).withOpacity(0.12),
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.work_outline,
              color: Color(0xFF2563EB),
            ),
          ),
          const SizedBox(height: 12),
          const Text(
            'Employment Period',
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
      content: SizedBox(
        width: double.maxFinite,
        child: _isLoading 
          ? const SizedBox(
              height: 100,
              child: Center(child: CircularProgressIndicator(color: Color(0xFF2563EB))),
            )
          : _error != null
            ? SizedBox(
                height: 100,
                child: Center(
                  child: Text(
                    _error!,
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.red),
                  ),
                ),
              )
            : Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Please select your start and end date based on the SPES batch schedule.',
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      color: Colors.grey[600],
                    ),
                  ),
                  const SizedBox(height: 20),
                  // Start Date
                  const Text(
                    'Start Date',
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      fontWeight: FontWeight.w500,
                      color: Color(0xFF1F2937),
                    ),
                  ),
                  const SizedBox(height: 8),
                  InkWell(
                    onTap: () => _selectDate(true),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                      decoration: BoxDecoration(
                        border: Border.all(color: Colors.grey[300]!),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        children: [
                          Icon(Icons.calendar_today, size: 16, color: Colors.grey[500]),
                          const SizedBox(width: 8),
                          Text(
                            _formatDate(_startDate),
                            style: TextStyle(
                              fontFamily: 'Inter',
                              fontSize: 14,
                              color: _startDate == null ? Colors.grey[400] : const Color(0xFF1F2937),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  // End Date
                  const Text(
                    'End Date',
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 14,
                      fontWeight: FontWeight.w500,
                      color: Color(0xFF1F2937),
                    ),
                  ),
                  const SizedBox(height: 8),
                  InkWell(
                    onTap: () => _selectDate(false),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                      decoration: BoxDecoration(
                        border: Border.all(color: Colors.grey[300]!),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        children: [
                          Icon(Icons.calendar_today, size: 16, color: Colors.grey[500]),
                          const SizedBox(width: 8),
                          Text(
                            _formatDate(_endDate),
                            style: TextStyle(
                              fontFamily: 'Inter',
                              fontSize: 14,
                              color: _endDate == null ? Colors.grey[400] : const Color(0xFF1F2937),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  if (_minDate != null && _maxDate != null)
                     Padding(
                       padding: const EdgeInsets.only(top: 12),
                       child: Text(
                         'Valid Period: ${_formatDate(_minDate)} - ${_formatDate(_maxDate)}',
                         style: TextStyle(
                           fontFamily: 'Inter',
                           fontSize: 12,
                           color: Colors.grey[500],
                           fontStyle: FontStyle.italic,
                         ),
                       ),
                     ),
                ],
              ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(
            'Cancel',
            style: TextStyle(
              fontFamily: 'Inter',
              fontSize: 14,
              color: Colors.grey[700],
            ),
          ),
        ),
        ElevatedButton(
          onPressed: (_isLoading || _error != null || _startDate == null || _endDate == null || _isDownloading) 
              ? null 
              : _download,
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFF2563EB),
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            elevation: 0,
          ),
          child: _isDownloading
            ? const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Colors.white,
                ),
              )
            : const Text(
                'Download',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                ),
              ),
        ),
      ],
    );
  }
}
