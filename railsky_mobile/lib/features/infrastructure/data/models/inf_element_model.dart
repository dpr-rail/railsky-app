import 'package:isar/isar.dart';

part 'inf_element_model.g.dart';

@collection
class InfElementModel {
  Id id = Isar.autoIncrement;

  @Index(unique: true)
  late int elementId; // Server ID

  @Index()
  late int lineId;

  // stored as parentElementId in Isar, maps to parent_id from API
  int? parentElementId;
  int? elementTypeId;
  // Stores "typeCode|typeDisplayName", e.g. "switch|Weiche"
  String? elementTypeName;

  late String code;
  late String name;

  // stored as kmLocation in Isar, maps to km_from from API
  double? kmLocation;
  double? latitude;
  double? longitude;

  // stored as status in Isar, maps to state from API
  @Index()
  String? status;

  DateTime? updatedAt;

  // ── Derived (not stored in Isar) ─────────────────────────────────────────

  @ignore
  String? get typeCode {
    if (elementTypeName == null) return null;
    final parts = elementTypeName!.split('|');
    return parts.first;
  }

  @ignore
  String get typeDisplayName {
    if (elementTypeName == null) return '';
    final parts = elementTypeName!.split('|');
    return parts.length > 1 ? parts[1] : parts.first;
  }

  static InfElementModel fromJson(Map<String, dynamic> json) {
    final typeCode = json['element_type_code'] as String?;
    final typeName = json['element_type_name'] as String?;
    final typeStored = typeCode != null
        ? (typeName != null ? '$typeCode|$typeName' : typeCode)
        : null;

    return InfElementModel()
      ..elementId = json['id'] as int
      ..lineId = json['line_id'] as int
      ..parentElementId = json['parent_id'] as int?
      ..elementTypeId = json['element_type_id'] as int?
      ..elementTypeName = typeStored
      ..code = json['code'] as String? ?? ''
      ..name = json['name'] as String? ?? ''
      ..kmLocation = json['km_from'] != null ? double.tryParse(json['km_from'].toString()) : null
      ..latitude = json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null
      ..longitude = json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null
      ..status = json['state'] as String?
      ..updatedAt = json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'] as String)
          : null;
  }
}
