import 'package:riverpod_annotation/riverpod_annotation.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/storage/secure_storage_service.dart';

part 'module_provider.g.dart';

/// Available app modules
enum AppModule {
  personnel('personnel_module', 'Personalmanagement', 'Mitarbeiter, Überwachungen, Qualifikationen'),
  infrastructure('infrastructure_module', 'Infrastrukturmanagement', 'Gleise, Weichen, Signale');

  final String code;
  final String name;
  final String description;

  const AppModule(this.code, this.name, this.description);

  static AppModule? fromCode(String code) {
    try {
      // m.code matches full backend codes ('personnel_module')
      // m.toString().split('.').last matches enum constant name ('personnel')
      // Note: m.name is shadowed by the declared 'name' field
      return AppModule.values.firstWhere(
        (m) => m.code == code || m.toString().split('.').last == code,
      );
    } catch (_) {
      return null;
    }
  }
}

/// State for current module
class ModuleState {
  final AppModule? currentModule;
  final List<AppModule> availableModules;
  final bool isLoading;

  // Infrastructure context
  final int? selectedLineId;
  final String? selectedLineName;

  // Personnel context
  final int? selectedDivisionId;
  final String? selectedDivisionName;

  const ModuleState({
    this.currentModule,
    this.availableModules = const [],
    this.isLoading = false,
    this.selectedLineId,
    this.selectedLineName,
    this.selectedDivisionId,
    this.selectedDivisionName,
  });

  ModuleState copyWith({
    AppModule? currentModule,
    List<AppModule>? availableModules,
    bool? isLoading,
    Object? selectedLineId = _sentinel,
    Object? selectedLineName = _sentinel,
    Object? selectedDivisionId = _sentinel,
    Object? selectedDivisionName = _sentinel,
  }) {
    return ModuleState(
      currentModule: currentModule ?? this.currentModule,
      availableModules: availableModules ?? this.availableModules,
      isLoading: isLoading ?? this.isLoading,
      selectedLineId: selectedLineId == _sentinel ? this.selectedLineId : selectedLineId as int?,
      selectedLineName: selectedLineName == _sentinel ? this.selectedLineName : selectedLineName as String?,
      selectedDivisionId: selectedDivisionId == _sentinel ? this.selectedDivisionId : selectedDivisionId as int?,
      selectedDivisionName: selectedDivisionName == _sentinel ? this.selectedDivisionName : selectedDivisionName as String?,
    );
  }
}

const _sentinel = Object();

@Riverpod(keepAlive: true)
class ModuleNotifier extends _$ModuleNotifier {
  static const String _storageKey = 'selected_module';
  static const String _modulesKey = 'available_modules';

  @override
  ModuleState build() {
    return const ModuleState();
  }

  /// Initialize module system — returns available modules directly to avoid
  /// auto-dispose race: the provider may be GC'd between await and ref.read().
  Future<List<AppModule>> initialize() async {
    // Guard: skip if already initialized (prevents double-call on auth provider re-emit)
    if (state.availableModules.isNotEmpty) return state.availableModules;

    state = state.copyWith(isLoading: true);

    List<AppModule> availableModules;
    try {
      final storage = ref.read(secureStorageServiceProvider);

      // Load available modules from backend subscription API
      try {
        final dio = ref.read(dioProvider);
        final response = await dio.get('/api/v1/user/modules');
        final codes = (response.data['modules'] as List?)?.cast<String>() ?? [];
        availableModules = codes
            .map((code) => AppModule.fromCode(code))
            .whereType<AppModule>()
            .toList();
        if (availableModules.isEmpty) {
          availableModules = [AppModule.personnel];
        }
        // Cache so they survive restarts even if API is temporarily unavailable
        await storage.write(_modulesKey, availableModules.map((m) => m.code).join(','));
      } catch (_) {
        // Restore from cache if API fails
        final cached = await storage.read(_modulesKey);
        if (cached != null && cached.isNotEmpty) {
          availableModules = cached
              .split(',')
              .map((code) => AppModule.fromCode(code))
              .whereType<AppModule>()
              .toList();
        } else {
          availableModules = [AppModule.personnel];
        }
      }

      // Try to restore last selected module
      final savedModuleCode = await storage.read(_storageKey);
      AppModule? currentModule;

      if (savedModuleCode != null) {
        currentModule = AppModule.fromCode(savedModuleCode);
        if (currentModule != null && !availableModules.contains(currentModule)) {
          currentModule = null;
        }
      }

      currentModule ??= availableModules.isNotEmpty ? availableModules.first : null;

      state = ModuleState(
        currentModule: currentModule,
        availableModules: availableModules,
        isLoading: false,
      );

      if (currentModule != null) {
        await storage.write(_storageKey, currentModule.code);
      }
    } catch (e) {
      print('Error initializing modules: $e');
      state = state.copyWith(isLoading: false);
      availableModules = [];
    }

    return availableModules;
  }

  /// Switch to a different module
  Future<void> switchModule(AppModule module) async {
    if (!state.availableModules.contains(module)) {
      throw Exception('Module ${module.code} is not available');
    }

    state = state.copyWith(currentModule: module);

    // Save to storage
    final storage = ref.read(secureStorageServiceProvider);
    await storage.write(_storageKey, module.code);
  }

  /// Check if a module is available
  bool isModuleAvailable(AppModule module) {
    return state.availableModules.contains(module);
  }

  /// Select a line (infrastructure context)
  Future<void> selectLine(int? lineId, String? lineName) async {
    state = state.copyWith(selectedLineId: lineId, selectedLineName: lineName);
    final storage = ref.read(secureStorageServiceProvider);
    if (lineId != null) {
      await storage.write('selected_line_id', lineId.toString());
      await storage.write('selected_line_name', lineName ?? '');
    } else {
      await storage.delete('selected_line_id');
      await storage.delete('selected_line_name');
    }
  }

  /// Select a division (personnel context)
  Future<void> selectDivision(int? divisionId, String? divisionName) async {
    state = state.copyWith(selectedDivisionId: divisionId, selectedDivisionName: divisionName);
    final storage = ref.read(secureStorageServiceProvider);
    if (divisionId != null) {
      await storage.write('selected_division_id', divisionId.toString());
      await storage.write('selected_division_name', divisionName ?? '');
    } else {
      await storage.delete('selected_division_id');
      await storage.delete('selected_division_name');
    }
  }

  /// Clear the context for the current module (show all)
  Future<void> clearContext() async {
    if (state.currentModule == AppModule.infrastructure) {
      await selectLine(null, null);
    } else {
      await selectDivision(null, null);
    }
  }
}
