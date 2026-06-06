import 'package:isar/isar.dart';

part 'inf_line_model.g.dart';

@collection
class InfLineModel {
  Id id = Isar.autoIncrement;

  @Index(unique: true)
  late int lineId; // Server ID

  late String code;
  late String name;
  String? description;
  // Repurposed: stores length_km from API (previously km_start which doesn't exist in DB)
  double? kmStart;
  double? kmEnd;
  DateTime? updatedAt;

  static InfLineModel fromJson(Map<String, dynamic> json) {
    return InfLineModel()
      ..lineId = json['id'] as int
      ..code = json['code'] as String? ?? ''
      ..name = json['name'] as String? ?? ''
      ..description = json['description'] as String?
      ..kmStart = json['length_km'] != null ? double.tryParse(json['length_km'].toString()) : null
      ..kmEnd = null
      ..updatedAt = json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'] as String)
          : null;
  }
}
