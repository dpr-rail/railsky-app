import 'package:isar/isar.dart';
import 'package:path_provider/path_provider.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';

import '../../features/infrastructure/data/models/inf_checklist_cache_model.dart';
import '../../features/infrastructure/data/models/inf_checklist_draft_model.dart';
import '../../features/infrastructure/data/models/inf_defect_model.dart';
import '../../features/infrastructure/data/models/inf_element_model.dart';
import '../../features/infrastructure/data/models/inf_inspection_execution_model.dart';
import '../../features/infrastructure/data/models/inf_line_model.dart';
import '../../features/personnel/data/models/additional_certificate_model.dart';
import '../../features/personnel/data/models/driving_license_model.dart';
import '../../features/personnel/data/models/employee_action_plan_model.dart';
import '../../features/personnel/data/models/employee_action_plan_task_model.dart';
import '../../features/personnel/data/models/employee_division_assignment_model.dart';
import '../../features/personnel/data/models/employee_function_assignment_model.dart';
import '../../features/personnel/data/models/employee_monitoring_model.dart';
import '../../features/personnel/data/models/employee_model.dart';
import '../../features/personnel/data/models/employee_monitoring_event_execution_model.dart';
import '../../features/personnel/data/models/employee_qualification_model.dart';
import '../../features/personnel/data/models/monitoring_event_model.dart';
import '../../features/personnel/data/models/employee_suspension_model.dart';
import '../../features/personnel/data/models/language_skill_model.dart';
import '../../features/personnel/data/models/medical_examination_model.dart';
import '../../features/personnel/data/models/psychological_examination_model.dart';
import '../../features/personnel/data/models/security_event_involved_person_model.dart';
import '../../features/personnel/data/models/security_event_model.dart';
import '../../features/sync/data/models/sync_queue_item.dart';

part 'isar_service.g.dart';

@riverpod
IsarService isarService(IsarServiceRef ref) {
  // This will be overridden in main.dart after initialization
  throw UnimplementedError('IsarService must be initialized in main()');
}

class IsarService {
  late final Isar isar;

  Future<void> init(List<int> encryptionKey) async {
    final dir = await getApplicationDocumentsDirectory();

    isar = await Isar.open(
      [
        InfChecklistCacheModelSchema,
        InfChecklistDraftModelSchema,
        InfDefectModelSchema,
        InfElementModelSchema,
        InfInspectionExecutionModelSchema,
        InfLineModelSchema,
        AdditionalCertificateModelSchema,
        DrivingLicenseModelSchema,
        EmployeeActionPlanModelSchema,
        EmployeeActionPlanTaskModelSchema,
        EmployeeDivisionAssignmentModelSchema,
        EmployeeFunctionAssignmentModelSchema,
        EmployeeMonitoringModelSchema,
        EmployeeModelSchema,
        EmployeeMonitoringEventExecutionModelSchema,
        EmployeeQualificationModelSchema,
        EmployeeSuspensionModelSchema,
        LanguageSkillModelSchema,
        MedicalExaminationModelSchema,
        MonitoringEventModelSchema,
        PsychologicalExaminationModelSchema,
        SecurityEventInvolvedPersonModelSchema,
        SecurityEventModelSchema,
        SyncQueueItemSchema,
      ],
      directory: dir.path,
      name: 'railsky_encrypted_db',
      //encryptionCipher: IsarAes256.cpr(encryptionKey),
    );
  }

  Future<void> clearAllData() async {
    await isar.writeTxn(() async {
      await isar.clear();
    });
  }
}
