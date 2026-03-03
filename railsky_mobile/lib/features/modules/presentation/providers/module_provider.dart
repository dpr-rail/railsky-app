import 'package:riverpod_annotation/riverpod_annotation.dart';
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
      return AppModule.values.firstWhere((m) => m.code == code);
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

  const ModuleState({
    this.currentModule,
    this.availableModules = const [],
    this.isLoading = false,
  });

  ModuleState copyWith({
    AppModule? currentModule,
    List<AppModule>? availableModules,
    bool? isLoading,
  }) {
    return ModuleState(
      currentModule: currentModule ?? this.currentModule,
      availableModules: availableModules ?? this.availableModules,
      isLoading: isLoading ?? this.isLoading,
    );
  }
}

@riverpod
class ModuleNotifier extends _$ModuleNotifier {
  static const String _storageKey = 'selected_module';

  @override
  ModuleState build() {
    return const ModuleState();
  }

  /// Initialize module system
  /// - Loads available modules from backend (TODO: implement API call)
  /// - Restores last selected module from storage
  Future<void> initialize() async {
    state = state.copyWith(isLoading: true);

    try {
      final storage = ref.read(secureStorageServiceProvider);

      // TODO: Get available modules from backend subscription API
      // For now, hardcode personnel module as available
      final availableModules = [AppModule.personnel];

      // Try to restore last selected module
      final savedModuleCode = await storage.read(_storageKey);
      AppModule? currentModule;

      if (savedModuleCode != null) {
        currentModule = AppModule.fromCode(savedModuleCode);
        // Verify module is still available
        if (currentModule != null && !availableModules.contains(currentModule)) {
          currentModule = null;
        }
      }

      // If no valid saved module, default to first available
      currentModule ??= availableModules.isNotEmpty ? availableModules.first : null;

      state = ModuleState(
        currentModule: currentModule,
        availableModules: availableModules,
        isLoading: false,
      );

      // Save default selection
      if (currentModule != null) {
        await storage.write(_storageKey, currentModule.code);
      }
    } catch (e) {
      print('Error initializing modules: $e');
      state = state.copyWith(isLoading: false);
    }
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
}
