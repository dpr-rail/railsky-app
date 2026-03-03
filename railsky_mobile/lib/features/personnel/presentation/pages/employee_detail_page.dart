import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../../../core/storage/isar_service.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../../core/utils/icon_mapper.dart';
import '../../data/models/employee_model.dart';
import '../../data/models/employee_function_assignment_model.dart';
import '../../data/models/employee_qualification_model.dart';
import '../../data/models/medical_examination_model.dart';
import '../../data/models/security_event_model.dart';
import '../../data/models/security_event_involved_person_model.dart';
import '../../data/models/employee_suspension_model.dart';
import '../../data/models/employee_action_plan_model.dart';
import '../../data/models/employee_action_plan_task_model.dart';
import '../../data/models/additional_certificate_model.dart';
import '../providers/employee_details_provider.dart';
import '../providers/event_planning_provider.dart';
import '../../../dashboard/presentation/pages/monitoring_event_execution_page.dart';

class EmployeeDetailPage extends ConsumerWidget {
  final EmployeeModel employee;

  const EmployeeDetailPage({super.key, required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // According to the spec, the employee detail view should be a tabbed view.
    return DefaultTabController(
      length: 10, // Number of tabs - matching Laravel app
      child: Scaffold(
        appBar: AppBar(
          title: Text(employee.fullName),
          bottom: const TabBar(
            isScrollable: true,
            tabs: [
              Tab(icon: Icon(Icons.person), text: 'Info'),
              Tab(icon: Icon(Icons.assessment), text: 'Monitor'),
              Tab(icon: Icon(Icons.work), text: 'Funktionen'),
              Tab(icon: Icon(Icons.school), text: 'Quali.'),
              Tab(icon: Icon(Icons.local_hospital), text: 'Medizin'),
              Tab(icon: Icon(Icons.language), text: 'Sprachen'),
              Tab(icon: Icon(Icons.warning), text: 'Events'),
              Tab(icon: Icon(Icons.block), text: 'Sperren'),
              Tab(icon: Icon(Icons.checklist), text: 'Aktionen'),
              Tab(icon: Icon(Icons.badge), text: 'Zert.'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            // 1. Info Tab
            _GeneralDetailsTab(employee: employee),

            // 2. Monitorings Tab
            _MonitoringsTab(employee: employee),

            // 3. Roles/Functions Tab
            _FunctionAssignmentsTab(employee: employee),

            // 4. Qualifications Tab
            _QualificationsTab(employee: employee),

            // 5. Medical Examinations Tab
            _MedicalExaminationsTab(employee: employee),

            // 6. Language Skills Tab
            _LanguageSkillsTab(employee: employee),

            // 7. Security Events Tab
            _SecurityEventsTab(employee: employee),

            // 8. Suspensions/Blocks Tab
            _SuspensionsTab(employee: employee),

            // 9. Action Plans Tab
            _ActionPlansTab(employee: employee),

            // 10. Certificates & Driving Licenses Tab
            _CertificatesTab(employee: employee),
          ],
        ),
      ),
    );
  }
}

/// Tab for general employee details.
class _GeneralDetailsTab extends StatelessWidget {
  final EmployeeModel employee;

  const _GeneralDetailsTab({required this.employee});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16.0),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundImage: employee.photoBase64 != null
                      ? MemoryImage(_decodeBase64Image(employee.photoBase64!))
                      : null,
                  child: employee.photoBase64 == null
                      ? Text(
                          employee.initials,
                          style: const TextStyle(fontSize: 32),
                        )
                      : null,
                ),
                const SizedBox(height: 16),
                Text(
                  employee.fullName,
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 4),
                Text(
                  'PNr: ${employee.personnelNumber}',
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        _buildDetailRow(
          context,
          icon: Icons.email_outlined,
          label: 'E-Mail',
          value: employee.email ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.phone_outlined,
          label: 'Telefon',
          value: employee.phone ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.cake_outlined,
          label: 'Geburtsdatum',
          value: employee.birthDate != null
              ? DateFormat('dd.MM.yyyy').format(DateTime.parse(employee.birthDate!))
              : 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.flag_outlined,
          label: 'Nationalität',
          value: employee.nationality ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.business_center_outlined,
          label: 'Betriebsteil',
          value: employee.operatingUnitName ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.location_on_outlined,
          label: 'Einsatzstelle',
          value: employee.divisionName ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.work_outline,
          label: 'Beschäftigungsstatus',
          value: employee.employmentStatus,
        ),
        _buildDetailRow(
          context,
          icon: Icons.calendar_today_outlined,
          label: 'Eintrittsdatum',
          value: employee.employmentStartDate != null
              ? DateFormat('dd.MM.yyyy').format(DateTime.parse(employee.employmentStartDate!))
              : 'N/A',
        ),
      ],
    );
  }

  Widget _buildDetailRow(
    BuildContext context, {
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8.0),
      child: Row(
        children: [
          Icon(icon, color: Theme.of(context).colorScheme.primary, size: 20),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: Theme.of(context).textTheme.bodySmall),
                Text(value, style: Theme.of(context).textTheme.bodyLarge),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Tab for function assignments (roles)
class _FunctionAssignmentsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _FunctionAssignmentsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final functionsAsync = ref.watch(employeeFunctionAssignmentsProvider(employee.employeeId));

    return functionsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (functions) {
        if (functions.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.work, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Funktionszuweisungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: functions.length,
          itemBuilder: (context, index) {
            final function = functions[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: function.isActive
                      ? Colors.green
                      : Colors.grey,
                  child: const Icon(Icons.work, color: Colors.white),
                ),
                title: Text(function.functionName ?? 'Unbekannte Funktion'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (function.assignedAt != null)
                      Text(
                        'Zugewiesen: ${DateFormat('dd.MM.yyyy').format(function.assignedAt!)}',
                      ),
                    if (function.validUntil != null)
                      Text(
                        'Gültig bis: ${DateFormat('dd.MM.yyyy').format(function.validUntil!)}',
                      ),
                  ],
                ),
                trailing: function.isActive
                    ? const Chip(
                        label: Text('Aktiv'),
                        backgroundColor: Colors.green,
                        labelStyle: TextStyle(color: Colors.white),
                      )
                    : const Chip(
                        label: Text('Inaktiv'),
                        backgroundColor: Colors.grey,
                      ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for qualifications
class _QualificationsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _QualificationsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final qualificationsAsync = ref.watch(employeeQualificationsProvider(employee.employeeId));

    return qualificationsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (qualifications) {
        if (qualifications.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.school, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Qualifikationen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: qualifications.length,
          itemBuilder: (context, index) {
            final qual = qualifications[index];
            final isExpired = qual.isExpired;
            final isActive = qual.isActive;

            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: isExpired
                      ? Colors.red
                      : isActive
                          ? Colors.green
                          : Colors.orange,
                  child: const Icon(Icons.school, color: Colors.white),
                ),
                title: Text(qual.qualificationTypeName ?? 'Qualifikation'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (qual.certificateNumber != null)
                      Text('Zert.-Nr.: ${qual.certificateNumber}'),
                    if (qual.issueDate != null)
                      Text(
                        'Ausgestellt: ${DateFormat('dd.MM.yyyy').format(qual.issueDate!)}',
                      ),
                    if (qual.expiryDate != null)
                      Text(
                        'Läuft ab: ${DateFormat('dd.MM.yyyy').format(qual.expiryDate!)}',
                        style: TextStyle(
                          color: isExpired ? Colors.red : null,
                          fontWeight: isExpired ? FontWeight.bold : null,
                        ),
                      ),
                    if (qual.lastRefresherDate != null)
                      Text(
                        'Auffrischung: ${DateFormat('dd.MM.yyyy').format(qual.lastRefresherDate!)}',
                      ),
                  ],
                ),
                trailing: isExpired
                    ? const Chip(
                        label: Text('Abgelaufen'),
                        backgroundColor: Colors.red,
                        labelStyle: TextStyle(color: Colors.white),
                      )
                    : isActive
                        ? const Chip(
                            label: Text('Gültig'),
                            backgroundColor: Colors.green,
                            labelStyle: TextStyle(color: Colors.white),
                          )
                        : null,
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for medical examinations
class _MedicalExaminationsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _MedicalExaminationsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final medicalExamsAsync = ref.watch(employeeMedicalExaminationsProvider(employee.employeeId));

    return medicalExamsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (exams) {
        if (exams.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.local_hospital, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine medizinischen Untersuchungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: exams.length,
          itemBuilder: (context, index) {
            final exam = exams[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.blue,
                  child: Icon(Icons.local_hospital, color: Colors.white),
                ),
                title: Text(exam.examinationTypeName ?? 'Med. Untersuchung'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (exam.examinationDate != null)
                      Text(
                        'Datum: ${DateFormat('dd.MM.yyyy').format(exam.examinationDate!)}',
                      ),
                    if (exam.expiryDate != null)
                      Text(
                        'Gültig bis: ${DateFormat('dd.MM.yyyy').format(exam.expiryDate!)}',
                        style: TextStyle(
                          color: exam.expiryDate!.isBefore(DateTime.now())
                              ? Colors.red
                              : exam.expiryDate!.isBefore(DateTime.now().add(const Duration(days: 90)))
                                  ? Colors.orange
                                  : Colors.green,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    if (exam.nextExaminationDate != null)
                      Text(
                        'Nächste: ${DateFormat('dd.MM.yyyy').format(exam.nextExaminationDate!)}',
                      ),
                    if (exam.result != null) Text('Ergebnis: ${exam.result}'),
                  ],
                ),
                onTap: () => _showMedicalExaminationDetails(context, exam),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for language skills
class _LanguageSkillsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _LanguageSkillsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final languageSkillsAsync = ref.watch(employeeLanguageSkillsProvider(employee.employeeId));

    return languageSkillsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (skills) {
        if (skills.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.language, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sprachkenntnisse erfasst',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: skills.length,
          itemBuilder: (context, index) {
            final skill = skills[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.purple,
                  child: Icon(Icons.language, color: Colors.white),
                ),
                title: Text(skill.languageName ?? 'Sprache'),
                subtitle: Text('Niveau: ${skill.proficiencyLevel ?? "N/A"}'),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for monitorings
class _MonitoringsTab extends ConsumerStatefulWidget {
  final EmployeeModel employee;

  const _MonitoringsTab({required this.employee});

  @override
  ConsumerState<_MonitoringsTab> createState() => _MonitoringsTabState();
}

class _MonitoringsTabState extends ConsumerState<_MonitoringsTab> {
  @override
  Widget build(BuildContext context) {
    final monitoringsAsync = ref.watch(employeeMonitoringEventsProvider(widget.employee.employeeId));

    return monitoringsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (events) {
        if (events.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.assessment, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Überwachungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: events.length,
          itemBuilder: (context, index) {
            final event = events[index];
            return _buildEventCard(context, event);
          },
        );
      },
    );
  }

  /// Build event card with status colors matching dashboard design
  Widget _buildEventCard(BuildContext context, event) {
    final status = event.status?.toLowerCase() ?? '';
    final isAllocated = status == 'allocated';
    final isScheduled = status == 'scheduled';
    final isInProgress = status == 'in_progress';
    final isCompleted = status == 'completed';
    final isCancelled = status == 'cancelled';

    // Define colors based on status (matching Web App Gantt Chart and Dashboard)
    Color statusColor;
    Color backgroundColor;
    IconData iconData;

    if (isCompleted) {
      statusColor = const Color(0xFF22c55e); // Green
      backgroundColor = const Color(0xFFdcfce7); // Light green
      iconData = Icons.check_circle;
    } else if (isCancelled) {
      statusColor = const Color(0xFFef4444); // Red
      backgroundColor = const Color(0xFFfee2e2); // Light red
      iconData = Icons.cancel;
    } else if (isInProgress) {
      statusColor = const Color(0xFFeab308); // Yellow
      backgroundColor = const Color(0xFFfef9c3); // Light yellow
      iconData = Icons.play_circle_outline;
    } else if (isScheduled) {
      statusColor = const Color(0xFFf97316); // Orange
      backgroundColor = const Color(0xFFffedd5); // Light orange
      iconData = Icons.schedule;
    } else { // allocated or default
      statusColor = const Color(0xFF3b82f6); // Blue
      backgroundColor = const Color(0xFFdbeafe); // Light blue
      iconData = Icons.assignment;
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 12.0),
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
          event.name ?? 'Überwachung',
          style: const TextStyle(fontWeight: FontWeight.w600),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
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
                ),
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
        trailing: FutureBuilder<bool>(
          future: _canUserExecuteEvent(event),
          builder: (context, snapshot) {
            final canExecute = snapshot.data ?? false;

            return Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (isAllocated)
                  IconButton(
                    icon: const Icon(Icons.calendar_today, color: Colors.blue),
                    onPressed: () => _showQuickScheduleDialog(context, ref, event),
                    tooltip: 'Jetzt planen',
                  ),
                if (isScheduled)
                  IconButton(
                    icon: const Icon(Icons.delete_outline, color: Colors.red),
                    onPressed: () => _showUnscheduleDialog(context, ref, event),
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
                // Show view button for completed events
                if (isCompleted)
                  IconButton(
                    icon: const Icon(
                      Icons.visibility,
                      color: Colors.grey,
                    ),
                    onPressed: () => _navigateToExecution(context, event),
                    tooltip: 'Details anzeigen',
                  ),
                if (!isAllocated && !isScheduled && !isInProgress && !canExecute && !isCompleted)
                  const Icon(Icons.chevron_right),
              ],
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

  /// Show quick schedule dialog for allocated events (similar to dashboard)
  void _showQuickScheduleDialog(BuildContext context, WidgetRef ref, event) {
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
                Text('${widget.employee.fullName} - ${event.name ?? "Überwachung"}'),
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
                          initialValue: selectedExecutorId,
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
                  await ref
                      .read(eventPlanningActionsProvider.notifier)
                      .scheduleEvent(
                        executionId: event.executionId,
                        plannedDate: plannedDate,
                        executorEmployeeId: selectedExecutorId,
                        notes: notesController.text.isNotEmpty ? notesController.text : null,
                      );

                  // Invalidate the employee monitoring events provider to refresh the list
                  ref.invalidate(employeeMonitoringEventsProvider(widget.employee.employeeId));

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

  /// Show unschedule confirmation dialog for scheduled events
  void _showUnscheduleDialog(BuildContext context, WidgetRef ref, event) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Planung aufheben'),
        content: Text(
          'Möchten Sie die Planung für "${event.name ?? 'Überwachung'}" wirklich aufheben?\n\n'
          'Das Event wird wieder in den Status "Zugewiesen" versetzt.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Abbrechen'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              try {
                await ref
                    .read(eventPlanningActionsProvider.notifier)
                    .unscheduleEvent(event.executionId);

                // Invalidate the employee monitoring events provider to refresh the list
                ref.invalidate(employeeMonitoringEventsProvider(widget.employee.employeeId));

                if (context.mounted) {
                  Navigator.of(context).pop();
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('Planung erfolgreich aufgehoben'),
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
            child: const Text('Aufheben'),
          ),
        ],
      ),
    );
  }
}

// SecurityEventsTab follows...

/// Tab for security events
class _SecurityEventsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _SecurityEventsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final securityEventsAsync = ref.watch(employeeSecurityEventsProvider(employee.employeeId));

    return securityEventsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (events) {
        if (events.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.warning, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sicherheitsereignisse',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        // Get involved persons for this employee
        final involvementsAsync = ref.watch(employeeSecurityEventInvolvementsProvider(employee.employeeId));

        return involvementsAsync.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (err, stack) => const Center(child: Text('Fehler beim Laden der Beteiligungen')),
          data: (involvements) {
            // Group events by responsibility
            final responsible = <SecurityEventModel>[];
            final notResponsible = <SecurityEventModel>[];

            for (final event in events) {
              final involvement = involvements.firstWhere(
                (ip) => ip.securityEventId == event.eventId,
                orElse: () => SecurityEventInvolvedPersonModel()..responsibilityLevel = 'unknown',
              );

              if (involvement.hasResponsibility) {
                responsible.add(event);
              } else {
                notResponsible.add(event);
              }
            }

            // Sort by date descending
            responsible.sort((a, b) => (b.eventDate ?? DateTime(1900)).compareTo(a.eventDate ?? DateTime(1900)));
            notResponsible.sort((a, b) => (b.eventDate ?? DateTime(1900)).compareTo(a.eventDate ?? DateTime(1900)));

            return ListView(
              padding: const EdgeInsets.all(16.0),
              children: [
                if (responsible.isNotEmpty) ...[
                  const Text(
                    '⚠️ (Teilweise) Verantwortlich',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.red),
                  ),
                  const SizedBox(height: 8),
                  ...responsible.map((event) => _buildEventCard(context, ref, event, involvements)),
                  const SizedBox(height: 24),
                ],
                if (notResponsible.isNotEmpty) ...[
                  const Text(
                    'ℹ️ Nicht verantwortlich',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 8),
                  ...notResponsible.map((event) => _buildEventCard(context, ref, event, involvements)),
                ],
              ],
            );
          },
        );
      },
    );
  }

  Widget _buildEventCard(
    BuildContext context,
    WidgetRef ref,
    SecurityEventModel event,
    List<SecurityEventInvolvedPersonModel> involvements,
  ) {
    final involvement = involvements.firstWhere(
      (ip) => ip.securityEventId == event.eventId,
      orElse: () => SecurityEventInvolvedPersonModel()..responsibilityLevel = 'unknown',
    );

    return Card(
      margin: const EdgeInsets.only(bottom: 12.0),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: involvement.hasResponsibility ? Colors.red : Colors.orange,
          child: const Icon(Icons.warning, color: Colors.white),
        ),
        title: Text(event.title),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (event.eventTypeName != null)
              Text('Typ: ${event.eventTypeName}', style: const TextStyle(fontWeight: FontWeight.w500)),
            if (event.eventDate != null)
              Text('Datum: ${DateFormat('dd.MM.yyyy').format(event.eventDate!)}'),
            Text('Rolle: ${involvement.responsibilityDisplayText}'),
          ],
        ),
        onTap: () => _showEventDetails(context, event, involvement),
      ),
    );
  }

  void _showEventDetails(
    BuildContext context,
    SecurityEventModel event,
    SecurityEventInvolvedPersonModel involvement,
  ) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(event.title),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              _buildDetailRow('Ereignisnummer:', event.eventNumber),
              if (event.eventDate != null)
                _buildDetailRow('Datum:', DateFormat('dd.MM.yyyy').format(event.eventDate!)),
              if (event.eventTypeName != null)
                _buildDetailRow('Typ:', event.eventTypeName!),
              if (event.severityLevelName != null)
                _buildDetailRow('Schweregrad:', event.severityLevelName!),
              if (event.location != null)
                _buildDetailRow('Ort:', event.location!),
              const Divider(),
              const Text('Beteiligung:', style: TextStyle(fontWeight: FontWeight.bold)),
              _buildDetailRow('Verantwortung:', involvement.responsibilityDisplayText),
              _buildDetailRow('Art der Beteiligung:', involvement.involvementTypeDisplayText),
              if (involvement.roleDescription != null)
                _buildDetailRow('Rollenbeschreibung:', involvement.roleDescription!),
              if (event.description != null) ...[
                const Divider(),
                const Text('Beschreibung:', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                Text(event.description!),
              ],
              if (event.immediateActionsTaken != null) ...[
                const Divider(),
                const Text('Sofortmaßnahmen:', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                Text(event.immediateActionsTaken!),
              ],
              if (involvement.statement != null) ...[
                const Divider(),
                const Text('Aussage:', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                Text(involvement.statement!),
                if (involvement.statementDate != null)
                  Text(
                    'Datum: ${DateFormat('dd.MM.yyyy').format(involvement.statementDate!)}',
                    style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic),
                  ),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Schließen'),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 140,
            child: Text(label, style: const TextStyle(fontWeight: FontWeight.bold)),
          ),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }
}

/// Tab for suspensions/blocks
class _SuspensionsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _SuspensionsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final suspensionsAsync = ref.watch(employeeSuspensionsProvider(employee.employeeId));

    return suspensionsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (suspensions) {
        if (suspensions.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.block, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sperrungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: suspensions.length,
          itemBuilder: (context, index) {
            final suspension = suspensions[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.red,
                  child: Icon(Icons.block, color: Colors.white),
                ),
                title: Text(suspension.suspensionReasonName ?? 'Sperrung'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (suspension.startDate != null)
                      Text(
                        'Von: ${DateFormat('dd.MM.yyyy').format(suspension.startDate!)}',
                      ),
                    if (suspension.endDate != null)
                      Text(
                        'Bis: ${DateFormat('dd.MM.yyyy').format(suspension.endDate!)}',
                      ),
                    if (suspension.status != null)
                      Text(
                        'Status: ${suspension.status}',
                        style: TextStyle(
                          color: suspension.status == 'active' ? Colors.red : Colors.grey,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                  ],
                ),
                onTap: () => _showSuspensionDetails(context, suspension),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for action plans
class _ActionPlansTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _ActionPlansTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final actionPlansAsync = ref.watch(employeeActionPlansProvider(employee.employeeId));

    return actionPlansAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (plans) {
        if (plans.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.checklist, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Aktionspläne',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: plans.length,
          itemBuilder: (context, index) {
            final plan = plans[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: plan.status == 'completed'
                      ? Colors.green
                      : plan.status == 'in_progress'
                          ? Colors.indigo
                          : Colors.grey,
                  child: const Icon(Icons.checklist, color: Colors.white),
                ),
                title: Text(plan.title),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Status: ${plan.statusName}',
                      style: TextStyle(
                        color: plan.status == 'completed'
                            ? Colors.green
                            : plan.status == 'in_progress'
                                ? Colors.indigo
                                : Colors.grey,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    if (plan.deadline != null)
                      Text(
                        'Frist: ${DateFormat('dd.MM.yyyy').format(plan.deadline!)}',
                        style: TextStyle(
                          color: plan.isOverdue ? Colors.red : null,
                        ),
                      ),
                    Text('Fortschritt: ${plan.completedTasks}/${plan.totalTasks} Aufgaben'),
                    if (plan.progressPercentage > 0)
                      LinearProgressIndicator(
                        value: plan.progressPercentage / 100,
                        backgroundColor: Colors.grey[300],
                        valueColor: AlwaysStoppedAnimation<Color>(
                          plan.status == 'completed'
                              ? Colors.green
                              : plan.status == 'in_progress'
                                  ? Colors.indigo
                                  : Colors.grey,
                        ),
                      ),
                  ],
                ),
                trailing: const Icon(Icons.arrow_forward_ios, size: 16),
                onTap: () => _showActionPlanDetails(context, ref, plan),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for certificates and driving licenses
class _CertificatesTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _CertificatesTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final certificatesAsync = ref.watch(employeeAdditionalCertificatesProvider(employee.employeeId));
    final licensesAsync = ref.watch(employeeDrivingLicensesProvider(employee.employeeId));

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Driving Licenses Section
          Text(
            'Führerscheine',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          licensesAsync.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (err, stack) => Text('Fehler: $err'),
            data: (licenses) {
              if (licenses.isEmpty) {
                return const Card(
                  child: Padding(
                    padding: EdgeInsets.all(16.0),
                    child: Center(
                      child: Text('Keine Führerscheine erfasst'),
                    ),
                  ),
                );
              }

              return Column(
                children: licenses.map((license) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8.0),
                    child: ListTile(
                      leading: const CircleAvatar(
                        backgroundColor: Colors.blue,
                        child: Icon(Icons.credit_card, color: Colors.white),
                      ),
                      title: Text('FS-Nr.: ${license.licenseNumber ?? "N/A"}'),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (license.issueDate != null)
                            Text(
                              'Ausgestellt: ${DateFormat('dd.MM.yyyy').format(license.issueDate!)}',
                            ),
                          if (license.expiryDate != null)
                            Text(
                              'Läuft ab: ${DateFormat('dd.MM.yyyy').format(license.expiryDate!)}',
                            ),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              );
            },
          ),
          const SizedBox(height: 24),

          // Additional Certificates Section
          Text(
            'Zusatzbescheinigungen',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          certificatesAsync.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (err, stack) => Text('Fehler: $err'),
            data: (certificates) {
              if (certificates.isEmpty) {
                return const Card(
                  child: Padding(
                    padding: EdgeInsets.all(16.0),
                    child: Center(
                      child: Text('Keine Zusatzbescheinigungen erfasst'),
                    ),
                  ),
                );
              }

              return Column(
                children: certificates.map((cert) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8.0),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: cert.isExpired
                            ? Colors.red
                            : cert.isActive
                                ? Colors.green
                                : Colors.grey,
                        child: const Icon(Icons.badge, color: Colors.white),
                      ),
                      title: Text('Zert.-Nr.: ${cert.certificateNumber ?? "N/A"}'),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Klasse: ${cert.classAuthorization}'),
                          if (cert.expiryDate != null)
                            Text(
                              'Gültig bis: ${DateFormat('dd.MM.yyyy').format(cert.expiryDate!)}',
                              style: TextStyle(
                                color: cert.isExpired ? Colors.red : null,
                                fontWeight: cert.isExpired ? FontWeight.bold : null,
                              ),
                            ),
                          if (cert.restrictions != null && cert.restrictions!.isNotEmpty)
                            const Text(
                              '⚠️ Einschränkungen vorhanden',
                              style: TextStyle(color: Colors.orange, fontWeight: FontWeight.bold),
                            ),
                        ],
                      ),
                      trailing: const Icon(Icons.arrow_forward_ios, size: 16),
                      onTap: () => _showAdditionalCertificateDetails(context, cert),
                    ),
                  );
                }).toList(),
              );
            },
          ),
        ],
      ),
    );
  }
}

/// Show medical examination details dialog
void _showMedicalExaminationDetails(BuildContext context, MedicalExaminationModel exam) {
  showDialog(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(exam.examinationTypeName ?? 'Medizinische Untersuchung'),
      content: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (exam.examinationDate != null) ...[
              const Text('Untersuchungsdatum:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy').format(exam.examinationDate!)),
              const SizedBox(height: 12),
            ],
            if (exam.expiryDate != null) ...[
              const Text('Gültig bis:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(
                DateFormat('dd.MM.yyyy').format(exam.expiryDate!),
                style: TextStyle(
                  color: exam.expiryDate!.isBefore(DateTime.now())
                      ? Colors.red
                      : exam.expiryDate!.isBefore(DateTime.now().add(const Duration(days: 90)))
                          ? Colors.orange
                          : Colors.green,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 12),
            ],
            if (exam.nextExaminationDate != null) ...[
              const Text('Nächste Untersuchung:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy').format(exam.nextExaminationDate!)),
              const SizedBox(height: 12),
            ],
            if (exam.result != null) ...[
              const Text('Ergebnis:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(exam.result!),
              const SizedBox(height: 12),
            ],
            if (exam.medicalFacility != null) ...[
              const Text('Medizinische Einrichtung:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(exam.medicalFacility!),
              const SizedBox(height: 12),
            ],
            if (exam.certificateNumber != null) ...[
              const Text('Zertifikatsnummer:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(exam.certificateNumber!),
              const SizedBox(height: 12),
            ],
            if (exam.restrictions != null && exam.restrictions!.isNotEmpty) ...[
              const Text('Einschränkungen:', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.red)),
              Text(exam.restrictions!, style: const TextStyle(color: Colors.red)),
              const SizedBox(height: 12),
            ],
            if (exam.notes != null && exam.notes!.isNotEmpty) ...[
              const Text('Notizen:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(exam.notes!),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Schließen'),
        ),
      ],
    ),
  );
}

