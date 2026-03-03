import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/dashboard_provider.dart';
import '../../../sync/presentation/providers/sync_provider.dart';
import '../../../sync/presentation/widgets/sync_conflict_banner.dart';
import '../../../dashboard/presentation/pages/monitoring_event_execution_page.dart';
import '../../../personnel/presentation/pages/employee_list_page.dart';
import '../../../personnel/presentation/providers/event_planning_provider.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../../core/utils/icon_mapper.dart';
import '../../../auth/presentation/providers/auth_provider.dart';
import '../../../modules/presentation/providers/module_provider.dart';
import '../../../modules/presentation/pages/module_selector_screen.dart';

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
        title: Consumer(
          builder: (context, ref, _) {
            final moduleState = ref.watch(moduleNotifierProvider);
            final currentModule = moduleState.currentModule;
            return Text(currentModule?.name ?? 'Dashboard');
          },
        ),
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
      drawer: _buildDrawer(context, ref),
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

          // Sync Conflict Banner (appears when there are conflicts)
          const SliverToBoxAdapter(
            child: SyncConflictBanner(),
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

          // Bottom padding for Android navigation bar
          SliverToBoxAdapter(
            child: Builder(
              builder: (context) {
                final bottomPadding = MediaQuery.of(context).padding.bottom;
                final bottomViewInsets = MediaQuery.of(context).viewInsets.bottom;
                final totalBottom = bottomPadding + bottomViewInsets + 80.0; // Extra 80px for navigation bar
                print('📱 Bottom padding: $bottomPadding, viewInsets: $bottomViewInsets, total: $totalBottom');
                return SizedBox(height: totalBottom);
              },
            ),
          ),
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
    final status = event.status.toLowerCase();
    final isAllocated = status == 'allocated';
    final isScheduled = status == 'scheduled';
    final isInProgress = status == 'in_progress';
    final isCompleted = status == 'completed';
    final isCancelled = status == 'cancelled';

    // Debug: Print event status
    print('Event ${event.executionId}: status="$status" (allocated=$isAllocated, scheduled=$isScheduled, inProgress=$isInProgress, completed=$isCompleted)');

    // Define colors based on status (matching Web App Gantt Chart)
    Color statusColor;
    Color backgroundColor;
    IconData iconData;

    if (isCompleted) {
      statusColor = const Color(0xFF22c55e); // Green (#22c55e / bg-green-500)
      backgroundColor = const Color(0xFFdcfce7); // Light green (#dcfce7 / bg-green-100)
      iconData = Icons.check_circle;
    } else if (isCancelled) {
      statusColor = const Color(0xFFef4444); // Red (#ef4444 / bg-red-500)
      backgroundColor = const Color(0xFFfee2e2); // Light red (#fee2e2 / bg-red-100)
      iconData = Icons.cancel;
    } else if (isInProgress) {
      statusColor = const Color(0xFFeab308); // Yellow (#eab308 / bg-yellow-500)
      backgroundColor = const Color(0xFFfef9c3); // Light yellow (#fef9c3 / bg-yellow-100)
      iconData = Icons.play_circle_outline;
    } else if (isScheduled) {
      statusColor = const Color(0xFFf97316); // Orange (#f97316 / bg-orange-500)
      backgroundColor = const Color(0xFFffedd5); // Light orange (#ffedd5 / bg-orange-100)
      iconData = Icons.schedule;
    } else { // allocated or default
      statusColor = const Color(0xFF3b82f6); // Blue (#3b82f6 / bg-blue-500)
      backgroundColor = const Color(0xFFdbeafe); // Light blue (#dbeafe / bg-blue-100)
      iconData = Icons.assignment;
    }

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      color: backgroundColor,
      child: ListTile(
        leading: Icon(
          event.eventTypeIcon != null
            ? IconMapper.getIcon(event.eventTypeIcon)
            : iconData,
          color: statusColor,
          size: 28,
        ),
        title: Text(
          event.employeeName ?? 'Unbekannter Mitarbeiter',
          style: const TextStyle(fontWeight: FontWeight.w600),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(event.name ?? 'Überwachungsevent')),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor.withOpacity(0.2),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: statusColor, width: 1),
                  ),
                  child: Text(
                    _getStatusLabel(status),
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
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
            // Show executor if assigned
            if (event.executorEmployeeId != null && event.executorEmployeeName != null)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Row(
                  children: [
                    Icon(Icons.person_outline, size: 14, color: Colors.grey.shade600),
                    const SizedBox(width: 4),
                    Text(
                      'Durchführender: ${event.executorEmployeeName}',
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                    ),
                  ],
                ),
              ),
          ],
        ),
        trailing: Consumer(
          builder: (context, ref, _) {
            return FutureBuilder<bool>(
              future: _canUserExecuteEvent(event),
              builder: (context, snapshot) {
                final canExecute = snapshot.data ?? false;

                return Row(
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
                    // Show play button if user can execute (allocated, scheduled or in_progress)
                    if ((isAllocated || isScheduled || isInProgress) && canExecute)
                      IconButton(
                        icon: Icon(
                          Icons.play_circle_filled,
                          color: Colors.green.shade600,
                        ),
                        onPressed: () => _navigateToExecution(context, event),
                        tooltip: 'Event durchführen',
                      ),
                    if (!isAllocated && !isScheduled && !isInProgress && !canExecute)
                      const Icon(Icons.chevron_right),
                  ],
                );
              },
            );
          },
        ),
        // onTap removed - only Play button should navigate to execution
      ),
    );
  }

  /// Get localized status label
  String _getStatusLabel(String status) {
    switch (status) {
      case 'completed':
        return 'Abgeschlossen';
      case 'in_progress':
        return 'In Bearbeitung';
      case 'scheduled':
        return 'Geplant';
      case 'allocated':
        return 'Zugeteilt';
      case 'cancelled':
        return 'Storniert';
      default:
        return status.toUpperCase();
    }
  }

  /// Check if current user can execute an event
  Future<bool> _canUserExecuteEvent(event) async {
    try {
      final secureStorage = ref.read(secureStorageServiceProvider);
      final user = await secureStorage.getUser();
      final currentEmployeeId = user?['employee_id'] as int?;

      if (currentEmployeeId == null) return false;

      // User cannot monitor themselves
      if (event.employeeId == currentEmployeeId) return false;

      final executorId = event.executorEmployeeId;
      // Can execute if no executor assigned OR if user is the assigned executor
      return executorId == null || executorId == currentEmployeeId;
    } catch (e) {
      print('Error checking execution permission: $e');
      return false;
    }
  }

  /// Navigate to event execution page with permission check
  void _navigateToExecution(BuildContext context, event) async {
    final canExecute = await _canUserExecuteEvent(event);

    if (!canExecute) {
      if (context.mounted) {
        showDialog(
          context: context,
          builder: (context) => AlertDialog(
            title: const Text('Keine Berechtigung'),
            content: Text(
              'Dieses Event ist einem anderen Durchführenden zugewiesen.\n\n'
              'Zugewiesener Durchführender: ${event.executorEmployeeName ?? "Unbekannt"}',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
      }
      return;
    }

    if (context.mounted) {
      Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => MonitoringEventExecutionPage(execution: event),
        ),
      );
    }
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
                        // Always show the dropdown
                        return DropdownButtonFormField<int>(
                          decoration: InputDecoration(
                            labelText: 'Durchführender',
                            prefixIcon: const Icon(Icons.person),
                            helperText: executors.isEmpty
                                ? 'Wird später zugewiesen'
                                : 'Optional',
                          ),
                          value: selectedExecutorId,
                          isExpanded: true, // Important: Allow text to wrap/fit properly
                          items: [
                            // Always have "Noch nicht zugewiesen" as first option
                            const DropdownMenuItem(
                              value: null,
                              child: Text(
                                'Noch offen',
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            // Add available executors if any
                            ...executors.map((executor) {
                              return DropdownMenuItem(
                                value: executor.employeeId,
                                child: Text(
                                  '${executor.lastName}, ${executor.firstName}',
                                  overflow: TextOverflow.ellipsis,
                                ),
                              );
                            }),
                          ],
                          onChanged: (value) {
                            setState(() => selectedExecutorId = value);
                          },
                        );
                      },
                      loading: () => const LinearProgressIndicator(),
                      error: (error, _) => Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Durchführender konnte nicht geladen werden',
                            style: TextStyle(color: Colors.orange.shade700, fontSize: 12),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Sie können die Planung trotzdem durchführen. Der Durchführende wird später zugewiesen.',
                            style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                          ),
                        ],
                      ),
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

  /// Build drawer menu for module switching
  Widget _buildDrawer(BuildContext context, WidgetRef ref) {
    final moduleState = ref.watch(moduleNotifierProvider);
    final currentModule = moduleState.currentModule;
    final availableModules = moduleState.availableModules;

    return Drawer(
      child: SafeArea(
        child: Column(
          children: [
            // Header
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(24.0),
              color: Theme.of(context).primaryColor,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.apps,
                    size: 48,
                    color: Colors.white,
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'RailSky Mobile',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  if (currentModule != null)
                    Text(
                      currentModule.name,
                      style: const TextStyle(
                        color: Colors.white70,
                        fontSize: 14,
                      ),
                    ),
                ],
              ),
            ),

            // Module list
            if (availableModules.length > 1) ...[
              const Padding(
                padding: EdgeInsets.all(16.0),
                child: Row(
                  children: [
                    Icon(Icons.widgets, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Module wechseln',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              ...availableModules.map((module) {
                final isActive = module == currentModule;

                IconData icon;
                switch (module) {
                  case AppModule.personnel:
                    icon = Icons.people;
                    break;
                  case AppModule.infrastructure:
                    icon = Icons.train;
                    break;
                }

                return ListTile(
                  leading: Icon(
                    icon,
                    color: isActive ? Theme.of(context).primaryColor : null,
                  ),
                  title: Text(
                    module.name,
                    style: TextStyle(
                      fontWeight: isActive ? FontWeight.w600 : FontWeight.normal,
                      color: isActive ? Theme.of(context).primaryColor : null,
                    ),
                  ),
                  subtitle: Text(module.description),
                  trailing: isActive
                      ? Icon(
                          Icons.check_circle,
                          color: Theme.of(context).primaryColor,
                        )
                      : null,
                  selected: isActive,
                  onTap: isActive
                      ? null
                      : () async {
                          await ref.read(moduleNotifierProvider.notifier).switchModule(module);
                          if (context.mounted) {
                            Navigator.of(context).pop(); // Close drawer
                            // Navigate to dashboard (reload)
                            Navigator.of(context).pushReplacement(
                              MaterialPageRoute(
                                builder: (_) => const DashboardScreen(),
                              ),
                            );
                          }
                        },
                );
              }),
            ],

            const Spacer(),

            // Footer
            const Divider(),
            ListTile(
              leading: const Icon(Icons.info_outline),
              title: const Text('App-Version'),
              subtitle: const Text('1.0.0'),
            ),
          ],
        ),
      ),
    );
  }
}
