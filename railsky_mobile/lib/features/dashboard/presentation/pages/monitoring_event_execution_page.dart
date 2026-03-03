import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:logging/logging.dart';
import '../../../personnel/data/models/employee_monitoring_event_execution_model.dart';
import '../../../personnel/data/models/monitoring_event_model.dart';
import '../../../personnel/data/models/evaluation_criterion.dart';
import '../../../personnel/data/models/criteria_result.dart';
import '../../../personnel/data/models/text_template.dart';
import '../../../personnel/presentation/widgets/dynamic_criterion_field.dart';
import '../../../personnel/presentation/widgets/template_text_field.dart';
import '../../../personnel/presentation/providers/monitoring_event_execution_provider.dart';

final _log = Logger('MonitoringEventExecutionPage');

/// Monitoring Event Execution Page
///
/// Main page for conducting monitoring events with:
/// - Employee information
/// - Dynamic evaluation criteria (10 types)
/// - Observations with text templates
/// - Recommendations with text templates
/// - Digital signature
/// - Save/Submit functionality
class MonitoringEventExecutionPage extends ConsumerStatefulWidget {
  final EmployeeMonitoringEventExecutionModel execution;

  const MonitoringEventExecutionPage({
    super.key,
    required this.execution,
  });

  @override
  ConsumerState<MonitoringEventExecutionPage> createState() =>
      _MonitoringEventExecutionPageState();
}

