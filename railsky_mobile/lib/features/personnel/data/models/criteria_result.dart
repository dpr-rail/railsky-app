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
    if (additionalData != null) json['additional_data'] = additionalData;

    return json;
  }

  @override
  String toString() {
    return 'CriteriaResult(code: $criteriaCode, type: ${criteriaType.value})';
  }
}
