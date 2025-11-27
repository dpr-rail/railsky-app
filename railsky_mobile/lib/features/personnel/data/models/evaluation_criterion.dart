/// Represents an evaluation criterion for monitoring events
/// Supports 10 different criterion types with type-specific configurations
class EvaluationCriterion {
  final String name;
  final String code;
  final CriterionType type;
  final bool required;
  final int order;
  final String? description;

  // Type-specific fields
  final double? maxScore; // for 'score' type
  final String? likertScale; // for 'likert' type ('5', '7', 'satisfaction_5', etc.)
  final List<String>? options; // for checkbox_group, select, radio_group, select_with_note

  EvaluationCriterion({
    required this.name,
    required this.code,
    required this.type,
    this.required = true,
    this.order = 0,
    this.description,
    this.maxScore,
    this.likertScale,
    this.options,
  });

  factory EvaluationCriterion.fromJson(Map<String, dynamic> json) {
    return EvaluationCriterion(
      name: json['name'] as String,
      code: json['code'] as String,
      type: CriterionType.fromString(json['type'] as String),
      required: json['required'] as bool? ?? true,
      order: json['order'] as int? ?? 0,
      description: json['description'] as String?,
      maxScore: json['max_score'] != null
          ? (json['max_score'] as num).toDouble()
          : null,
      likertScale: json['likert_scale'] as String?,
      options: (json['options'] as List<dynamic>?)?.cast<String>(),
    );
  }

  Map<String, dynamic> toJson() {
    final json = <String, dynamic>{
      'name': name,
      'code': code,
      'type': type.value,
      'required': required,
      'order': order,
    };

    if (description != null) json['description'] = description!;
    if (maxScore != null) json['max_score'] = maxScore!;
    if (likertScale != null) json['likert_scale'] = likertScale!;
    if (options != null) json['options'] = options!;

    return json;
  }

  @override
  String toString() {
    return 'EvaluationCriterion(name: $name, code: $code, type: ${type.value}, required: $required)';
  }
}

/// Enum representing all 10 supported criterion types
enum CriterionType {
  /// Numeric scoring (0 to max_score)
  score('score'),

  /// Likert scale rating (1-5 or 1-7 with predefined labels)
  likert('likert'),

  /// Date/time picker
  timestamp('timestamp'),

  /// Single checkbox (boolean)
  checkbox('checkbox'),

  /// Multiple checkboxes (list of strings)
  checkboxGroup('checkbox_group'),

  /// Dropdown select (single selection)
  select('select'),

  /// Radio buttons (single selection)
  radioGroup('radio_group'),

  /// Free text area
  text('text'),

  /// Multiple checkboxes + additional note field
  selectWithNote('select_with_note'),

  /// Digital signature pad
  signature('signature');

  final String value;
  const CriterionType(this.value);

  static CriterionType fromString(String value) {
    return CriterionType.values.firstWhere(
      (e) => e.value == value,
      orElse: () => throw ArgumentError('Unknown criterion type: $value'),
    );
  }

  @override
  String toString() => value;
}
