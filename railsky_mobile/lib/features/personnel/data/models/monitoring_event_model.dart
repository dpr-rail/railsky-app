import 'dart:convert';
import 'package:isar/isar.dart';
import 'evaluation_criterion.dart';
import 'text_template.dart';

part 'monitoring_event_model.g.dart';

/// MonitoringEvent Model for offline storage
///
/// Stores monitoring event templates (Überwachungsveranstaltungen) with
/// evaluation criteria and text templates
@collection
class MonitoringEventModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int eventId; // Server ID

  @Index()
  late int monitoringCycleId;

  int? monitoringEventTypeId;

  late String name;

  String? description;

  bool isMandatory = false;

  /// Evaluation criteria JSON array
  /// Stored as JSON string and deserialized to List<EvaluationCriterion>
  String? evaluationCriteriaJson;

  String? instructions;

  /// Observation templates JSON array
  /// Stored as JSON string and deserialized to List<TextTemplate>
  String? observationTemplatesJson;

  /// Recommendation templates JSON array
  /// Stored as JSON string and deserialized to List<TextTemplate>
  String? recommendationTemplatesJson;

  String? requiredDocumentation; // JSON array

  int? dueAfterDays;

  int? dueBeforeDays;

  int? durationMinutes;

  bool allowsEarlyCompletion = false;

  int? reminderDaysBefore;

  String? schedulingType; // 'relative', 'absolute', 'hybrid'

  // Absolute scheduling fields
  int? absoluteMonth;
  String? absoluteDayType; // 'date', 'weekday', 'relative_weekday'
  int? absoluteDay;
  int? absoluteWeekday;
  int? absoluteWeekOccurrence;

  bool isRecurring = false;
  String? recurrencePattern;
  int? recurrenceInterval;
  int? maxOccurrences;

  DateTime createdAt = DateTime.now();

  DateTime updatedAt = DateTime.now();

  /// Last sync timestamp
  DateTime? lastSyncedAt;

  /// Flag for offline changes
  bool hasLocalChanges = false;
}

/// Extension methods for MonitoringEventModel
extension MonitoringEventModelX on MonitoringEventModel {
  /// Get evaluation criteria from JSON
  List<EvaluationCriterion> get evaluationCriteria {
    if (evaluationCriteriaJson == null || evaluationCriteriaJson!.isEmpty) {
      return [];
    }

    try {
      final List<dynamic> jsonList =
          (evaluationCriteriaJson != null && evaluationCriteriaJson != '')
              ? (jsonDecode(evaluationCriteriaJson!) as List<dynamic>)
              : [];

      return jsonList
          .map((json) => EvaluationCriterion.fromJson(json as Map<String, dynamic>))
          .toList()
        ..sort((a, b) => a.order.compareTo(b.order)); // Sort by order
    } catch (e) {
      return [];
    }
  }

  /// Set evaluation criteria as JSON
  void setEvaluationCriteria(List<EvaluationCriterion> criteria) {
    if (criteria.isEmpty) {
      evaluationCriteriaJson = null;
      return;
    }

    final jsonList = criteria.map((c) => c.toJson()).toList();
    evaluationCriteriaJson = jsonEncode(jsonList);
  }

  /// Get observation templates from JSON
  List<TextTemplate> get observationTemplates {
    if (observationTemplatesJson == null || observationTemplatesJson!.isEmpty) {
      return [];
    }

    try {
      final List<dynamic> jsonList =
          (observationTemplatesJson != null && observationTemplatesJson != '')
              ? (jsonDecode(observationTemplatesJson!) as List<dynamic>)
              : [];

      return jsonList
          .map((json) => TextTemplate.fromJson(json as Map<String, dynamic>))
          .toList();
    } catch (e) {
      return [];
    }
  }

  /// Set observation templates as JSON
  void setObservationTemplates(List<TextTemplate> templates) {
    if (templates.isEmpty) {
      observationTemplatesJson = null;
      return;
    }

    final jsonList = templates.map((t) => t.toJson()).toList();
    observationTemplatesJson = jsonEncode(jsonList);
  }

