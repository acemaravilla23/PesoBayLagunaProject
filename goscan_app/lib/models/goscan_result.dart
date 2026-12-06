class GoScanResult {
  final bool isValid;
  final String documentType;
  final double confidence;
  final double templateMatchScore;
  final List<ExtractedField> extractedFields;
  final List<String> missingFields;
  final List<String> validationErrors;
  final double processingTime;
  final String? verdict;
  final Map<String, dynamic>? checks;
  final Map<String, dynamic>? preprocessing;

  const GoScanResult({
    required this.isValid,
    required this.documentType,
    required this.confidence,
    required this.templateMatchScore,
    required this.extractedFields,
    required this.missingFields,
    required this.validationErrors,
    required this.processingTime,
    this.verdict,
    this.checks,
    this.preprocessing,
  });

  factory GoScanResult.fromJson(Map<String, dynamic> json) {
    final verificationResult = json['verification_result'] as Map<String, dynamic>?;

    if (verificationResult != null) {
      return GoScanResult(
        isValid: verificationResult['is_valid'] as bool? ?? false,
        documentType: verificationResult['document_type'] as String? ?? 'unknown',
        confidence: (verificationResult['confidence'] as num?)?.toDouble() ?? 0.0,
        templateMatchScore: (verificationResult['template_match_score'] as num?)?.toDouble() ?? 0.0,
        extractedFields: (verificationResult['extracted_fields'] as List<dynamic>? ?? [])
            .map((field) => ExtractedField.fromJson(field as Map<String, dynamic>))
            .toList(),
        missingFields: (verificationResult['missing_fields'] as List<dynamic>? ?? [])
            .map((field) => field.toString())
            .toList(),
        validationErrors: (verificationResult['validation_errors'] as List<dynamic>? ?? [])
            .map((error) => error.toString())
            .toList(),
        processingTime: (json['processing_time'] as num?)?.toDouble() ?? 0.0,
        verdict: verificationResult['verdict'] as String?,
        checks: verificationResult['checks'] as Map<String, dynamic>?,
        preprocessing: verificationResult['preprocessing'] as Map<String, dynamic>?,
      );
    }

    final checks = (json['checks'] as Map<String, dynamic>?) ?? (json['validation'] as Map<String, dynamic>?);
    final ocr = json['ocr'] as Map<String, dynamic>?;
    final extracted = <ExtractedField>[];
    final missing = <String>[];

    final extractedFieldsMap = (ocr?['extracted_fields'] as Map<String, dynamic>?) ?? {};
    for (final entry in extractedFieldsMap.entries) {
      final key = entry.key;
      final val = (entry.value ?? '').toString();
      extracted.add(ExtractedField(
        fieldName: key,
        value: val,
        confidence: val.isNotEmpty ? 1.0 : 0.0,
        isRequired: ['applicant_name', 'barangay_name', 'chairman_name'].contains(key),
        isFilled: val.isNotEmpty,
      ));
      if (val.isEmpty) {
        missing.add(key);
      }
    }

    final failedChecks = <String>[];
    if (checks != null) {
      checks.forEach((name, data) {
        final passed = (data is Map && data['passed'] == true);
        if (!passed) {
          failedChecks.add(name.toString());
        }
      });
    }

    return GoScanResult(
      isValid: (json['verdict'] as String?) == 'pass',
      documentType: 'brgy_indigency',
      confidence: (json['overall_confidence'] as num?)?.toDouble() ?? 0.0,
      templateMatchScore: 0.0,
      extractedFields: extracted,
      missingFields: missing,
      validationErrors: failedChecks,
      processingTime: 0.0,
      verdict: json['verdict'] as String?,
      checks: checks,
      preprocessing: json['preprocessing'] as Map<String, dynamic>?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'is_valid': isValid,
      'document_type': documentType,
      'confidence': confidence,
      'template_match_score': templateMatchScore,
      'extracted_fields': extractedFields.map((field) => field.toJson()).toList(),
      'missing_fields': missingFields,
      'validation_errors': validationErrors,
      'processing_time': processingTime,
    };
  }
}

class ExtractedField {
  final String fieldName;
  final String value;
  final double confidence;
  final bool isRequired;
  final bool isFilled;

  const ExtractedField({
    required this.fieldName,
    required this.value,
    required this.confidence,
    required this.isRequired,
    required this.isFilled,
  });

  factory ExtractedField.fromJson(Map<String, dynamic> json) {
    return ExtractedField(
      fieldName: json['field_name'] as String? ?? '',
      value: json['value'] as String? ?? '',
      confidence: (json['confidence'] as num?)?.toDouble() ?? 0.0,
      isRequired: json['is_required'] as bool? ?? false,
      isFilled: json['is_filled'] as bool? ?? false,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'field_name': fieldName,
      'value': value,
      'confidence': confidence,
      'is_required': isRequired,
      'is_filled': isFilled,
    };
  }
}
