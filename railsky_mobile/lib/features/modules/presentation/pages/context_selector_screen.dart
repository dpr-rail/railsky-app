import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:isar/isar.dart';
import '../providers/module_provider.dart';
import '../../../dashboard/presentation/pages/dashboard_screen.dart';
import '../../../infrastructure/presentation/providers/inf_provider.dart';
import '../../../../core/storage/isar_service.dart';
import '../../../personnel/data/models/employee_model.dart';
import '../../../sync/presentation/providers/sync_provider.dart';

/// After selecting a module, the user picks a context:
/// - Infrastructure → Strecke (line)
/// - Personnel      → Betriebsteil (division)
class ContextSelectorScreen extends ConsumerWidget {
  final AppModule module;

  const ContextSelectorScreen({required this.module, super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title: Text(module == AppModule.infrastructure
            ? 'Strecke wählen'
            : 'Betriebsteil wählen'),
        automaticallyImplyLeading: false,
      ),
      body: module == AppModule.infrastructure
          ? _InfLineSelector(module: module)
          : _PersonnelDivisionSelector(module: module),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Infrastructure — line list
// ─────────────────────────────────────────────────────────────────────────────

class _InfLineSelector extends ConsumerWidget {
  final AppModule module;
  const _InfLineSelector({required this.module});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final linesAsync = ref.watch(infLinesProvider);

    return linesAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => _NoData(message: 'Strecken konnten nicht geladen werden.\n$e'),
      data: (lines) {
        if (lines.isEmpty) {
          return _NoData(message: 'Noch keine Strecken synchronisiert. Bitte synchronisieren.');
        }

        return ListView(
          children: lines.map((line) => ListTile(
                leading: const CircleAvatar(
                  child: Icon(Icons.route, size: 18),
                ),
                title: Text(line.name),
                subtitle: line.code.isNotEmpty ? Text(line.code) : null,
                trailing: const Icon(Icons.chevron_right),
                onTap: () => _navigate(context, ref, line.lineId, line.name),
              )).toList(),
        );
      },
    );
  }

  void _navigate(BuildContext context, WidgetRef ref, int? lineId, String? lineName) {
    ref.read(moduleNotifierProvider.notifier).selectLine(lineId, lineName);
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const DashboardScreen()),
      (route) => false,
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Personnel — division list (loaded from Isar, with sync fallback)
// ─────────────────────────────────────────────────────────────────────────────

class _PersonnelDivisionSelector extends ConsumerStatefulWidget {
  final AppModule module;
  const _PersonnelDivisionSelector({required this.module});

  @override
  ConsumerState<_PersonnelDivisionSelector> createState() =>
      _PersonnelDivisionSelectorState();
}

class _PersonnelDivisionSelectorState
    extends ConsumerState<_PersonnelDivisionSelector> {
  late Future<List<({int id, String name})>> _future;

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _load() {
    final isar = ref.read(isarServiceProvider).isar;
    _future = _loadDivisions(isar);
  }

  Future<List<({int id, String name})>> _loadDivisions(Isar isar) async {
    final employees = await isar.employeeModels
        .filter()
        .divisionIdIsNotNull()
        .findAll();

    final seen = <int>{};
    final result = <({int id, String name})>[];
    for (final e in employees) {
      if (e.divisionId != null && seen.add(e.divisionId!)) {
        result.add((
          id: e.divisionId!,
          name: e.divisionName ?? 'Betriebsteil ${e.divisionId}',
        ));
      }
    }
    result.sort((a, b) => a.name.compareTo(b.name));
    return result;
  }

  Future<void> _syncAndReload() async {
    await ref.read(syncNotifierProvider.notifier).sync();
    if (mounted) setState(_load);
  }

  void _navigate(int? divisionId, String? divisionName) {
    ref
        .read(moduleNotifierProvider.notifier)
        .selectDivision(divisionId, divisionName);
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const DashboardScreen()),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final syncState = ref.watch(syncNotifierProvider);

    return FutureBuilder<List<({int id, String name})>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Center(child: CircularProgressIndicator());
        }

        final divisions = snapshot.data ?? [];

        if (divisions.isEmpty) {
          return Center(
            child: Padding(
              padding: const EdgeInsets.all(32),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.cloud_off,
                      size: 48, color: Colors.grey.shade400),
                  const SizedBox(height: 16),
                  Text(
                    'Noch keine Betriebsteile verfügbar.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: Colors.grey.shade600),
                  ),
                  const SizedBox(height: 24),
                  ElevatedButton.icon(
                    onPressed:
                        syncState.isSyncing ? null : _syncAndReload,
                    icon: syncState.isSyncing
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child:
                                CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.sync),
                    label: Text(syncState.isSyncing
                        ? 'Synchronisiere…'
                        : 'Jetzt synchronisieren'),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView(
          children: divisions
              .map((div) => ListTile(
                    leading: const CircleAvatar(
                      child: Icon(Icons.business, size: 18),
                    ),
                    title: Text(div.name),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => _navigate(div.id, div.name),
                  ))
              .toList(),
        );
      },
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Fallback when no data available
// ─────────────────────────────────────────────────────────────────────────────

class _NoData extends StatelessWidget {
  final String message;

  const _NoData({required this.message});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.cloud_off, size: 48, color: Colors.grey.shade400),
            const SizedBox(height: 16),
            Text(
              message,
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.grey.shade600),
            ),
          ],
        ),
      ),
    );
  }
}
