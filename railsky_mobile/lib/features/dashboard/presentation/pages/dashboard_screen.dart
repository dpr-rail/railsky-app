import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/dashboard_provider.dart';
import '../../../sync/presentation/providers/sync_provider.dart';
import '../../../dashboard/presentation/pages/monitoring_event_execution_page.dart';
import '../../../personnel/presentation/pages/employee_list_page.dart';
import '../../../personnel/presentation/providers/event_planning_provider.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../auth/presentation/providers/auth_provider.dart';

class DashboardScreen extends ConsumerStatefulWidget {
  const DashboardScreen({super.key});

  @override
  ConsumerState<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends ConsumerState<DashboardScreen> {
  String _selectedStatusFilter = 'all'; // 'all', 'allocated', 'scheduled', 'in_progress'

  @override
  Widget build(BuildContext context) {
    print('DashboardScreen: build method called');
    final upcomingMonitoringsAsync = ref.watch(upcomingMonitoringsProvider);
    final syncState = ref.watch(syncNotifierProvider);
    final allocatedEventsAsync = ref.watch(allocatedEventsProvider);
    final scheduledEventsAsync = ref.watch(scheduledEventsProvider);
    final inProgressEventsAsync = ref.watch(inProgressEventsProvider);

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
          Container(
            margin: const EdgeInsets.only(right: 8),
            decoration: BoxDecoration(
              color: Theme.of(context).primaryColor.withOpacity(0.2),
              borderRadius: BorderRadius.circular(8),
            ),
            child: IconButton(
              icon: syncState.isSyncing
                  ? SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Theme.of(context).primaryColor,
                      ),
                    )
                  : Icon(
                      Icons.sync,
                      color: Theme.of(context).primaryColor,
                    ),
              onPressed: syncState.isSyncing
                  ? null // Disable button while syncing
                  : () {
                      ref.read(syncNotifierProvider.notifier).sync();
                    },
              tooltip: 'Daten synchronisieren',
            ),
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () async {
              // Show confirmation dialog
              final confirmed = await showDialog<bool>(
                context: context,
                builder: (context) => AlertDialog(
                  title: const Text('Abmelden'),
                  content: const Text('Möchten Sie sich wirklich abmelden?'),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(false),
                      child: const Text('Abbrechen'),
                    ),
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(true),
                      child: const Text('Abmelden'),
                    ),
                  ],
                ),
              );

              if (confirmed == true && mounted) {
                // Clear auth data (keeps tenant config)
                final secureStorage = ref.read(secureStorageServiceProvider);
                await secureStorage.clearAuthData();

                // Invalidate auth status
                ref.invalidate(authStatusProvider);

                // Navigate back to root (AuthCheckPage will redirect to onboarding)
                if (mounted) {
                  Navigator.of(context).pushNamedAndRemoveUntil(
                    '/',
                    (route) => false,
                  );
                }
              }
            },
            tooltip: 'Abmelden',
          ),
        ],
      ),
      body: CustomScrollView(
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
                    MaterialPageRoute(builder: (_) => const EmployeeListPage()),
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

          // Status Filter Chips
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16.0, 16.0, 16.0, 8.0),
              child: Wrap(
                spacing: 8.0,
                children: [
                  FilterChip(
                    label: const Text('Alle'),
                    selected: _selectedStatusFilter == 'all',
                    onSelected: (selected) {
                      if (selected) setState(() => _selectedStatusFilter = 'all');
                    },
                  ),
                  FilterChip(
                    label: const Text('Zugewiesen'),
                    avatar: allocatedEventsAsync.maybeWhen(
                      data: (events) => events.isNotEmpty
                          ? CircleAvatar(
                              radius: 10,
                              child: Text('${events.length}',
                                  style: const TextStyle(fontSize: 10)))
                          : null,
                      orElse: () => null,
                    ),
                    selected: _selectedStatusFilter == 'allocated',
                    onSelected: (selected) {
                      if (selected) setState(() => _selectedStatusFilter = 'allocated');
                    },
                  ),
                  FilterChip(
                    label: const Text('Geplant'),
                    avatar: scheduledEventsAsync.maybeWhen(
                      data: (events) => events.isNotEmpty
                          ? CircleAvatar(
                              radius: 10,
                              child: Text('${events.length}',
                                  style: const TextStyle(fontSize: 10)))
                          : null,
                      orElse: () => null,
                    ),
                    selected: _selectedStatusFilter == 'scheduled',
                    onSelected: (selected) {
                      if (selected) setState(() => _selectedStatusFilter = 'scheduled');
                    },
                  ),
                  FilterChip(
                    label: const Text('In Bearbeitung'),
                    avatar: inProgressEventsAsync.maybeWhen(
                      data: (events) => events.isNotEmpty
                          ? CircleAvatar(
                              radius: 10,
                              child: Text('${events.length}',
                                  style: const TextStyle(fontSize: 10)))
                          : null,
                      orElse: () => null,
                    ),
                    selected: _selectedStatusFilter == 'in_progress',
                    onSelected: (selected) {
                      if (selected) setState(() => _selectedStatusFilter = 'in_progress');
                    },
                  ),
                ],
              ),
            ),
          ),

          // Events List based on selected filter
          _buildEventsList(),
        ],
      ),
    );
  }

  /// Build events list based on selected status filter
  Widget _buildEventsList() {
    final AsyncValue eventsAsync;

    switch (_selectedStatusFilter) {
      case 'allocated':
        eventsAsync = ref.watch(allocatedEventsProvider);
        break;
      case 'scheduled':
        eventsAsync = ref.watch(scheduledEventsProvider);
        break;
      case 'in_progress':
        eventsAsync = ref.watch(inProgressEventsProvider);
        break;
      default: // 'all'
        eventsAsync = ref.watch(upcomingMonitoringsProvider);
    }

    return eventsAsync.when(
      loading: () => const SliverFillRemaining(
        child: Center(child: CircularProgressIndicator()),
      ),
      error: (err, stack) => SliverFillRemaining(
        child: Center(child: Text('Fehler: $err')),
      ),
      data: (events) {
        if (events.isEmpty) {
          return const SliverFillRemaining(
            child: Center(
              child: Text('Keine Events gefunden.'),
            ),
          );
        }

        return SliverList(
          delegate: SliverChildBuilderDelegate(
            (context, index) {
              final event = events[index];
              return _buildEventCard(context, event);
            },
            childCount: events.length,
          ),
        );
      },
    );
  }

  /// Build event card with quick-schedule option for allocated events
  Widget _buildEventCard(BuildContext context, event) {
    final isAllocated = event.status.toLowerCase() == 'allocated';
    final isScheduled = event.status.toLowerCase() == 'scheduled';
    final isInProgress = event.status.toLowerCase() == 'in_progress';

    // Debug: Print event status
    print('Event ${event.executionId}: status="${event.status}" (allocated=$isAllocated, scheduled=$isScheduled, inProgress=$isInProgress)');

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      child: ListTile(
        leading: Icon(
          isAllocated
              ? Icons.assignment
              : isScheduled
                  ? Icons.schedule
                  : Icons.play_circle_outline,
          color: isAllocated
              ? Colors.blue
              : isScheduled
                  ? Colors.orange
                  : Colors.green,
        ),
        title: Text(
          event.employeeName ?? 'Unbekannter Mitarbeiter',
          style: const TextStyle(fontWeight: FontWeight.w600),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(event.name ?? 'Überwachungsevent'),
            if (event.plannedDate != null)
              Text(
                'Geplant: ${DateFormat.yMd(Localizations.localeOf(context).languageCode).add_Hm().format(event.plannedDate!)}',
                style: const TextStyle(fontSize: 12),
              ),
            if (event.dueDate != null)
              Text(
                'Fällig: ${DateFormat.yMd().format(event.dueDate!)}',
                style: const TextStyle(fontSize: 12, color: Colors.red),
              ),
          ],
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (isAllocated)
              IconButton(
                icon: const Icon(Icons.calendar_today, color: Colors.blue),
                onPressed: () => _showQuickScheduleDialog(context, event),
                tooltip: 'Jetzt planen',
              ),
            if (isScheduled)
              IconButton(
                icon: const Icon(Icons.delete_outline, color: Colors.red),
                onPressed: () => _showUnscheduleDialog(context, event),
                tooltip: 'Planung löschen',
              ),
            if (!isAllocated && !isScheduled)
              const Icon(Icons.chevron_right),
          ],
        ),
        onTap: () {
          Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => MonitoringEventExecutionPage(execution: event),
            ),
          );
        },
      ),
    );
  }

  /// Show quick schedule dialog for allocated events
  void _showQuickScheduleDialog(BuildContext context, event) {
    DateTime selectedDate = DateTime.now();
    TimeOfDay selectedTime = TimeOfDay.now();
    final notesController = TextEditingController();
    int? selectedExecutorId;

    showDialog(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setState) => AlertDialog(
          title: const Text('Event planen'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('${event.employeeName} - ${event.name ?? "Überwachung"}'),
                const SizedBox(height: 16),
                ListTile(
                  leading: const Icon(Icons.calendar_today),
                  title: Text(DateFormat.yMd().format(selectedDate)),
                  onTap: () async {
                    final date = await showDatePicker(
                      context: context,
                      initialDate: selectedDate,
                      firstDate: DateTime.now(),
                      lastDate: DateTime.now().add(const Duration(days: 365)),
                    );
                    if (date != null) {
                      setState(() => selectedDate = date);
                    }
                  },
                ),
                ListTile(
                  leading: const Icon(Icons.access_time),
                  title: Text(selectedTime.format(context)),
                  onTap: () async {
                    final time = await showTimePicker(
                      context: context,
                      initialTime: selectedTime,
                    );
                    if (time != null) {
                      setState(() => selectedTime = time);
                    }
                  },
                ),
                const SizedBox(height: 16),
                // Executor selection
                Consumer(
                  builder: (context, ref, _) {
                    final executorsAsync = ref.watch(
                      suitableExecutorsProvider(event.executionId),
                    );

                    return executorsAsync.when(
                      data: (executors) {
                        if (executors.isEmpty) {
                          return const SizedBox.shrink();
                        }
                        return DropdownButtonFormField<int>(
                          decoration: const InputDecoration(
                            labelText: 'Durchführender',
                            prefixIcon: Icon(Icons.person),
                          ),
                          value: selectedExecutorId,
                          items: executors.map((executor) {
                            return DropdownMenuItem(
                              value: executor.employeeId,
                              child: Text('${executor.lastName}, ${executor.firstName}'),
                            );
                          }).toList(),
                          onChanged: (value) {
                            setState(() => selectedExecutorId = value);
                          },
                        );
                      },
                      loading: () => const CircularProgressIndicator(),
                      error: (_, __) => const SizedBox.shrink(),
                    );
                  },
                ),
                const SizedBox(height: 16),
                // Notes field
                TextField(
                  controller: notesController,
                  decoration: const InputDecoration(
                    labelText: 'Notizen',
                    prefixIcon: Icon(Icons.notes),
                    hintText: 'Optional',
                  ),
                  maxLines: 3,
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('Abbrechen'),
            ),
            ElevatedButton(
              onPressed: () async {
                final plannedDate = DateTime(
                  selectedDate.year,
                  selectedDate.month,
                  selectedDate.day,
                  selectedTime.hour,
                  selectedTime.minute,
                );

                try {
                  // Use event planning provider instead of local-only dashboard action
                  await ref
                      .read(eventPlanningActionsProvider.notifier)
                      .scheduleEvent(
                        executionId: event.executionId,
                        plannedDate: plannedDate,
                        executorEmployeeId: selectedExecutorId,
                        notes: notesController.text.isNotEmpty ? notesController.text : null,
                      );

                  if (context.mounted) {
                    Navigator.of(context).pop();
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text('Event erfolgreich geplant'),
                        backgroundColor: Colors.green,
                      ),
                    );
                  }
                } catch (e) {
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('Fehler: $e'),
                        backgroundColor: Colors.red,
                      ),
                    );
                  }
                }
              },
              child: const Text('Planen'),
            ),
          ],
        ),
      ),
    );
  }

  /// Show confirmation dialog to unschedule a scheduled event
  void _showUnscheduleDialog(BuildContext context, event) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Planung löschen'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Möchten Sie die Planung für dieses Event wirklich löschen?'),
            const SizedBox(height: 16),
            Text(
              '${event.employeeName} - ${event.name ?? "Überwachung"}',
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
            if (event.plannedDate != null) ...[
              const SizedBox(height: 8),
              Text(
                'Geplant: ${DateFormat.yMd().add_Hm().format(event.plannedDate!)}',
                style: const TextStyle(fontSize: 12),
              ),
            ],
            const SizedBox(height: 16),
            const Text(
              'Das Event wird zurück auf "Zugewiesen" gesetzt.',
              style: TextStyle(fontSize: 12, fontStyle: FontStyle.italic),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Abbrechen'),
          ),
          ElevatedButton(
            onPressed: () async {
              try {
                await ref
                    .read(eventPlanningActionsProvider.notifier)
                    .unscheduleEvent(event.executionId);

                if (context.mounted) {
                  Navigator.of(context).pop();
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('Planung erfolgreich gelöscht'),
                      backgroundColor: Colors.green,
                    ),
                  );
                }
              } catch (e) {
                if (context.mounted) {
                  Navigator.of(context).pop();
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text('Fehler: $e'),
                      backgroundColor: Colors.red,
                    ),
                  );
                }
              }
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
            ),
            child: const Text('Löschen'),
          ),
        ],
      ),
    );
  }
}
