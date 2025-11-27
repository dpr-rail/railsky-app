import 'package:freezed_annotation/freezed_annotation.dart';
import 'package:railsky_mobile/features/personnel/data/models/additional_certificate_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/driving_license_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_action_plan_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_action_plan_task_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_division_assignment_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_function_assignment_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_monitoring_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_monitoring_event_execution_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_qualification_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/employee_suspension_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/language_skill_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/medical_examination_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/psychological_examination_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/security_event_involved_person_model.dart';
import 'package:railsky_mobile/features/personnel/data/models/security_event_model.dart';

part 'sync_payload_model.freezed.dart';
part 'sync_payload_model.g.dart';

/// Represents the full data payload received from the initial sync endpoint.
@freezed
class SyncPayloadModel with _$SyncPayloadModel {
  const factory SyncPayloadModel({
    @JsonKey(
      fromJson: _employeesFromJson,
      toJson: _employeesToJson,
    )
    required List<EmployeeModel> employees,
    @JsonKey(
      name: 'monitoring_events',
      fromJson: _monitoringEventsFromJson,
      toJson: _monitoringEventsToJson,
    )
    required List<EmployeeMonitoringEventExecutionModel> monitoringEvents,
    @JsonKey(
      fromJson: _qualificationsFromJson,
      toJson: _qualificationsToJson,
      includeIfNull: false,
    )
    List<EmployeeQualificationModel>? qualifications,
    @JsonKey(
        name: 'driving_licenses',
        fromJson: _drivingLicensesFromJson,
        toJson: _drivingLicensesToJson,
        includeIfNull: false)
    List<DrivingLicenseModel>? drivingLicenses,
    @JsonKey(
        name: 'language_skills',
        fromJson: _languageSkillsFromJson,
        toJson: _languageSkillsToJson,
        includeIfNull: false)
    List<LanguageSkillModel>? languageSkills,
    @JsonKey(
        name: 'additional_certificates',
        fromJson: _additionalCertificatesFromJson,
        toJson: _additionalCertificatesToJson,
        includeIfNull: false)
    List<AdditionalCertificateModel>? additionalCertificates,
    @JsonKey(
        name: 'medical_examinations',
        fromJson: _medicalExaminationsFromJson,
        toJson: _medicalExaminationsToJson,
        includeIfNull: false)
    List<MedicalExaminationModel>? medicalExaminations,
    @JsonKey(
        name: 'function_assignments',
        fromJson: _functionAssignmentsFromJson,
        toJson: _functionAssignmentsToJson,
        includeIfNull: false)
    List<EmployeeFunctionAssignmentModel>? functionAssignments,
    @JsonKey(
        name: 'division_assignments',
        fromJson: _divisionAssignmentsFromJson,
        toJson: _divisionAssignmentsToJson,
        includeIfNull: false)
    List<EmployeeDivisionAssignmentModel>? divisionAssignments,
    @JsonKey(
        fromJson: _suspensionsFromJson,
        toJson: _suspensionsToJson,
        includeIfNull: false)
    List<EmployeeSuspensionModel>? suspensions,
    @JsonKey(
        name: 'employee_monitorings',
        fromJson: _employeeMonitoringsFromJson,
        toJson: _employeeMonitoringsToJson,
        includeIfNull: false)
    List<EmployeeMonitoringModel>? employeeMonitorings,
    @JsonKey(
        name: 'action_plans',
        fromJson: _actionPlansFromJson,
        toJson: _actionPlansToJson,
        includeIfNull: false)
    List<EmployeeActionPlanModel>? actionPlans,
    @JsonKey(
        name: 'action_plan_tasks',
        fromJson: _actionPlanTasksFromJson,
        toJson: _actionPlanTasksToJson,
        includeIfNull: false)
    List<EmployeeActionPlanTaskModel>? actionPlanTasks,
    @JsonKey(
        name: 'security_events',
        fromJson: _securityEventsFromJson,
        toJson: _securityEventsToJson,
        includeIfNull: false)
    List<SecurityEventModel>? securityEvents,
    @JsonKey(
        name: 'security_event_involved_persons',
        fromJson: _securityEventInvolvedPersonsFromJson,
        toJson: _securityEventInvolvedPersonsToJson,
        includeIfNull: false)
    List<SecurityEventInvolvedPersonModel>? securityEventInvolvedPersons,
  }) = _SyncPayloadModel;