  /// Get recommendation templates from JSON
  List<TextTemplate> get recommendationTemplates {
    if (recommendationTemplatesJson == null || recommendationTemplatesJson!.isEmpty) {
      return [];
    }

    try {
      final List<dynamic> jsonList =
          (recommendationTemplatesJson != null && recommendationTemplatesJson != '')
              ? (jsonDecode(recommendationTemplatesJson!) as List<dynamic>)
              : [];

      return jsonList
          .map((json) => TextTemplate.fromJson(json as Map<String, dynamic>))
          .toList();
    } catch (e) {
      return [];
    }
  }

  /// Set recommendation templates as JSON
  void setRecommendationTemplates(List<TextTemplate> templates) {
    if (templates.isEmpty) {
      recommendationTemplatesJson = null;
      return;
    }

    final jsonList = templates.map((t) => t.toJson()).toList();
    recommendationTemplatesJson = jsonEncode(jsonList);
  }

  /// Convert to JSON for API
  Map<String, dynamic> toJson() {
    return {
      'id': eventId,
      'monitoring_cycle_id': monitoringCycleId,
      'monitoring_event_type_id': monitoringEventTypeId,
      'name': name,
      'description': description,
      'is_mandatory': isMandatory,
      'evaluation_criteria': evaluationCriteriaJson,
      'instructions': instructions,
      'observation_templates': observationTemplatesJson,
      'recommendation_templates': recommendationTemplatesJson,
      'required_documentation': requiredDocumentation,
      'due_after_days': dueAfterDays,
      'due_before_days': dueBeforeDays,
      'duration_minutes': durationMinutes,
      'allows_early_completion': allowsEarlyCompletion,
      'reminder_days_before': reminderDaysBefore,
      'scheduling_type': schedulingType,
      'absolute_month': absoluteMonth,
      'absolute_day_type': absoluteDayType,
      'absolute_day': absoluteDay,
      'absolute_weekday': absoluteWeekday,
      'absolute_week_occurrence': absoluteWeekOccurrence,
      'is_recurring': isRecurring,
      'recurrence_pattern': recurrencePattern,
      'recurrence_interval': recurrenceInterval,
      'max_occurrences': maxOccurrences,
      'updated_at': updatedAt.toIso8601String(),
    };
  }

  /// Create from JSON response
  static MonitoringEventModel fromJson(Map<String, dynamic> json) {
    final model = MonitoringEventModel()
      ..eventId = json['id'] as int
      ..monitoringCycleId = json['monitoring_cycle_id'] as int
      ..monitoringEventTypeId = json['monitoring_event_type_id'] as int?
      ..name = json['name'] as String
      ..description = json['description'] as String?
      ..isMandatory = json['is_mandatory'] as bool? ?? false
      ..instructions = json['instructions'] as String?
      ..dueAfterDays = json['due_after_days'] as int?
      ..dueBeforeDays = json['due_before_days'] as int?
      ..durationMinutes = json['duration_minutes'] as int?
      ..allowsEarlyCompletion = json['allows_early_completion'] as bool? ?? false
      ..reminderDaysBefore = json['reminder_days_before'] as int?
      ..schedulingType = json['scheduling_type'] as String?
      ..absoluteMonth = json['absolute_month'] as int?
      ..absoluteDayType = json['absolute_day_type'] as String?
      ..absoluteDay = json['absolute_day'] as int?
      ..absoluteWeekday = json['absolute_weekday'] as int?
      ..absoluteWeekOccurrence = json['absolute_week_occurrence'] as int?
      ..isRecurring = json['is_recurring'] as bool? ?? false
      ..recurrencePattern = json['recurrence_pattern'] as String?
      ..recurrenceInterval = json['recurrence_interval'] as int?
      ..maxOccurrences = json['max_occurrences'] as int?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.parse(json['updated_at'] as String)
          : DateTime.now()
      ..lastSyncedAt = DateTime.now()
      ..hasLocalChanges = false;

    // Handle required_documentation (can be array or JSON string)
    if (json['required_documentation'] != null) {
      if (json['required_documentation'] is String) {
        model.requiredDocumentation = json['required_documentation'] as String;
      } else if (json['required_documentation'] is List) {
        // Convert array to JSON string for storage
        model.requiredDocumentation = jsonEncode(json['required_documentation']);
      }
    }

    // Handle evaluation_criteria (can be array or JSON string)
    if (json['evaluation_criteria'] != null) {
      if (json['evaluation_criteria'] is String) {
        model.evaluationCriteriaJson = json['evaluation_criteria'] as String;
      } else if (json['evaluation_criteria'] is List) {
        final criteria = (json['evaluation_criteria'] as List<dynamic>)
            .map((item) => EvaluationCriterion.fromJson(item as Map<String, dynamic>))
            .toList();
        model.setEvaluationCriteria(criteria);
      }
    }

    // Handle observation_templates (can be array or JSON string)
    if (json['observation_templates'] != null) {
      if (json['observation_templates'] is String) {
        model.observationTemplatesJson = json['observation_templates'] as String;
      } else if (json['observation_templates'] is List) {
        final templates = (json['observation_templates'] as List<dynamic>)
            .map((item) => TextTemplate.fromJson(item as Map<String, dynamic>))
            .toList();
        model.setObservationTemplates(templates);
      }
    }

    // Handle recommendation_templates (can be array or JSON string)
    if (json['recommendation_templates'] != null) {
      if (json['recommendation_templates'] is String) {
        model.recommendationTemplatesJson = json['recommendation_templates'] as String;
      } else if (json['recommendation_templates'] is List) {
        final templates = (json['recommendation_templates'] as List<dynamic>)
            .map((item) => TextTemplate.fromJson(item as Map<String, dynamic>))
            .toList();
        model.setRecommendationTemplates(templates);
      }
    }

    return model;
  }

