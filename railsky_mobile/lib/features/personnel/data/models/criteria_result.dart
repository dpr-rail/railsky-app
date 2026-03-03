import 'dart:convert';
import 'dart:typed_data';
import 'evaluation_criterion.dart';

/// Represents the result/answer for an evaluation criterion
/// Different value fields are used based on the criterion type
class CriteriaResult {
  final String criteriaName;
  final String criteriaCode;
  final CriterionType criteriaType;

  // Value fields (only one will be populated based on type)
  final double? score; // for 'score' type
  final double? maxScore; // for 'score' type
  final String? textValue; // for likert, select, radio_group, text types
  final DateTime? timestampValue; // for 'timestamp' type
  final bool? booleanValue; // for 'checkbox' type
  final String? noteValue; // for 'select_with_note' type
  final Map<String, dynamic>? additionalData; // for checkbox_group, select_with_note

  CriteriaResult({
    required this.criteriaName,
    required this.criteriaCode,
    required this.criteriaType,
    this.score,
    this.maxScore,
    this.textValue,
    this.timestampValue,
    this.booleanValue,
    this.noteValue,
    this.additionalData,
  });

  /// Creates a CriteriaResult for score type
  factory CriteriaResult.score({
    required String name,
    required String code,
    required double score,
    required double maxScore,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: CriterionType.score,
      score: score,
      maxScore: maxScore,
    );
  }

  /// Creates a CriteriaResult for likert/select/radio_group/text types
  factory CriteriaResult.text({
    required String name,
    required String code,
    required CriterionType type,
    required String value,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: type,
      textValue: value,
    );
  }

  /// Creates a CriteriaResult for timestamp type
  factory CriteriaResult.timestamp({
    required String name,
    required String code,
    required DateTime timestamp,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: CriterionType.timestamp,
      timestampValue: timestamp,
    );
  }

  /// Creates a CriteriaResult for checkbox type
  factory CriteriaResult.checkbox({
    required String name,
    required String code,
    required bool value,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: CriterionType.checkbox,
      booleanValue: value,
    );
  }

  /// Creates a CriteriaResult for checkbox_group type
  factory CriteriaResult.checkboxGroup({
    required String name,
    required String code,
    required List<String> selectedOptions,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: CriterionType.checkboxGroup,
      additionalData: {'selected_options': selectedOptions},
    );
  }

  /// Creates a CriteriaResult for select_with_note type
  factory CriteriaResult.selectWithNote({
    required String name,
    required String code,
    required List<String> selectedOptions,
    String? note,
  }) {
    return CriteriaResult(
      criteriaName: name,
      criteriaCode: code,
      criteriaType: CriterionType.selectWithNote,
      additionalData: {'selected_options': selectedOptions},
      noteValue: note,
    );
  }

  Map<String, dynamic> toJson() {
    final json = <String, dynamic>{
      'criteria_name': criteriaName,
      'criteria_code': criteriaCode,
      'criteria_type': criteriaType.value,
    };

    if (score != null) json['score'] = score;
    if (maxScore != null) json['max_score'] = maxScore;
    if (textValue != null) json['text_value'] = textValue;
    if (timestampValue != null) {
      json['timestamp_value'] = timestampValue!.toIso8601String();
    }
    if (booleanValue != null) json['boolean_value'] = booleanValue;
    if (noteValue != null) json['note_value'] = noteValue;

    // Handle additionalData - convert Uint8List to Base64 for JSON serialization
    if (additionalData != null) {
      final convertedData = <String, dynamic>{};
      for (final entry in additionalData!.entries) {
        if (entry.value is Uint8List) {
          // Convert signature bytes to Base64 string
          convertedData[entry.key.replaceAll('_raw', '_base64')] =
              base64Encode(entry.value as Uint8List);
        } else {
          convertedData[entry.key] = entry.value;
        }
      }
      json['additional_data'] = convertedData;
    }

    return json;
  }

  /// Creates a CriteriaResult from JSON
  factory CriteriaResult.fromJson(Map<String, dynamic> json) {
    // Handle additionalData - convert Base64 strings back to Uint8List
    Map<String, dynamic>? additionalData;
    if (json['additional_data'] != null) {
      final data = Map<String, dynamic>.from(json['additional_data'] as Map);
      final convertedData = <String, dynamic>{};

      for (final entry in data.entries) {
        if (entry.key.endsWith('_base64') && entry.value is String) {
          // Convert Base64 string back to Uint8List
          final key = entry.key.replaceAll('_base64', '_raw');
          convertedData[key] = base64Decode(entry.value as String);
        } else {
          convertedData[entry.key] = entry.value;
        }
      }
      additionalData = convertedData;
    }

    return CriteriaResult(
      criteriaName: json['criteria_name'] as String,
      criteriaCode: json['criteria_code'] as String,
      criteriaType: CriterionType.fromString(json['criteria_type'] as String),
      score: json['score'] != null
          ? (json['score'] is String
              ? double.tryParse(json['score'])
              : (json['score'] as num).toDouble())
          : null,
      maxScore: json['max_score'] != null
          ? (json['max_score'] is String
              ? double.tryParse(json['max_score'])
              : (json['max_score'] as num).toDouble())
          : null,
      textValue: json['text_value'] as String?,
      timestampValue: json['timestamp_value'] != null
          ? DateTime.parse(json['timestamp_value'] as String)
          : null,
      booleanValue: json['boolean_value'] as bool?,
      noteValue: json['note_value'] as String?,
      additionalData: additionalData,
    );
  }

  @override
  String toString() {
    return 'CriteriaResult(code: $criteriaCode, type: ${criteriaType.value})';
  }
}