/// Show suspension details dialog
void _showSuspensionDetails(BuildContext context, EmployeeSuspensionModel suspension) {
  showDialog(
    context: context,
    builder: (context) => AlertDialog(
      title: const Text('Sperrung Details'),
      content: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (suspension.suspensionReasonName != null) ...[
              const Text('Grund:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.suspensionReasonName!),
              const SizedBox(height: 12),
            ],
            if (suspension.startDate != null) ...[
              const Text('Von:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy').format(suspension.startDate!)),
              const SizedBox(height: 12),
            ],
            if (suspension.endDate != null) ...[
              const Text('Bis:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy').format(suspension.endDate!)),
              const SizedBox(height: 12),
            ],
            if (suspension.status != null) ...[
              const Text('Status:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.status!),
              const SizedBox(height: 12),
            ],
            if (suspension.description != null && suspension.description!.isNotEmpty) ...[
              const Text('Beschreibung:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.description!),
              const SizedBox(height: 12),
            ],
            if (suspension.affectedAreas != null && suspension.affectedAreas!.isNotEmpty) ...[
              const Text('Betroffene Bereiche:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.affectedAreas!),
              const SizedBox(height: 12),
            ],
            if (suspension.createdByName != null) ...[
              const Text('Erstellt von:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.createdByName!),
              const SizedBox(height: 12),
            ],
            if (suspension.liftedAt != null) ...[
              const Text('Aufgehoben am:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy HH:mm').format(suspension.liftedAt!)),
              const SizedBox(height: 12),
            ],
            if (suspension.liftedByName != null) ...[
              const Text('Aufgehoben von:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.liftedByName!),
              const SizedBox(height: 12),
            ],
            if (suspension.liftingReason != null && suspension.liftingReason!.isNotEmpty) ...[
              const Text('Grund für Aufhebung:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.liftingReason!),
              const SizedBox(height: 12),
            ],
            if (suspension.notes != null && suspension.notes!.isNotEmpty) ...[
              const Text('Notizen:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(suspension.notes!),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Schließen'),
        ),
      ],
    ),
  );
}

/// Show action plan details dialog with tasks
void _showActionPlanDetails(BuildContext context, WidgetRef ref, EmployeeActionPlanModel plan) async {
  // Fetch tasks for this action plan
  final isar = ref.read(isarServiceProvider).isar;

  // Load all tasks using count() to get total, then iterate
  final count = await isar.employeeActionPlanTaskModels.count();
  final allTasks = <EmployeeActionPlanTaskModel>[];
  for (var i = 0; i < count; i++) {
    final task = await isar.employeeActionPlanTaskModels.get(i + 1); // IDs start at 1
    if (task != null) allTasks.add(task);
  }
  final tasks = allTasks.where((t) => t.employeeActionPlanId == plan.actionPlanId).toList();

  // Sort tasks by sort order
  tasks.sort((a, b) => a.sortOrder.compareTo(b.sortOrder));

  if (!context.mounted) return;

  showDialog(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(plan.title),
      content: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            // Status
            const Text('Status:', style: TextStyle(fontWeight: FontWeight.bold)),
            Text(
              plan.statusName,
              style: TextStyle(
                color: plan.status == 'completed'
                    ? Colors.green
                    : plan.status == 'in_progress'
                        ? Colors.indigo
                        : Colors.grey,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 12),

            // Progress
            const Text('Fortschritt:', style: TextStyle(fontWeight: FontWeight.bold)),
            Text('${plan.completedTasks} von ${plan.totalTasks} Aufgaben abgeschlossen (${plan.progressPercentage}%)'),
            LinearProgressIndicator(
              value: plan.progressPercentage / 100,
              backgroundColor: Colors.grey[300],
              valueColor: AlwaysStoppedAnimation<Color>(
                plan.status == 'completed' ? Colors.green : Colors.indigo,
              ),
            ),
            const SizedBox(height: 12),

            // Deadline
            if (plan.deadline != null) ...[
              const Text('Frist:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(
                DateFormat('dd.MM.yyyy').format(plan.deadline!),
                style: TextStyle(
                  color: plan.isOverdue ? Colors.red : null,
                  fontWeight: plan.isOverdue ? FontWeight.bold : null,
                ),
              ),
              if (plan.isOverdue)
                const Text(
                  '⚠️ Überfällig',
                  style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold),
                ),
              const SizedBox(height: 12),
            ],

            // Description
            if (plan.description != null && plan.description!.isNotEmpty) ...[
              const Text('Beschreibung:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(plan.description!),
              const SizedBox(height: 12),
            ],

            // Created by
            if (plan.createdByName != null) ...[
              const Text('Erstellt von:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(plan.createdByName!),
              const SizedBox(height: 12),
            ],

            // Suspension link
            if (plan.isFromSuspension) ...[
              const Text('Verknüpft mit:', style: TextStyle(fontWeight: FontWeight.bold)),
              const Text('Sperrung', style: TextStyle(color: Colors.orange)),
              const SizedBox(height: 12),
            ],

            // Notes
            if (plan.notes != null && plan.notes!.isNotEmpty) ...[
              const Text('Notizen:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(plan.notes!),
              const SizedBox(height: 12),
            ],

            // Tasks section
            const Divider(height: 24),
            Text(
              'Aufgaben (${tasks.length})',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),

            if (tasks.isEmpty)
              const Padding(
                padding: EdgeInsets.all(16.0),
                child: Center(
                  child: Text('Keine Aufgaben', style: TextStyle(color: Colors.grey)),
                ),
              )
            else
              ...tasks.map((task) => Card(
                    margin: const EdgeInsets.only(bottom: 8.0),
                    child: ListTile(
                      leading: Icon(
                        task.isCompleted
                            ? Icons.check_circle
                            : task.isInProgress
                                ? Icons.radio_button_checked
                                : Icons.radio_button_unchecked,
                        color: task.isCompleted
                            ? Colors.green
                            : task.isInProgress
                                ? Colors.indigo
                                : Colors.grey,
                      ),
                      title: Text(task.title),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Status: ${task.statusName}'),
                          if (task.dueDate != null)
                            Text(
                              'Fällig: ${DateFormat('dd.MM.yyyy').format(task.dueDate!)}',
                              style: TextStyle(
                                color: task.isOverdue ? Colors.red : null,
                              ),
                            ),
                          if (task.progressPercentage > 0)
                            Text('Fortschritt: ${task.progressPercentage}%'),
                        ],
                      ),
                      dense: true,
                    ),
                  )),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Schließen'),
        ),
      ],
    ),
  );
}

/// Show additional certificate details dialog
void _showAdditionalCertificateDetails(BuildContext context, AdditionalCertificateModel cert) {
  showDialog(
    context: context,
    builder: (context) => AlertDialog(
      title: const Text('Zusatzbescheinigung'),
      content: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            // Certificate Number
            const Text('Zertifikatsnummer:', style: TextStyle(fontWeight: FontWeight.bold)),
            Text(cert.certificateNumber ?? 'N/A'),
            const SizedBox(height: 12),

            // Class Authorization
            const Text('Klassenberechtigung:', style: TextStyle(fontWeight: FontWeight.bold)),
            Text(cert.classAuthorization),
            const SizedBox(height: 12),

            // Issue Date
            if (cert.issueDate != null) ...[
              const Text('Ausgestellt am:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(DateFormat('dd.MM.yyyy').format(cert.issueDate!)),
              const SizedBox(height: 12),
            ],

            // Expiry Date
            if (cert.expiryDate != null) ...[
              const Text('Gültig bis:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(
                DateFormat('dd.MM.yyyy').format(cert.expiryDate!),
                style: TextStyle(
                  color: cert.isExpired ? Colors.red : Colors.green,
                  fontWeight: FontWeight.bold,
                ),
              ),
              if (cert.isExpired)
                const Text(
                  '⚠️ Abgelaufen',
                  style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold),
                ),
              const SizedBox(height: 12),
            ],

            // Issuing Authority
            if (cert.issuingAuthority != null) ...[
              const Text('Ausstellende Behörde:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(cert.issuingAuthority!),
              const SizedBox(height: 12),
            ],

            // Status
            if (cert.status != null) ...[
              const Text('Status:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(cert.status!),
              const SizedBox(height: 12),
            ],

            // Language Skills
            if (cert.languageSkillsJson != null && cert.languageSkillsJson!.isNotEmpty) ...[
              const Text('Sprachkenntnisse:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(cert.languageSkillsJson!),
              const SizedBox(height: 12),
            ],

            // Additional Info
            if (cert.additionalInfo != null && cert.additionalInfo!.isNotEmpty) ...[
              const Text('Zusätzliche Angaben:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(cert.additionalInfo!),
              const SizedBox(height: 12),
            ],

            // Restrictions (in red)
            if (cert.restrictions != null && cert.restrictions!.isNotEmpty) ...[
              const Text(
                'Einschränkungen:',
                style: TextStyle(fontWeight: FontWeight.bold, color: Colors.red),
              ),
              Text(
                cert.restrictions!,
                style: const TextStyle(color: Colors.red),
              ),
              const SizedBox(height: 12),
            ],

            // Notes
            if (cert.notes != null && cert.notes!.isNotEmpty) ...[
              const Text('Notizen:', style: TextStyle(fontWeight: FontWeight.bold)),
              Text(cert.notes!),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Schließen'),
        ),
      ],
    ),
  );
}

/// Helper function to decode Base64 image data URI
/// Format: "data:image/jpeg;base64,/9j/4AAQ..."
Uint8List _decodeBase64Image(String dataUri) {
  // Remove the data URI prefix (e.g., "data:image/jpeg;base64,")
  final base64String = dataUri.split(',').last;
  return base64Decode(base64String);
}
