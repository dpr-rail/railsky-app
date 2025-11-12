import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/dashboard_provider.dart';
import '../../../sync/presentation/providers/sync_provider.dart';
import '../../../dashboard/presentation/pages/monitoring_event_execution_page.dart';
import '../../../personnel/presentation/pages/employee_list_page.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    print('DashboardScreen: build method called');
    final upcomingMonitoringsAsync = ref.watch(upcomingMonitoringsProvider);
    final syncState = ref.watch(syncNotifierProvider);

    ref.listen<SyncState>(syncNotifierProvider, (previous, next) {
      if (next.successMessage != null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.successMessage!),
            backgroundColor: Colors.green,
          ),
        );
        ref.read(syncNotifierProvider.notifier).clearMessages();
      }
      if (next.errorMessage != null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.errorMessage!),
            backgroundColor: Colors.red,
          ),
        );
        ref.read(syncNotifierProvider.notifier).clearMessages();
      }
    });

    return Scaffold(
      appBar: AppBar(
        title: const Text('Dashboard'),
        actions: [
          IconButton(
            icon: syncState.isSyncing
                ? const SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(
                        strokeWidth: 2, color: Colors.white),
                  )
                : const Icon(Icons.sync),
            onPressed: syncState.isSyncing
                ? null // Disable button while syncing
                : () {
                    ref.read(syncNotifierProvider.notifier).sync();
                  },
            tooltip: 'Daten synchronisieren',
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () {
              // Handle logout
            },
            tooltip: 'Abmelden',
          ),
        ],
      ),
      body: upcomingMonitoringsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, stack) => Center(child: Text('Fehler: $err')),
        data: (monitorings) => CustomScrollView(
          slivers: [
            // Search Bar Area
            SliverAppBar(
              pinned: true,
              floating: true,
              automaticallyImplyLeading: false,
              backgroundColor: Theme.of(context).scaffoldBackgroundColor,
              title: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8.0),
                child: TextField(
                  decoration: InputDecoration(
                    hintText: 'Mitarbeiter, Betriebsteil suchen...',
                    prefixIcon: const Icon(Icons.search),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12.0),
                      borderSide: BorderSide.none,
                    ),
                    filled: true,
                    fillColor: Theme.of(context).canvasColor,
                    contentPadding: EdgeInsets.zero,
                  ),
                  onChanged: (value) {
                    // TODO: Implement search logic
                  },
                ),
              ),
            ),

            // Action Button for Employee List
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16.0, 16.0, 16.0, 0),
                child: OutlinedButton.icon(
                  onPressed: () {
                    Navigator.of(context).push(
                      MaterialPageRoute(
                          builder: (_) => const EmployeeListPage()),
                    );
                  },
                  icon: const Icon(Icons.people_alt_outlined),
                  label: const Text('Alle Mitarbeiter anzeigen'),
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    textStyle: const TextStyle(fontSize: 16),
                  ),
                ),
              ),
            ),

            // Section Header for Upcoming Monitorings
            const SliverToBoxAdapter(
              child: Padding(
                padding: EdgeInsets.fromLTRB(16.0, 24.0, 16.0, 8.0),
                child: Text(
                  'Anstehende Überwachungen',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
              ),
            ),

            // List of Upcoming Monitorings
            if (monitorings.isEmpty)
              const SliverFillRemaining(
                child: Center(
                  child: Text('Keine anstehenden Überwachungen.'),
                ),
              )
            else
              SliverList(
                  delegate: SliverChildBuilderDelegate(
                (context, index) {
                  final event = monitorings[index];
                  return ListTile(
                    leading: const Icon(Icons.person_search),
                    title: Text('Überwachung: ${event.employeeName}'),
                    subtitle: Text(
                      'Geplant am: ${DateFormat.yMd(Localizations.localeOf(context).languageCode).add_Hm().format(event.plannedDate!)}',
                    ),
                    trailing: const Icon(Icons.chevron_right),
                    /*onTap: () {
                      Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) =>
                              MonitoringEventExecutionPage(event: event),
                        ),
                      );
                    },*/
                  );
                },
                childCount: monitorings.length,
              ))
          ],
        ),
      ),
    );
  }
}