class _MonitoringEventExecutionPageState
    extends ConsumerState<MonitoringEventExecutionPage> {
  final _formKey = GlobalKey<FormState>();
  final Map<String, CriteriaResult> _criteriaResults = {};
  String _observations = '';
  String _recommendations = '';
  String _notes = '';
  bool _isCritical = false;
  bool _requiresFollowUp = false;
  DateTime? _followUpDate;
  Uint8List? _signatureData;
  bool _hasUnsavedChanges = false;

  @override
  void initState() {
    super.initState();
    _loadInitialData();
  }

  @override
  void didUpdateWidget(MonitoringEventExecutionPage oldWidget) {
    super.didUpdateWidget(oldWidget);

    // Reload data if the execution object has changed (e.g., after navigation back)
    if (oldWidget.execution.executionId != widget.execution.executionId ||
        oldWidget.execution.updatedAt != widget.execution.updatedAt) {
      _log.info('🔄 Execution data changed, reloading...');
      _loadInitialData();
    }
  }

  void _loadInitialData() {
    _log.info('🔄 Loading initial data for execution ${widget.execution.executionId}');

    // Load existing data if execution was started before
    _observations = widget.execution.observations ?? '';
    _recommendations = widget.execution.recommendations ?? '';
    _notes = widget.execution.notes ?? '';
    _isCritical = widget.execution.isCritical;
    _requiresFollowUp = widget.execution.requiresFollowUp;
    _followUpDate = widget.execution.followUpDate;

    // Load saved criteria results
    final savedCriteria = widget.execution.criteriaResults;
    if (savedCriteria.isNotEmpty) {
      _log.info('📦 Loading ${savedCriteria.length} saved criteria results');
      for (final entry in savedCriteria.entries) {
        try {
          final criteriaResult = CriteriaResult.fromJson(entry.value as Map<String, dynamic>);
          _criteriaResults[entry.key] = criteriaResult;
          _log.info('  ✓ Loaded ${entry.key}: ${criteriaResult.criteriaType.value}');
        } catch (e) {
          _log.warning('  ✗ Failed to load ${entry.key}: $e');
        }
      }
    } else {
      _log.info('📦 No saved criteria results found');
    }
  }

  @override
  Widget build(BuildContext context) {
    _log.info('🏗️ Building MonitoringEventExecutionPage for executionId=${widget.execution.executionId}, monitoringEventId=${widget.execution.monitoringEventId}');

    // Load event template from database if monitoringEventId is available
    // Use ref.watch to get AsyncValue - state preservation is handled by ValueKey and initialValue
    final eventTemplateAsync = widget.execution.monitoringEventId != null
        ? ref.watch(monitoringEventTemplateProvider(
            widget.execution.monitoringEventId!))
        : const AsyncValue<MonitoringEventModel?>.data(null);

    _log.info('📊 AsyncValue state: ${eventTemplateAsync.runtimeType}');

    return eventTemplateAsync.when(
      loading: () {
        _log.info('⏳ LOADING state - showing CircularProgressIndicator');
        return Scaffold(
          appBar: AppBar(title: const Text('Event durchführen')),
          body: const Center(child: CircularProgressIndicator()),
        );
      },
      error: (error, stack) {
        _log.severe('❌ ERROR state: $error', error, stack);
        return Scaffold(
          appBar: AppBar(title: const Text('Event durchführen')),
          body: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(Icons.error_outline, size: 48, color: Colors.red),
                const SizedBox(height: 16),
                Text('Fehler beim Laden des Events: $error'),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: () => Navigator.of(context).pop(),
                  child: const Text('Zurück'),
                ),
              ],
            ),
          ),
        );
      },
      data: (eventTemplate) {
        _log.info('✅ DATA state - template loaded: ${eventTemplate != null ? eventTemplate.name : "NULL"}');
        final evaluationCriteria = eventTemplate?.evaluationCriteria ?? [];
        final observationTemplates = eventTemplate?.observationTemplates ?? [];
        final recommendationTemplates =
            eventTemplate?.recommendationTemplates ?? [];

        _log.info('📝 Criteria count: ${evaluationCriteria.length}');
        _log.info('📋 Observation templates count: ${observationTemplates.length}');
        _log.info('💡 Recommendation templates count: ${recommendationTemplates.length}');

        // Check if event is completed - make it read-only
        final isCompleted = widget.execution.status == 'completed';
        _log.info('🔒 Event is completed: $isCompleted');

        return PopScope(
          canPop: !_hasUnsavedChanges,
          onPopInvoked: (didPop) async {
            if (didPop) return;

            // Check if there are unsaved changes
            if (_hasUnsavedChanges) {
              final shouldPop = await showDialog<bool>(
                context: context,
                builder: (context) => AlertDialog(
                  title: const Text('Ungespeicherte Änderungen'),
                  content: const Text(
                    'Sie haben ungespeicherte Änderungen. '
                    'Möchten Sie diese speichern?',
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(false),
                      child: const Text('Verwerfen'),
                    ),
                    TextButton(
                      onPressed: () async {
                        await _saveDraft();
                        if (mounted) {
                          Navigator.of(context).pop(true);
                        }
                      },
                      child: const Text('Speichern'),
                    ),
                  ],
                ),
              );

              if (shouldPop == true && mounted) {
                Navigator.of(context).pop();
              } else if (shouldPop == false && mounted) {
                Navigator.of(context).pop();
              }
            } else {
              // No changes, just pop
              Navigator.of(context).pop();
            }
          },
          child: Scaffold(
          appBar: AppBar(
            title: Text(isCompleted ? 'Event (Abgeschlossen)' : 'Event durchführen'),
            actions: [
              // Save draft button - only show if not completed
              if (!isCompleted)
                IconButton(
                  icon: const Icon(Icons.save),
                  onPressed: _saveDraft,
                  tooltip: 'Entwurf speichern',
                ),
              // Show completed badge if completed
              if (isCompleted)
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.green.withOpacity(0.2),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.green, width: 1.5),
                    ),
                    child: const Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.check_circle, color: Colors.green, size: 18),
                        SizedBox(width: 4),
                        Text(
                          'Abgeschlossen',
                          style: TextStyle(
                            color: Colors.green,
                            fontWeight: FontWeight.w600,
                            fontSize: 13,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
          body: _buildEventForm(
            context,
            evaluationCriteria,
            observationTemplates,
            recommendationTemplates,
            eventTemplate,
            isCompleted,
          ),
        ),
        );
      },
    );
  }

  Widget _buildEventForm(
    BuildContext context,
    List<EvaluationCriterion> evaluationCriteria,
    List<TextTemplate> observationTemplates,
    List<TextTemplate> recommendationTemplates,
    MonitoringEventModel? eventTemplate,
    bool isCompleted,
  ) {
    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.all(16.0),
        children: [
          // Show read-only banner if completed
          if (isCompleted) ...[
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.green.shade50,
                border: Border.all(color: Colors.green.shade300),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  Icon(Icons.info_outline, color: Colors.green.shade700),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Dieses Event wurde am ${widget.execution.completedAt != null ? DateFormat.yMd().add_Hm().format(widget.execution.completedAt!) : "unbekanntem Datum"} abgeschlossen und kann nicht mehr bearbeitet werden.',
                      style: TextStyle(
                        color: Colors.green.shade700,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),
          ],

          // Employee Info Section
          _buildEmployeeInfoSection(),

          const SizedBox(height: 24),

          // Event Info Section
          _buildEventInfoSection(),

          const SizedBox(height: 24),

          // Evaluation Criteria Section
          if (evaluationCriteria.isNotEmpty) ...[
            _buildSectionHeader('Bewertungskriterien'),
            const SizedBox(height: 12),
            ...evaluationCriteria.map((criterion) {
              return AbsorbPointer(
                absorbing: isCompleted, // Disable all interactions if completed
                child: Opacity(
                  opacity: isCompleted ? 0.6 : 1.0, // Visual feedback for disabled state
                  child: DynamicCriterionField(
                    key: ValueKey(criterion.code), // Preserve state across rebuilds
                    criterion: criterion,
                    initialValue: _criteriaResults[criterion.code], // Load existing values
                    onChanged: (result) {
                      if (!isCompleted) {
                        setState(() {
                          if (result != null) {
                            _criteriaResults[criterion.code] = result;
                          } else {
                            _criteriaResults.remove(criterion.code);
                          }
                          _hasUnsavedChanges = true;
                        });
                      }
                    },
                  ),
                ),
              );
            }),
            const SizedBox(height: 24),
          ],

          // Observations Section
          _buildSectionHeader('Beobachtungen'),
          const SizedBox(height: 12),
          AbsorbPointer(
            absorbing: isCompleted,
            child: Opacity(
              opacity: isCompleted ? 0.6 : 1.0,
              child: TemplateTextField(
                label: 'Beobachtungen',
                hint: 'Beschreiben Sie Ihre Beobachtungen...',
                templates: observationTemplates,
                onChanged: (value) {
                  if (!isCompleted) {
                    setState(() {
                      _observations = value;
                      _hasUnsavedChanges = true;
                    });
                  }
                },
                initialValue: _observations,
                maxLines: 6,
              ),
            ),
          ),

          const SizedBox(height: 24),

          // Recommendations Section
          _buildSectionHeader('Empfehlungen'),
          const SizedBox(height: 12),
          AbsorbPointer(
            absorbing: isCompleted,
            child: Opacity(
              opacity: isCompleted ? 0.6 : 1.0,
              child: TemplateTextField(
                label: 'Empfehlungen',
                hint: 'Geben Sie Empfehlungen ab...',
                templates: recommendationTemplates,
                onChanged: (value) {
                  if (!isCompleted) {
                    setState(() {
                      _recommendations = value;
                      _hasUnsavedChanges = true;
                    });
                  }
                },
                initialValue: _recommendations,
                maxLines: 6,
              ),
            ),
          ),

          const SizedBox(height: 24),

          // Follow-up Section
          _buildSectionHeader('Nachverfolgung'),
          const SizedBox(height: 12),
          AbsorbPointer(
            absorbing: isCompleted,
            child: Opacity(
              opacity: isCompleted ? 0.6 : 1.0,
              child: _buildFollowUpSection(),
            ),
          ),

          const SizedBox(height: 24),

          // Notes Section
          _buildSectionHeader('Zusätzliche Notizen'),
          const SizedBox(height: 12),
          TextField(
            enabled: !isCompleted,
            maxLines: 4,
            decoration: const InputDecoration(
              border: OutlineInputBorder(),
              hintText: 'Optionale Notizen...',
              contentPadding: EdgeInsets.all(12),
            ),
            onChanged: (value) {
              if (!isCompleted) {
                setState(() => _notes = value);
              }
            },
            controller: TextEditingController(text: _notes),
          ),

          const SizedBox(height: 24),

          // Note: Signature is now handled as a criterion in the evaluation_criteria section
          // No separate signature section needed

          const SizedBox(height: 32),

          // Submit Button - only show if not completed
          if (!isCompleted)
            ElevatedButton(
              onPressed: () => _submitExecution(eventTemplate),
              style: ElevatedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 16),
                backgroundColor: Colors.green,
                foregroundColor: Colors.white,
              ),
              child: const Text(
                'Event abschließen',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
            ),

          const SizedBox(height: 16),

          // Bottom padding for Android navigation bar
          SizedBox(
            height: MediaQuery.of(context).viewPadding.bottom,
          ),
        ],
      ),
    );
  }

  Widget _buildEmployeeInfoSection() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.person, size: 32, color: Colors.blue),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.execution.employeeName,
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        'Mitarbeiter-ID: ${widget.execution.employeeId}',
                        style: TextStyle(
                          fontSize: 13,
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEventInfoSection() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.event, size: 28, color: Colors.orange),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    widget.execution.name ?? 'Überwachungsevent',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            if (widget.execution.plannedDate != null)
              _buildInfoRow(
                Icons.schedule,
                'Geplant',
                DateFormat.yMd().add_Hm().format(widget.execution.plannedDate!),
              ),
            if (widget.execution.dueDate != null)
              _buildInfoRow(
                Icons.calendar_today,
                'Fällig',
                DateFormat.yMd().format(widget.execution.dueDate!),
              ),
            if (widget.execution.location != null)
              _buildInfoRow(
                Icons.location_on,
                'Ort',
                widget.execution.location!,
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8.0),
      child: Row(
        children: [
          Icon(icon, size: 18, color: Colors.grey.shade600),
          const SizedBox(width: 8),
          Text(
            '$label: ',
            style: TextStyle(
              fontSize: 13,
              color: Colors.grey.shade700,
              fontWeight: FontWeight.w500,
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 13),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Text(
      title,
      style: const TextStyle(
        fontSize: 18,
        fontWeight: FontWeight.w700,
        color: Colors.black87,
      ),
    );
  }

  Widget _buildFollowUpSection() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Kritisches Ereignis'),
              subtitle: const Text(
                'Markieren Sie dieses Event als kritisch',
                style: TextStyle(fontSize: 12),
              ),
              value: _isCritical,
              onChanged: (value) {
                setState(() => _isCritical = value);
              },
            ),
            const Divider(),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Nachverfolgung erforderlich'),
              subtitle: const Text(
                'Dieses Event benötigt eine Nachverfolgung',
                style: TextStyle(fontSize: 12),
              ),
              value: _requiresFollowUp,
              onChanged: (value) {
                setState(() => _requiresFollowUp = value);
              },
            ),
            if (_requiresFollowUp) ...[
              const SizedBox(height: 12),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.calendar_today),
                title: Text(
                  _followUpDate != null
                      ? 'Nachverfolgung am: ${DateFormat.yMd().format(_followUpDate!)}'
                      : 'Nachverfolgungsdatum wählen',
                ),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final date = await showDatePicker(
                    context: context,
                    initialDate: _followUpDate ??
                        DateTime.now().add(const Duration(days: 7)),
                    firstDate: DateTime.now(),
                    lastDate: DateTime.now().add(const Duration(days: 365)),
                  );
                  if (date != null) {
                    setState(() => _followUpDate = date);
                  }
                },
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _saveDraft() async {
    try {
      _log.info('💾 Saving draft for execution ${widget.execution.executionId}');

      // If status is still 'allocated' or 'scheduled', start the execution first
      if (widget.execution.status == 'allocated' || widget.execution.status == 'scheduled') {
        _log.info('▶️ Starting execution (changing status to in_progress)');
        await ref.read(monitoringEventExecutionProvider.notifier).startExecution(
              widget.execution.executionId,
            );
      }

      await ref.read(monitoringEventExecutionProvider.notifier).saveDraft(
            executionId: widget.execution.executionId,
            criteriaResults: _criteriaResults,
            observations: _observations.isNotEmpty ? _observations : null,
            recommendations: _recommendations.isNotEmpty ? _recommendations : null,
            notes: _notes.isNotEmpty ? _notes : null,
            isCritical: _isCritical,
            requiresFollowUp: _requiresFollowUp,
            followUpDate: _followUpDate,
          );

      _log.info('✅ Draft saved successfully');

      // After saving, reload the execution from database to ensure widget.execution
      // contains the latest persisted data (including criteriaResultsJson)
      await ref.read(monitoringEventExecutionProvider.notifier).reloadExecution(
            widget.execution,
          );

      // Reload UI state from updated widget.execution
      setState(() {
        _loadInitialData();
        _hasUnsavedChanges = false;
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Entwurf erfolgreich gespeichert'),
            backgroundColor: Colors.blue,
          ),
        );
      }
    } catch (e) {
      _log.severe('❌ Failed to save draft: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Fehler beim Speichern: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  Future<void> _submitExecution(MonitoringEventModel? eventTemplate) async {
    if (!_formKey.currentState!.validate()) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Bitte füllen Sie alle Pflichtfelder aus'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    // Validate required criteria
    if (eventTemplate != null) {
      final requiredCriteria =
          eventTemplate.evaluationCriteria.where((c) => c.required).toList();

      final missingCriteria = requiredCriteria
          .where((c) => !_criteriaResults.containsKey(c.code))
          .toList();

      if (missingCriteria.isNotEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              'Pflichtfelder fehlen: ${missingCriteria.map((c) => c.name).join(", ")}',
            ),
            backgroundColor: Colors.red,
          ),
        );
        return;
      }
    }

    // Validate observations and recommendations are not empty
    if (_observations.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Bitte geben Sie Beobachtungen ein'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    if (_recommendations.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Bitte geben Sie Empfehlungen ein'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Event abschließen?'),
        content: const Text(
          'Möchten Sie dieses Event wirklich abschließen? '
          'Nach dem Abschluss können keine Änderungen mehr vorgenommen werden.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Abbrechen'),
          ),
          ElevatedButton(
            onPressed: () async {
              Navigator.of(context).pop(); // Close dialog

              try {
                _log.info('✅ Completing execution ${widget.execution.executionId}');

                // If status is still 'allocated' or 'scheduled', start the execution first
                if (widget.execution.status == 'allocated' || widget.execution.status == 'scheduled') {
                  _log.info('▶️ Starting execution before completion (changing status to in_progress)');
                  await ref.read(monitoringEventExecutionProvider.notifier).startExecution(
                        widget.execution.executionId,
                      );
                }

                // Extract signature from criteria results if present
                Uint8List? signature;
                for (final result in _criteriaResults.values) {
                  if (result.criteriaType == CriterionType.signature &&
                      result.additionalData != null &&
                      result.additionalData!['signature_raw'] != null) {
                    signature = result.additionalData!['signature_raw'] as Uint8List;
                    break;
                  }
                }

                // Clear unsaved changes flag before completion to allow navigation
                setState(() {
                  _hasUnsavedChanges = false;
                });

                // Submit to provider
                await ref
                    .read(monitoringEventExecutionProvider.notifier)
                    .completeExecution(
                      executionId: widget.execution.executionId,
                      criteriaResults: _criteriaResults,
                      observations: _observations,
                      recommendations: _recommendations,
                      notes: _notes.isNotEmpty ? _notes : null,
                      isCritical: _isCritical,
                      requiresFollowUp: _requiresFollowUp,
                      followUpDate: _followUpDate,
                      signature: signature,
                    );

                // Navigate back immediately after successful completion
                if (mounted) {
                  Navigator.of(context).pop(); // Return to previous screen

                  // Show success message
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text('✅ Event erfolgreich abgeschlossen'),
                      backgroundColor: Colors.green,
                      duration: Duration(seconds: 2),
                    ),
                  );
                }
              } catch (e) {
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text('Fehler beim Abschließen: $e'),
                      backgroundColor: Colors.red,
                    ),
                  );
                }
              }
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.green,
              foregroundColor: Colors.white,
            ),
            child: const Text('Ja, abschließen'),
          ),
        ],
      ),
    );
  }
}
