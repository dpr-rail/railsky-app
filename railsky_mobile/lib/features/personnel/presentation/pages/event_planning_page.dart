import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../providers/event_planning_provider.dart';
import '../../data/models/employee_model.dart';

/// Event Planning Page
/// Allows users to plan monitoring events for themselves or other employees
/// based on their function permissions
class EventPlanningPage extends ConsumerStatefulWidget {
  const EventPlanningPage({super.key});

  @override
  ConsumerState<EventPlanningPage> createState() => _EventPlanningPageState();
}

class _EventPlanningPageState extends ConsumerState<EventPlanningPage> {
  int? _selectedEmployeeId;
  int? _selectedEventId;
  DateTime _selectedDate = DateTime.now();
  TimeOfDay _selectedTime = TimeOfDay.now();
  final TextEditingController _notesController = TextEditingController();

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _selectDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );

    if (picked != null) {
      setState(() {
        _selectedDate = picked;
      });
    }
  }

  Future<void> _selectTime() async {
    final picked = await showTimePicker(
      context: context,
      initialTime: _selectedTime,
    );

    if (picked != null) {
      setState(() {
        _selectedTime = picked;
      });
    }
  }

  Future<void> _planEvent() async {
    if (_selectedEmployeeId == null || _selectedEventId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Bitte alle Felder ausfüllen'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    // Combine date and time
    final plannedDateTime = DateTime(
      _selectedDate.year,
      _selectedDate.month,
      _selectedDate.day,
      _selectedTime.hour,
      _selectedTime.minute,
    );

    try {
      await ref.read(eventPlanningActionsProvider.notifier).planEvent(
        employeeId: _selectedEmployeeId!,
        monitoringEventId: _selectedEventId!,
        plannedDate: plannedDateTime,
        notes: _notesController.text.isEmpty ? null : _notesController.text,
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Event erfolgreich geplant'),
            backgroundColor: Colors.green,
          ),
        );
        Navigator.of(context).pop();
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

  @override
  Widget build(BuildContext context) {
    final plannableEmployeesAsync = ref.watch(plannableEmployeesProvider);
    final plannableEventsAsync = ref.watch(plannableEventsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Event planen'),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Mitarbeiter auswählen',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              plannableEmployeesAsync.when(
                loading: () => const LinearProgressIndicator(),
                error: (err, stack) => Text('Fehler: $err', style: const TextStyle(color: Colors.red)),
                data: (employees) => DropdownButtonFormField<int>(
                  decoration: const InputDecoration(
                    border: OutlineInputBorder(),
                    hintText: 'Mitarbeiter wählen',
                  ),
                  value: _selectedEmployeeId,
                  items: employees.map((employee) {
                    return DropdownMenuItem<int>(
                      value: employee.employeeId,
                      child: Text(employee.fullName),
                    );
                  }).toList(),
                  onChanged: (value) {
                    setState(() {
                      _selectedEmployeeId = value;
                    });
                  },
                ),
              ),
              const SizedBox(height: 24),
              const Text(
                'Event-Typ auswählen',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              plannableEventsAsync.when(
                loading: () => const LinearProgressIndicator(),
                error: (err, stack) => Text('Fehler: $err', style: const TextStyle(color: Colors.red)),
                data: (events) => DropdownButtonFormField<int>(
                  decoration: const InputDecoration(
                    border: OutlineInputBorder(),
                    hintText: 'Event-Typ wählen',
                  ),
                  value: _selectedEventId,
                  items: events.map((event) {
                    return DropdownMenuItem<int>(
                      value: event.eventId,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(event.name, style: const TextStyle(fontWeight: FontWeight.bold)),
                          if (event.description != null)
                            Text(
                              event.description!,
                              style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                        ],
                      ),
                    );
                  }).toList(),
                  onChanged: (value) {
                    setState(() {
                      _selectedEventId = value;
                    });
                  },
                ),
              ),
              const SizedBox(height: 24),
              const Text(
                'Geplantes Datum und Uhrzeit',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: ListTile(
                      tileColor: Colors.grey[200],
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(4),
                        side: BorderSide(color: Colors.grey[400]!),
                      ),
                      leading: const Icon(Icons.calendar_today),
                      title: Text(DateFormat('dd.MM.yyyy').format(_selectedDate)),
                      onTap: _selectDate,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: ListTile(
                      tileColor: Colors.grey[200],
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(4),
                        side: BorderSide(color: Colors.grey[400]!),
                      ),
                      leading: const Icon(Icons.access_time),
                      title: Text(_selectedTime.format(context)),
                      onTap: _selectTime,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 24),
              const Text(
                'Notizen (optional)',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _notesController,
                maxLines: 4,
                decoration: const InputDecoration(
                  border: OutlineInputBorder(),
                  hintText: 'Notizen zur Planung...',
                ),
              ),
              const SizedBox(height: 32),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _planEvent,
                  style: ElevatedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                  ),
                  child: const Text('Event planen'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
