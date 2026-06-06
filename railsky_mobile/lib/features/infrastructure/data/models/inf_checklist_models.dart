// Plain Dart models for checklist data — not stored in Isar (always fetched live)

class ChecklistItemData {
  final int id;
  final String? code;
  final String name;
  final String itemType; // check | measurement
  final bool isRequired;
  final bool allowsComment;
  final bool allowsPhoto;
  final String? unit;
  final int decimalPlaces;
  final double? sr100Lower;
  final double? sr100Upper;
  final double? srlimLower;
  final double? srlimUpper;
  final ChecklistResultData? existingResult;
  final List<MeasurementHistoryEntry> history;

  const ChecklistItemData({
    required this.id,
    this.code,
    required this.name,
    required this.itemType,
    required this.isRequired,
    required this.allowsComment,
    required this.allowsPhoto,
    this.unit,
    required this.decimalPlaces,
    this.sr100Lower,
    this.sr100Upper,
    this.srlimLower,
    this.srlimUpper,
    this.existingResult,
    required this.history,
  });

  factory ChecklistItemData.fromJson(Map<String, dynamic> json) {
    return ChecklistItemData(
      id: json['id'] as int,
      code: json['code'] as String?,
      name: json['name'] as String,
      itemType: json['item_type'] as String,
      isRequired: json['is_required'] as bool? ?? true,
      allowsComment: json['allows_comment'] as bool? ?? true,
      allowsPhoto: json['allows_photo'] as bool? ?? true,
      unit: json['unit'] as String?,
      decimalPlaces: json['decimal_places'] as int? ?? 2,
      sr100Lower: _toDouble(json['sr100_lower']),
      sr100Upper: _toDouble(json['sr100_upper']),
      srlimLower: _toDouble(json['srlim_lower']),
      srlimUpper: _toDouble(json['srlim_upper']),
      existingResult: json['existing_result'] != null
          ? ChecklistResultData.fromJson(json['existing_result'] as Map<String, dynamic>)
          : null,
      history: (json['history'] as List? ?? [])
          .map((e) => MeasurementHistoryEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }

  static double? _toDouble(dynamic v) {
    if (v == null) return null;
    return double.tryParse(v.toString());
  }

  /// Compute measurement status based on thresholds.
  String computeStatus(double value) {
    if (srlimLower != null && value < srlimLower!) return 'srlim';
    if (srlimUpper != null && value > srlimUpper!) return 'srlim';
    if (sr100Lower != null && value < sr100Lower!) return 'sr100';
    if (sr100Upper != null && value > sr100Upper!) return 'sr100';
    return 'ok';
  }

  bool get isMeasurement => itemType == 'measurement';
  bool get isCheck => itemType == 'check';
  bool get hasThresholds =>
      sr100Lower != null || sr100Upper != null || srlimLower != null || srlimUpper != null;
}

class ChecklistResultData {
  final int id;
  final String? result;
  final double? measurementValue;
  final String? measurementStatus;
  final String? comment;

  const ChecklistResultData({
    required this.id,
    this.result,
    this.measurementValue,
    this.measurementStatus,
    this.comment,
  });

  factory ChecklistResultData.fromJson(Map<String, dynamic> json) {
    return ChecklistResultData(
      id: json['id'] as int,
      result: json['result'] as String?,
      measurementValue: json['measurement_value'] != null
          ? double.tryParse(json['measurement_value'].toString())
          : null,
      measurementStatus: json['measurement_status'] as String?,
      comment: json['comment'] as String?,
    );
  }
}

class MeasurementHistoryEntry {
  final String? date;
  final double? value;
  final String? status;

  const MeasurementHistoryEntry({this.date, this.value, this.status});

  factory MeasurementHistoryEntry.fromJson(Map<String, dynamic> json) {
    return MeasurementHistoryEntry(
      date: json['date'] as String?,
      value: json['value'] != null ? double.tryParse(json['value'].toString()) : null,
      status: json['status'] as String?,
    );
  }
}

class ChecklistInstanceData {
  final int elementId;
  final String elementName;
  final String? elementCode;
  final List<ChecklistItemData> items;

  const ChecklistInstanceData({
    required this.elementId,
    required this.elementName,
    this.elementCode,
    required this.items,
  });
}

class ChecklistSectionData {
  final String type; // parent | children
  // For parent sections:
  final int? elementId;
  final String? elementName;
  final String? checklistName;
  final List<ChecklistItemData> items;
  // For children sections:
  final String? elementTypeName;
  final List<ChecklistInstanceData> instances;

  const ChecklistSectionData({
    required this.type,
    this.elementId,
    this.elementName,
    this.checklistName,
    required this.items,
    this.elementTypeName,
    this.instances = const [],
  });

  factory ChecklistSectionData.fromJson(Map<String, dynamic> json) {
    final type = json['type'] as String;
    if (type == 'parent') {
      final element = json['element'] as Map<String, dynamic>;
      final checklist = json['checklist'] as Map<String, dynamic>?;
      return ChecklistSectionData(
        type: type,
        elementId: element['id'] as int,
        elementName: element['name'] as String?,
        checklistName: checklist?['name'] as String?,
        items: (json['items'] as List? ?? [])
            .map((e) => ChecklistItemData.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
    } else {
      // children
      final elementType = json['element_type'] as Map<String, dynamic>?;
      final instances = (json['instances'] as List? ?? []).map((inst) {
        final el = inst['element'] as Map<String, dynamic>;
        final instanceItems = (inst['items'] as List? ?? [])
            .map((e) => ChecklistItemData.fromJson(e as Map<String, dynamic>))
            .toList();
        return ChecklistInstanceData(
          elementId: el['id'] as int,
          elementName: el['name'] as String? ?? '',
          elementCode: el['code'] as String?,
          items: instanceItems,
        );
      }).toList();

      return ChecklistSectionData(
        type: type,
        elementTypeName: elementType?['name'] as String?,
        items: const [],
        instances: instances,
      );
    }
  }
}

class ChecklistData {
  final int executionId;
  final String elementName;
  final String? elementCode;
  final List<ChecklistSectionData> sections;

  const ChecklistData({
    required this.executionId,
    required this.elementName,
    this.elementCode,
    required this.sections,
  });

  factory ChecklistData.fromJson(Map<String, dynamic> json) {
    final element = json['element'] as Map<String, dynamic>;
    return ChecklistData(
      executionId: json['execution_id'] as int,
      elementName: element['name'] as String? ?? '',
      elementCode: element['code'] as String?,
      sections: (json['sections'] as List? ?? [])
          .map((s) => ChecklistSectionData.fromJson(s as Map<String, dynamic>))
          .toList(),
    );
  }

  bool get isEmpty => sections.isEmpty;
}

// Local draft result (held in memory during inspection)
class DraftResult {
  String? result; // ok | nok | not_applicable
  String? measurementValue;
  String? comment;
  List<String> photos;

  DraftResult({
    this.result,
    this.measurementValue,
    this.comment,
    List<String>? photos,
  }) : photos = photos ?? [];
}

// Finding returned by complete endpoint when decisions are needed
class InspectionFinding {
  final int resultId;
  final int elementId;
  final String itemName;
  final String status; // nok | sr100 | srlim
  final String suggestedTitle;
  final String suggestedSeverity;
  final String? comment;

  InspectionFinding({
    required this.resultId,
    required this.elementId,
    required this.itemName,
    required this.status,
    required this.suggestedTitle,
    required this.suggestedSeverity,
    this.comment,
  });

  factory InspectionFinding.fromJson(Map<String, dynamic> json) {
    return InspectionFinding(
      resultId: json['result_id'] as int,
      elementId: json['element_id'] as int,
      itemName: json['item_name'] as String,
      status: json['status'] as String,
      suggestedTitle: json['suggested_title'] as String,
      suggestedSeverity: json['suggested_severity'] as String,
      comment: json['comment'] as String?,
    );
  }
}

// User decision for a finding
class DefectDecision {
  final int resultId;
  bool createDefect;
  String title;
  String severity;
  String? dueDate;
  String? reason;

  DefectDecision({
    required this.resultId,
    required this.createDefect,
    required this.title,
    required this.severity,
    this.dueDate,
    this.reason,
  });

  Map<String, dynamic> toJson() => {
        'result_id': resultId,
        'create_defect': createDefect,
        'title': title,
        'severity': severity,
        if (dueDate != null) 'due_date': dueDate,
        if (!createDefect && reason != null) 'reason': reason,
      };
}
