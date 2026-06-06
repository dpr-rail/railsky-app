import 'package:dio/dio.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../../../core/network/dio_client.dart';
import '../models/inf_checklist_models.dart';
import '../models/inf_defect_model.dart';
import '../models/inf_element_model.dart';
import '../models/inf_inspection_execution_model.dart';
import '../models/inf_line_model.dart';

part 'infrastructure_remote_datasource.g.dart';

@riverpod
InfrastructureRemoteDatasource infrastructureRemoteDatasource(
    InfrastructureRemoteDatasourceRef ref) {
  return InfrastructureRemoteDatasource(ref.watch(dioProvider));
}

class InfrastructureRemoteDatasource {
  final Dio _dio;

  InfrastructureRemoteDatasource(this._dio);

  Future<Map<String, dynamic>> fetchInitialSync() async {
    final response = await _dio.get('/api/v1/infrastructure/sync/initial');
    return response.data as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> fetchDeltaSync(DateTime since) async {
    final response = await _dio.get(
      '/api/v1/infrastructure/sync/delta',
      queryParameters: {'since': since.toIso8601String()},
    );
    return response.data as Map<String, dynamic>;
  }

  Future<List<InfLineModel>> fetchLines() async {
    final response = await _dio.get('/api/v1/infrastructure/lines');
    return (response.data['data'] as List)
        .map((j) => InfLineModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<List<InfElementModel>> fetchElements({int? lineId}) async {
    final response = await _dio.get(
      '/api/v1/infrastructure/elements',
      queryParameters: {if (lineId != null) 'line_id': lineId},
    );
    return (response.data['data'] as List)
        .map((j) => InfElementModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<List<InfInspectionExecutionModel>> fetchInspections() async {
    final response = await _dio.get('/api/v1/infrastructure/inspections');
    return (response.data['data'] as List)
        .map((j) => InfInspectionExecutionModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<InfInspectionExecutionModel> executeInspection(
      int id, Map<String, dynamic> data) async {
    final response = await _dio.post(
      '/api/v1/infrastructure/inspections/$id/execute',
      data: data,
    );
    return InfInspectionExecutionModel.fromJson(
        response.data['data'] as Map<String, dynamic>);
  }

  Future<List<InfDefectModel>> fetchDefects({String? status, int? lineId}) async {
    final response = await _dio.get(
      '/api/v1/infrastructure/defects',
      queryParameters: {
        if (status != null) 'status': status,
        if (lineId != null) 'line_id': lineId,
      },
    );
    return (response.data['data'] as List)
        .map((j) => InfDefectModel.fromJson(j as Map<String, dynamic>))
        .toList();
  }

  Future<InfDefectModel> createDefect(Map<String, dynamic> data) async {
    final response = await _dio.post('/api/v1/infrastructure/defects', data: data);
    return InfDefectModel.fromJson(response.data['data'] as Map<String, dynamic>);
  }

  Future<InfDefectModel> updateDefect(int id, Map<String, dynamic> data) async {
    final response =
        await _dio.patch('/api/v1/infrastructure/defects/$id', data: data);
    return InfDefectModel.fromJson(response.data['data'] as Map<String, dynamic>);
  }

  /// Fetch the composite checklist for an execution (parent + child sections).
  Future<ChecklistData?> fetchExecutionChecklist(int executionId) async {
    final response = await _dio.get(
      '/api/v1/infrastructure/executions/$executionId/checklist',
    );
    final data = response.data['data'] as Map<String, dynamic>?;
    if (data == null) return null;
    final checklist = ChecklistData.fromJson(data);
    return checklist.isEmpty ? null : checklist;
  }

  /// Returns the raw JSON map for caching without parsing into Dart models.
  Future<Map<String, dynamic>?> fetchExecutionChecklistRaw(
      int executionId) async {
    final response = await _dio.get(
      '/api/v1/infrastructure/executions/$executionId/checklist',
    );
    return response.data['data'] as Map<String, dynamic>?;
  }

  /// Save draft checklist results without changing execution status.
  Future<void> saveChecklistResults(
      int executionId, List<Map<String, dynamic>> results) async {
    await _dio.post(
      '/api/v1/infrastructure/executions/$executionId/checklist/results',
      data: {'results': results},
    );
  }

  /// Complete execution. Returns null on success, or a list of findings
  /// if the server requires defect decisions (422).
  Future<List<InspectionFinding>?> completeExecution(
    int executionId, {
    String? result,
    String? observations,
    String? notes,
    List<Map<String, dynamic>>? defectDecisions,
  }) async {
    try {
      await _dio.post(
        '/api/v1/infrastructure/executions/$executionId/complete',
        data: {
          if (result != null) 'result': result,
          if (observations != null) 'observations': observations,
          if (notes != null) 'notes': notes,
          if (defectDecisions != null) 'defect_decisions': defectDecisions,
        },
      );
      return null; // success, no findings to decide
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        final body = e.response?.data as Map<String, dynamic>?;
        if (body?['requires_defect_decisions'] == true) {
          final findings = (body!['findings'] as List)
              .map((f) => InspectionFinding.fromJson(f as Map<String, dynamic>))
              .toList();
          return findings;
        }
      }
      rethrow;
    }
  }
}
