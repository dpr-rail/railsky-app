import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:isar/isar.dart';
import '../../../../core/storage/isar_service.dart';
import '../../data/models/employee_qualification_model.dart';
import '../../data/models/employee_function_assignment_model.dart';
import '../../data/models/medical_examination_model.dart';
import '../../data/models/language_skill_model.dart';
import '../../data/models/employee_monitoring_event_execution_model.dart';
import '../../data/models/security_event_model.dart';
import '../../data/models/employee_suspension_model.dart';
import '../../data/models/employee_action_plan_model.dart';
import '../../data/models/additional_certificate_model.dart';
import '../../data/models/driving_license_model.dart';
import '../../data/models/security_event_involved_person_model.dart';

part 'employee_details_provider.g.dart';

/// Provider for employee qualifications
@riverpod
Future<List<EmployeeQualificationModel>> employeeQualifications(
  EmployeeQualificationsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.employeeQualificationModels.where().findAll();
  final filtered = all.where((q) => q.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.qualificationId.compareTo(b.qualificationId));
  return filtered;
}

/// Provider for employee function assignments
@riverpod
Future<List<EmployeeFunctionAssignmentModel>> employeeFunctionAssignments(
  EmployeeFunctionAssignmentsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.employeeFunctionAssignmentModels.where().findAll();
  final filtered = all.where((a) => a.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.assignmentId.compareTo(b.assignmentId));
  return filtered;
}

/// Provider for employee medical examinations
@riverpod
Future<List<MedicalExaminationModel>> employeeMedicalExaminations(
  EmployeeMedicalExaminationsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.medicalExaminationModels.where().findAll();
  final filtered = all.where((e) => e.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.examinationId.compareTo(b.examinationId));
  return filtered;
}

/// Provider for employee language skills
@riverpod
Future<List<LanguageSkillModel>> employeeLanguageSkills(
  EmployeeLanguageSkillsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.languageSkillModels.where().findAll();
  final filtered = all.where((l) => l.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.skillId.compareTo(b.skillId));
  return filtered;
}

/// Provider for employee monitoring events
@riverpod
Future<List<EmployeeMonitoringEventExecutionModel>> employeeMonitoringEvents(
  EmployeeMonitoringEventsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  // Note: We need to filter by employee through the monitoring relationship
  // For now, return all and filter in memory
  final all = await isar.employeeMonitoringEventExecutionModels.where().findAll();
  final filtered = all.where((e) => e.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.executionId.compareTo(b.executionId));
  return filtered;
}

/// Provider for employee security events
@riverpod
Future<List<SecurityEventModel>> employeeSecurityEvents(
  EmployeeSecurityEventsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  // Note: Security events might be linked through involved persons
  // For now, we return all security events (filtering would require the relationship data)
  final all = await isar.securityEventModels.where().findAll();
  // TODO: Filter by involved persons when that data is available
  return all;
}

/// Provider for employee suspensions
@riverpod
Future<List<EmployeeSuspensionModel>> employeeSuspensions(
  EmployeeSuspensionsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.employeeSuspensionModels.where().findAll();
  final filtered = all.where((s) => s.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.suspensionId.compareTo(b.suspensionId));
  return filtered;
}

/// Provider for employee action plans
@riverpod
Future<List<EmployeeActionPlanModel>> employeeActionPlans(
  EmployeeActionPlansRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.employeeActionPlanModels.where().findAll();
  final filtered = all.where((a) => a.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.actionPlanId.compareTo(b.actionPlanId));
  return filtered;
}

/// Provider for employee additional certificates
@riverpod
Future<List<AdditionalCertificateModel>> employeeAdditionalCertificates(
  EmployeeAdditionalCertificatesRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.additionalCertificateModels.where().findAll();
  final filtered = all.where((c) => c.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.certificateId.compareTo(b.certificateId));
  return filtered;
}

/// Provider for employee driving licenses
@riverpod
Future<List<DrivingLicenseModel>> employeeDrivingLicenses(
  EmployeeDrivingLicensesRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.drivingLicenseModels.where().findAll();
  final filtered = all.where((d) => d.employeeId == employeeId).toList();
  filtered.sort((a, b) => a.licenseId.compareTo(b.licenseId));
  return filtered;
}

/// Provider for security event involved persons for a specific employee
@riverpod
Future<List<SecurityEventInvolvedPersonModel>> employeeSecurityEventInvolvements(
  EmployeeSecurityEventInvolvementsRef ref,
  int employeeId,
) async {
  final isar = ref.watch(isarServiceProvider).isar;
  final all = await isar.securityEventInvolvedPersonModels.where().findAll();
  final filtered = all.where((ip) => ip.employeeId == employeeId).toList();
  return filtered;
}