  /// Get time window description for display
  String getTimeWindowDescription() {
    final parts = <String>[];

    switch (schedulingType) {
      case 'absolute':
        parts.add(_getAbsoluteScheduleDescription());
        break;
      case 'hybrid':
        parts.add('Hybrid: ${_getAbsoluteScheduleDescription()}');
        parts.add('oder ${_getRelativeScheduleDescription()}');
        break;
      default: // 'relative'
        parts.add(_getRelativeScheduleDescription());
        break;
    }

    if (durationMinutes != null && durationMinutes! > 0) {
      final hours = durationMinutes! ~/ 60;
      final minutes = durationMinutes! % 60;
      final duration = hours > 0 ? '${hours}h ${minutes}min' : '${minutes}min';
      parts.add('Dauer: $duration');
    }

    if (!allowsEarlyCompletion) {
      parts.add('keine vorzeitige Durchführung');
    }

    return parts.isEmpty ? 'Jederzeit durchführbar' : parts.join(', ');
  }

  String _getRelativeScheduleDescription() {
    final parts = <String>[];

    if (dueAfterDays != null && dueAfterDays! > 0) {
      parts.add('frühestens $dueAfterDays Tage nach Beginn');
    }

    if (dueBeforeDays != null && dueBeforeDays! > 0) {
      parts.add('spätestens $dueBeforeDays Tage vor Ende');
    }

    return parts.isEmpty ? 'Flexibel während Monitoring-Periode' : parts.join(', ');
  }

  String _getAbsoluteScheduleDescription() {
    if (absoluteMonth == null) {
      return 'Unvollständige absolute Terminierung';
    }

    const monthNames = [
      '', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
      'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'
    ];

    final month = monthNames[absoluteMonth!];
    String baseDescription = '';

    switch (absoluteDayType) {
      case 'date':
        if (absoluteDay != null) {
          baseDescription = '$absoluteDay. $month';
        }
        break;

      case 'relative_weekday':
        if (absoluteWeekday != null && absoluteWeekOccurrence != null) {
          const weekdays = [
            '', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag',
            'Freitag', 'Samstag', 'Sonntag'
          ];
          final weekday = weekdays[absoluteWeekday!];

          if (absoluteWeekOccurrence! > 0) {
            const occurrences = ['', '1.', '2.', '3.', '4.'];
            final occurrence = absoluteWeekOccurrence! < occurrences.length
                ? occurrences[absoluteWeekOccurrence!]
                : '$absoluteWeekOccurrence.';
            baseDescription = '$occurrence $weekday im $month';
          } else {
            baseDescription = 'Letzter $weekday im $month';
          }
        }
        break;
    }

    if (baseDescription.isEmpty) {
      return 'Absoluter Termin im $month';
    }

    // Add recurrence information
    String prefix = 'Fester Termin: ';
    if (isRecurring) {
      String recurringText = 'jährlich wiederkehrend';
      if (maxOccurrences != null && maxOccurrences! > 0) {
        recurringText += ' (max. ${maxOccurrences}x)';
      }
      prefix = 'Wiederkehrend: ';
      baseDescription += ' ($recurringText)';
    }

    return prefix + baseDescription;
  }
}
