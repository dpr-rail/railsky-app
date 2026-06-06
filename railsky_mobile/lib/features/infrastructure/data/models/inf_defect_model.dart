import 'dart:convert';
import 'package:isar/isar.dart';

part 'inf_defect_model.g.dart';

@collection
class InfDefectModel {
  Id id = Isar.autoIncrement;

  @Index()
  int? defectId; // Server ID (null for locally created, not yet synced)

  int? elementId;
  String? elementName;

  @Index()
  int? lineId;

  int? inspectionExecutionId;

  String? code;
  late String title;
  String? description;
  String? userNotes;

  @Index()
  late String severity; // critical, major, minor

  @Index()
  late String status; // open, in_progress, resolved, verified

  double? kmLocation;
  double? latitude;
  double? longitude;

  String? photosJson;
  DateTime? dueDate;
  int? reportedById;
  DateTime? resolvedAt;

  bool needsUpload = false;
  DateTime? createdAt;
  DateTime? updatedAt;

  @ignore
  List<String> get photos {
    if (photosJson == null) return [];
    try {
      return (jsonDecode(photosJson!) as List).cast<String>();
    } catch (_) {
      return [];
    }
  }

  set photos(List<String> list) {
    photosJson = jsonEncode(list);
  }

  static InfDefectModel fromJson(Map<String, dynamic> json) {
    final model = InfDefectModel()
      ..defectId = json['id'] as int?
      ..elementId = json['element_id'] as int?
      ..elementName = (json['element'] as Map<String, dynamic>?)?['name'] as String?
      ..lineId = json['line_id'] as int?
      ..inspectionExecutionId = json['inspection_execution_id'] as int?
      ..code = json['code'] as String?
      ..title = json['title'] as String? ?? ''
      ..description = json['description'] as String?
      ..userNotes = json['user_notes'] as String?
      ..severity = json['severity'] as String? ?? 'minor'
      ..status = json['status'] as String? ?? 'open'
      ..kmLocation = json['km_location'] != null ? double.tryParse(json['km_location'].toString()) : null
      ..latitude = json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null
      ..longitude = json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null
      ..photosJson = json['photos'] != null ? jsonEncode(json['photos']) : null
      ..dueDate = json['due_date'] != null
          ? DateTime.tryParse(json['due_date'] as String)
          : null
      ..reportedById = json['reported_by_id'] as int?
      ..resolvedAt = json['resolved_at'] != null
          ? DateTime.tryParse(json['resolved_at'] as String)
          : null
      ..createdAt = json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)
          : null
      ..updatedAt = json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'] as String)
          : null;
    return model;
  }

  Map<String, dynamic> toUploadJson() {
    return {
      if (elementId != null) 'element_id': elementId,
      if (lineId != null) 'line_id': lineId,
      if (inspectionExecutionId != null) 'inspection_execution_id': inspectionExecutionId,
      'title': title,
      if (description != null) 'description': description,
      'severity': severity,
      if (kmLocation != null) 'km_location': kmLocation,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (photosJson != null) 'photos': photos,
      if (dueDate != null) 'due_date': dueDate!.toIso8601String().substring(0, 10),
    };
  }
}
