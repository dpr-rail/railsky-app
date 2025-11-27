import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/event_planning_provider.dart';
import '../../data/models/employee_monitoring_event_execution_model.dart';
import '../../data/models/employee_model.dart';

/// Event Scheduling Page
/// Shows allocated events without planned dates and allows scheduling them
class EventSchedulingPage extends ConsumerStatefulWidget {
  const EventSchedulingPage({super.key});

  @override
  ConsumerState<EventSchedulingPage> createState() => _EventSchedulingPageState();
}

class _EventSchedulingPageState extends ConsumerState<EventSchedulingPage> {
  @override
  Widget build(BuildContext context) {
    final unplannedEventsAsync = ref.watch(unplannedEventsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Events planen'),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(unplannedEventsProvider),
          ),
        ],
      ),
      body: unplannedEventsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, stack) => Center(
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(Icons.error_outline, size: 64, color: Colors.red),
                const SizedBox(height: 16),
                Text(
                  'Fehler: $err',
                  style: const TextStyle(color: Colors.red),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 16),
                ElevatedButton.icon(
                  onPressed: () => ref.invalidate(unplannedEventsProvider),
                  icon: const Icon(Icons.refresh),
                  label: const Text('Erneut versuchen'),
                ),
              ],
            ),
          ),
        ),
        data: (events) {
          if (events.isEmpty) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(16.0),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.check_circle, size: 64, color: Colors.green),
                    SizedBox(height: 16),
                    Text(
                      'Alle Events sind geplant',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                    SizedBox(height: 8),
                    Text(
                      'Es gibt keine ungeplanten Events',
                      style: TextStyle(color: Colors.grey),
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
              return _EventCard(
                event: event,
                onSchedule: () => _showScheduleDialog(context, event),
              );
            },
          );
        },
      ),
    );
  }

  Future<void> _showScheduleDialog(
    BuildContext context,
    EmployeeMonitoringEventExecutionModel event,
  ) async {
    final notesController = TextEditingController();

    final result = await showDialog<_ScheduleDialogResult>(
      context: context,
      builder: (context) => _ScheduleDialog(
        event: event,
        executionId: event.executionId,
        notesController: notesController,
      ),
    );

    if (result != null && mounted) {
      try {
        await ref.read(eventPlanningActionsProvider.notifier).scheduleEvent(
              executionId: event.executionId,
              plannedDate: result.selectedDate,
              executorEmployeeId: result.selectedExecutorId,
              notes: result.notes,
            );

        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Event erfolgreich geplant'),
              backgroundColor: Colors.green,
            ),
          );
        }
      } catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('Fehler: ${e.toString()}'),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    }

    notesController.dispose();
  }
}

class _ScheduleDialogResult {
  final DateTime selectedDate;
  final int? selectedExecutorId;
  final String? notes;

  _ScheduleDialogResult({
    required this.selectedDate,
    this.selectedExecutorId,
    this.notes,
  });
}

class _ScheduleDialog extends ConsumerStatefulWidget {
  final EmployeeMonitoringEventExecutionModel event;
  final int executionId;
  final TextEditingController notesController;

  const _ScheduleDialog({
    required this.event,
    required this.executionId,
    required this.notesController,
  });

  @override
  ConsumerState<_ScheduleDialog> createState() => _ScheduleDialogState();
}