  factory SyncPayloadModel.fromJson(Map<String, dynamic> json) =>
      _$SyncPayloadModelFromJson(json);
}

List<EmployeeModel> _employeesFromJson(List<dynamic> json) {
  return json
      .map((e) => EmployeeModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _employeesToJson(List<EmployeeModel> employees) {
  return employees.map((e) => e.toJson()).toList();
}

List<EmployeeMonitoringEventExecutionModel> _monitoringEventsFromJson(
    List<dynamic> json) {
  return json
      .map((e) => EmployeeMonitoringEventExecutionModelX.fromJson(
          e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _monitoringEventsToJson(
    List<EmployeeMonitoringEventExecutionModel> events) {
  return events.map((e) => e.toJson()).toList();
}

List<EmployeeQualificationModel> _qualificationsFromJson(List<dynamic> json) {
  return json
      .map((e) =>
          EmployeeQualificationModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _qualificationsToJson(
    List<EmployeeQualificationModel>? qualifications) {
  return qualifications?.map((e) => e.toJson()).toList() ?? [];
}

List<DrivingLicenseModel> _drivingLicensesFromJson(List<dynamic> json) {
  return json
      .map((e) => DrivingLicenseModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _drivingLicensesToJson(
    List<DrivingLicenseModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<LanguageSkillModel> _languageSkillsFromJson(List<dynamic> json) {
  return json
      .map((e) => LanguageSkillModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _languageSkillsToJson(
    List<LanguageSkillModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<AdditionalCertificateModel> _additionalCertificatesFromJson(
    List<dynamic> json) {
  return json
      .map((e) =>
          AdditionalCertificateModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _additionalCertificatesToJson(
    List<AdditionalCertificateModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<MedicalExaminationModel> _medicalExaminationsFromJson(List<dynamic> json) {
  return json
      .map((e) => MedicalExaminationModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _medicalExaminationsToJson(
    List<MedicalExaminationModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeFunctionAssignmentModel> _functionAssignmentsFromJson(
    List<dynamic> json) {
  return json
      .map((e) =>
          EmployeeFunctionAssignmentModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _functionAssignmentsToJson(
    List<EmployeeFunctionAssignmentModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeDivisionAssignmentModel> _divisionAssignmentsFromJson(
    List<dynamic> json) {
  return json
      .map((e) =>
          EmployeeDivisionAssignmentModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _divisionAssignmentsToJson(
    List<EmployeeDivisionAssignmentModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeSuspensionModel> _suspensionsFromJson(List<dynamic> json) {
  return json
      .map((e) => EmployeeSuspensionModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _suspensionsToJson(
    List<EmployeeSuspensionModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeMonitoringModel> _employeeMonitoringsFromJson(List<dynamic> json) {
  return json
      .map((e) => EmployeeMonitoringModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _employeeMonitoringsToJson(
    List<EmployeeMonitoringModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeActionPlanModel> _actionPlansFromJson(List<dynamic> json) {
  return json
      .map((e) => EmployeeActionPlanModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _actionPlansToJson(
    List<EmployeeActionPlanModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<EmployeeActionPlanTaskModel> _actionPlanTasksFromJson(List<dynamic> json) {
  return json
      .map((e) =>
          EmployeeActionPlanTaskModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _actionPlanTasksToJson(
    List<EmployeeActionPlanTaskModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<SecurityEventModel> _securityEventsFromJson(List<dynamic> json) {
  return json
      .map((e) => SecurityEventModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _securityEventsToJson(
    List<SecurityEventModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}

List<SecurityEventInvolvedPersonModel> _securityEventInvolvedPersonsFromJson(
    List<dynamic> json) {
  return json
      .map((e) =>
          SecurityEventInvolvedPersonModelX.fromJson(e as Map<String, dynamic>))
      .toList();
}

List<Map<String, dynamic>> _securityEventInvolvedPersonsToJson(
    List<SecurityEventInvolvedPersonModel>? items) {
  return items?.map((e) => e.toJson()).toList() ?? [];
}