class _ScheduleDialogState extends ConsumerState<_ScheduleDialog> {
  DateTime? _selectedDate;
  int? _selectedExecutorId;

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Event terminieren'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Event info
            Text(
              widget.event.name ?? 'Überwachung',
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            const SizedBox(height: 8),
            Text(
              'Überwachter: ${widget.event.employeeFullName ?? "Unbekannt"}',
              style: TextStyle(color: Colors.grey[700]),
            ),
            if (widget.event.dueDate != null) ...[
              const SizedBox(height: 4),
              Text(
                'Fällig bis: ${DateFormat('dd.MM.yyyy').format(widget.event.dueDate!)}',
                style: const TextStyle(color: Colors.orange),
              ),
            ],
            const Divider(height: 24),

            // Date picker
            const Text(
              'Geplantes Datum *',
              style: TextStyle(fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 8),
            ListTile(
              contentPadding: EdgeInsets.zero,
              tileColor: Colors.grey[100],
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(4),
                side: BorderSide(color: Colors.grey[300]!),
              ),
              leading: const Icon(Icons.calendar_today),
              title: Text(
                _selectedDate == null
                    ? 'Datum und Uhrzeit wählen'
                    : DateFormat('dd.MM.yyyy HH:mm').format(_selectedDate!),
              ),
              onTap: () async {
                final now = DateTime.now();
                final eventDate = widget.event.dueDate;
                // Ensure initialDate is not before firstDate
                final initialDate = eventDate != null && eventDate.isAfter(now)
                    ? eventDate
                    : now;

                final date = await showDatePicker(
                  context: context,
                  initialDate: initialDate,
                  firstDate: now,
                  lastDate: now.add(const Duration(days: 365)),
                );

                if (!mounted || date == null) return;

                final time = await showTimePicker(
                  context: context,
                  initialTime: TimeOfDay.now(),
                );

                if (!mounted || time == null) return;

                setState(() {
                  _selectedDate = DateTime(
                    date.year,
                    date.month,
                    date.day,
                    time.hour,
                    time.minute,
                  );
                });
              },
            ),
            const SizedBox(height: 16),

            // Executor selection
            const Text(
              'Durchführender (optional)',
              style: TextStyle(fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 8),
            Consumer(
              builder: (context, ref, child) {
                final suitableExecutorsAsync = ref.watch(suitableExecutorsProvider(widget.executionId));

                return suitableExecutorsAsync.when(
                  loading: () => const LinearProgressIndicator(),
                  error: (err, stack) => Text(
                    'Fehler beim Laden der Durchführenden: $err',
                    style: TextStyle(color: Colors.red[700], fontSize: 12),
                  ),
                  data: (executors) {
                    return DropdownButtonFormField<int?>(
                      decoration: const InputDecoration(
                        border: OutlineInputBorder(),
                        hintText: 'Noch nicht festgelegt',
                        helperText: 'Leer lassen wenn noch nicht klar',
                        helperMaxLines: 2,
                        contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      ),
                      initialValue: _selectedExecutorId,
                      items: [
                        const DropdownMenuItem<int?>(
                          value: null,
                          child: Text('Noch nicht festgelegt'),
                        ),
                        ...executors.map((executor) {
                          return DropdownMenuItem<int?>(
                            value: executor.employeeId,
                            child: Text(executor.fullName),
                          );
                        }),
                      ],
                      onChanged: (value) {
                        setState(() {
                          _selectedExecutorId = value;
                        });
                      },
                    );
                  },
                );
              },
            ),
            const SizedBox(height: 16),

            // Notes
            const Text(
              'Notizen (optional)',
              style: TextStyle(fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 8),
            TextField(
              controller: widget.notesController,
              maxLines: 3,
              decoration: const InputDecoration(
                border: OutlineInputBorder(),
                hintText: 'Notizen zur Planung...',
              ),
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
          onPressed: _selectedDate == null
              ? null
              : () => Navigator.of(context).pop(
                    _ScheduleDialogResult(
                      selectedDate: _selectedDate!,
                      selectedExecutorId: _selectedExecutorId,
                      notes: widget.notesController.text.isNotEmpty
                          ? widget.notesController.text
                          : null,
                    ),
                  ),
          child: const Text('Planen'),
        ),
      ],
    );
  }
}

class _EventCard extends StatelessWidget {
  final EmployeeMonitoringEventExecutionModel event;
  final VoidCallback onSchedule;

  const _EventCard({
    required this.event,
    required this.onSchedule,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12.0),
      child: ListTile(
        contentPadding: const EdgeInsets.all(16.0),
        leading: const CircleAvatar(
          backgroundColor: Colors.orange,
          child: Icon(Icons.event, color: Colors.white),
        ),
        title: Text(
          event.name ?? 'Überwachung',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SizedBox(height: 4),
            Text('Mitarbeiter: ${event.employeeFullName ?? "Unbekannt"}'),
            if (event.dueDate != null) ...[
              const SizedBox(height: 2),
              Row(
                children: [
                  Icon(Icons.schedule, size: 16, color: _getDueDateColor()),
                  const SizedBox(width: 4),
                  Text(
                    'Fällig: ${DateFormat('dd.MM.yyyy').format(event.dueDate!)}',
                    style: TextStyle(color: _getDueDateColor()),
                  ),
                ],
              ),
            ],
          ],
        ),
        trailing: ElevatedButton.icon(
          onPressed: onSchedule,
          icon: const Icon(Icons.calendar_month, size: 18),
          label: const Text('Planen'),
          style: ElevatedButton.styleFrom(
            backgroundColor: Colors.blue,
            foregroundColor: Colors.white,
          ),
        ),
        isThreeLine: event.dueDate != null,
      ),
    );
  }

  Color _getDueDateColor() {
    if (event.dueDate == null) return Colors.grey;

    final daysUntilDue = event.dueDate!.difference(DateTime.now()).inDays;

    if (daysUntilDue < 0) return Colors.red; // Überfällig
    if (daysUntilDue <= 7) return Colors.orange; // Dringend
    return Colors.green; // Normal
  }
}
