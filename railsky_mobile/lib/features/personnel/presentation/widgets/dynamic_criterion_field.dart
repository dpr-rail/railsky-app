import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../data/models/evaluation_criterion.dart';
import '../../data/models/criteria_result.dart';
import '../../../../core/utils/likert_scales.dart';
import 'signature_pad_widget.dart';

/// Dynamic form field that renders based on criterion type
///
/// Supports all 10 criterion types with appropriate UI controls
class DynamicCriterionField extends StatefulWidget {
  final EvaluationCriterion criterion;
  final Function(CriteriaResult?) onChanged;
  final CriteriaResult? initialValue;

  const DynamicCriterionField({
    super.key,
    required this.criterion,
    required this.onChanged,
    this.initialValue,
  });

  @override
  State<DynamicCriterionField> createState() => _DynamicCriterionFieldState();
}

class _DynamicCriterionFieldState extends State<DynamicCriterionField> {
  // State variables for different field types
  double? _scoreValue;
  String? _textValue;
  DateTime? _timestampValue;
  bool? _booleanValue;
  List<String> _selectedOptions = [];
  String? _noteValue;
  Uint8List? _signatureValue;
  int? _likertValue;

  @override
  void initState() {
    super.initState();
    _loadInitialValue();
  }

  @override
  void didUpdateWidget(DynamicCriterionField oldWidget) {
    super.didUpdateWidget(oldWidget);
    // Only reload if the criterion itself changed (different code)
    // Don't reload when initialValue changes due to user input (would cause infinite loop)
    if (oldWidget.criterion.code != widget.criterion.code) {
      _loadInitialValue();
    }
  }

  void _loadInitialValue() {
    if (widget.initialValue == null) {
      print('🔍 DynamicCriterionField[${widget.criterion.code}]: No initialValue');
      return;
    }

    final initial = widget.initialValue!;
    print('🔍 DynamicCriterionField[${widget.criterion.code}]: Loading initialValue type=${initial.criteriaType.value}');

    switch (initial.criteriaType) {
      case CriterionType.score:
        _scoreValue = initial.score;
        print('🔍   → Loaded score: $_scoreValue (maxScore: ${initial.maxScore})');
        break;
      case CriterionType.likert:
        if (initial.textValue != null) {
          _likertValue = int.tryParse(initial.textValue!);
        }
        break;
      case CriterionType.timestamp:
        _timestampValue = initial.timestampValue;
        break;
      case CriterionType.checkbox:
        _booleanValue = initial.booleanValue;
        break;
      case CriterionType.checkboxGroup:
        if (initial.additionalData != null &&
            initial.additionalData!['selected_options'] != null) {
          _selectedOptions =
              List<String>.from(initial.additionalData!['selected_options']);
        }
        break;
      case CriterionType.select:
      case CriterionType.radioGroup:
      case CriterionType.text:
        _textValue = initial.textValue;
        break;
      case CriterionType.selectWithNote:
        if (initial.additionalData != null &&
            initial.additionalData!['selected_options'] != null) {
          _selectedOptions =
              List<String>.from(initial.additionalData!['selected_options']);
        }
        _noteValue = initial.noteValue;
        break;
      case CriterionType.signature:
        // Load signature from additionalData
        if (initial.additionalData != null &&
            initial.additionalData!['signature_raw'] != null) {
          _signatureValue = initial.additionalData!['signature_raw'] as Uint8List;
        }
        break;
    }
  }

  void _emitResult(CriteriaResult? result) {
    widget.onChanged(result);
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.symmetric(vertical: 8.0),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Criterion header
            Row(
              children: [
                Expanded(
                  child: Text(
                    widget.criterion.name,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                if (widget.criterion.required)
                  const Text(
                    '*',
                    style: TextStyle(
                      color: Colors.red,
                      fontSize: 20,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
              ],
            ),

            // Description
            if (widget.criterion.description != null) ...[
              const SizedBox(height: 4),
              Text(
                widget.criterion.description!,
                style: TextStyle(
                  fontSize: 13,
                  color: Colors.grey.shade600,
                  fontStyle: FontStyle.italic,
                ),
              ),
            ],

            const SizedBox(height: 12),

            // Dynamic field based on type
            _buildFieldByType(),
          ],
        ),
      ),
    );
  }

  Widget _buildFieldByType() {
    switch (widget.criterion.type) {
      case CriterionType.score:
        return _buildScoreField();
      case CriterionType.likert:
        return _buildLikertField();
      case CriterionType.timestamp:
        return _buildTimestampField();
      case CriterionType.checkbox:
        return _buildCheckboxField();
      case CriterionType.checkboxGroup:
        return _buildCheckboxGroupField();
      case CriterionType.select:
        return _buildSelectField();
      case CriterionType.radioGroup:
        return _buildRadioGroupField();
      case CriterionType.text:
        return _buildTextField();
      case CriterionType.selectWithNote:
        return _buildSelectWithNoteField();
      case CriterionType.signature:
        return _buildSignatureField();
    }
  }

  // 1. Score Field (0 to max_score) - only whole numbers
  Widget _buildScoreField() {
    final maxScore = widget.criterion.maxScore ?? 100;
    final currentScore = _scoreValue ?? 0;
    final roundedScore = currentScore.round().toDouble();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text('Punkte: ${roundedScore.toInt()}'),
            Text('von ${maxScore.toInt()}'),
          ],
        ),
        Slider(
          value: roundedScore,
          min: 0,
          max: maxScore,
          divisions: maxScore.toInt(), // One division per whole number
          label: roundedScore.toInt().toString(),
          onChanged: (value) {
            final wholeValue = value.round().toDouble();
            setState(() => _scoreValue = wholeValue);
            _emitResult(CriteriaResult.score(
              name: widget.criterion.name,
              code: widget.criterion.code,
              score: wholeValue,
              maxScore: maxScore,
            ));
          },
        ),
      ],
    );
  }

  // 2. Likert Scale Field
  Widget _buildLikertField() {
    final scaleType = widget.criterion.likertScale ?? '5';
    final scale = LikertScales.getScale(scaleType);

    if (scale == null) {
      return Text('Ungültiger Skalatyp: $scaleType',
          style: const TextStyle(color: Colors.red));
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          LikertScales.getScaleTypeName(scaleType),
          style: TextStyle(
            fontSize: 13,
            color: Colors.grey.shade700,
          ),
        ),
        const SizedBox(height: 8),
        ...scale.options.map((option) {
          return RadioListTile<int>(
            title: Text(option.label),
            subtitle: option.description != null
                ? Text(
                    option.description!,
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  )
                : null,
            value: option.value,
            groupValue: _likertValue,
            onChanged: (value) {
              setState(() => _likertValue = value);
              _emitResult(CriteriaResult.text(
                name: widget.criterion.name,
                code: widget.criterion.code,
                type: CriterionType.likert,
                value: value.toString(),
              ));
            },
            dense: true,
            contentPadding: EdgeInsets.zero,
          );
        }).toList(),
      ],
    );
  }

  // 3. Timestamp Field
  Widget _buildTimestampField() {
    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: const Icon(Icons.calendar_today),
      title: Text(
        _timestampValue != null
            ? DateFormat.yMd().add_Hm().format(_timestampValue!)
            : 'Datum/Uhrzeit wählen',
      ),
      trailing: const Icon(Icons.chevron_right),
      onTap: () async {
        final date = await showDatePicker(
          context: context,
          initialDate: _timestampValue ?? DateTime.now(),
          firstDate: DateTime(2000),
          lastDate: DateTime(2100),
        );

        if (date != null && mounted) {
          final time = await showTimePicker(
            context: context,
            initialTime: _timestampValue != null
                ? TimeOfDay.fromDateTime(_timestampValue!)
                : TimeOfDay.now(),
          );

          if (time != null) {
            final timestamp = DateTime(
              date.year,
              date.month,
              date.day,
              time.hour,
              time.minute,
            );

            setState(() => _timestampValue = timestamp);
            _emitResult(CriteriaResult.timestamp(
              name: widget.criterion.name,
              code: widget.criterion.code,
              timestamp: timestamp,
            ));
          }
        }
      },
    );
  }

  // 4. Single Checkbox
  Widget _buildCheckboxField() {
    return CheckboxListTile(
      contentPadding: EdgeInsets.zero,
      title: const Text('Ja / Nein'),
      value: _booleanValue ?? false,
      onChanged: (value) {
        setState(() => _booleanValue = value);
        _emitResult(CriteriaResult.checkbox(
          name: widget.criterion.name,
          code: widget.criterion.code,
          value: value ?? false,
        ));
      },
    );
  }

  // 5. Checkbox Group
  Widget _buildCheckboxGroupField() {
    final options = widget.criterion.options ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: options.map((option) {
        final isSelected = _selectedOptions.contains(option);
        return CheckboxListTile(
          contentPadding: EdgeInsets.zero,
          title: Text(option),
          value: isSelected,
          onChanged: (checked) {
            setState(() {
              if (checked == true) {
                _selectedOptions.add(option);
              } else {
                _selectedOptions.remove(option);
              }
            });

            _emitResult(CriteriaResult.checkboxGroup(
              name: widget.criterion.name,
              code: widget.criterion.code,
              selectedOptions: List.from(_selectedOptions),
            ));
          },
          dense: true,
        );
      }).toList(),
    );
  }

  // 6. Dropdown Select
  Widget _buildSelectField() {
    final options = widget.criterion.options ?? [];

    return DropdownButtonFormField<String>(
      value: _textValue,
      decoration: const InputDecoration(
        border: OutlineInputBorder(),
        contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      ),
      hint: const Text('Bitte wählen...'),
      items: options.map((option) {
        return DropdownMenuItem(
          value: option,
          child: Text(option),
        );
      }).toList(),
      onChanged: (value) {
        setState(() => _textValue = value);
        if (value != null) {
          _emitResult(CriteriaResult.text(
            name: widget.criterion.name,
            code: widget.criterion.code,
            type: CriterionType.select,
            value: value,
          ));
        }
      },
    );
  }

  // 7. Radio Group
  Widget _buildRadioGroupField() {
    final options = widget.criterion.options ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: options.map((option) {
        return RadioListTile<String>(
          contentPadding: EdgeInsets.zero,
          title: Text(option),
          value: option,
          groupValue: _textValue,
          onChanged: (value) {
            setState(() => _textValue = value);
            if (value != null) {
              _emitResult(CriteriaResult.text(
                name: widget.criterion.name,
                code: widget.criterion.code,
                type: CriterionType.radioGroup,
                value: value,
              ));
            }
          },
          dense: true,
        );
      }).toList(),
    );
  }

  // 8. Free Text Area
  Widget _buildTextField() {
    return TextField(
      maxLines: 4,
      decoration: const InputDecoration(
        border: OutlineInputBorder(),
        hintText: 'Bitte Eingabe...',
        contentPadding: EdgeInsets.all(12),
      ),
      onChanged: (value) {
        setState(() => _textValue = value);
        _emitResult(CriteriaResult.text(
          name: widget.criterion.name,
          code: widget.criterion.code,
          type: CriterionType.text,
          value: value,
        ));
      },
      controller: TextEditingController(text: _textValue),
    );
  }

  // 9. Select with Note (Checkboxes + Note field)
  Widget _buildSelectWithNoteField() {
    final options = widget.criterion.options ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Checkboxes
        ...options.map((option) {
          final isSelected = _selectedOptions.contains(option);
          return CheckboxListTile(
            contentPadding: EdgeInsets.zero,
            title: Text(option),
            value: isSelected,
            onChanged: (checked) {
              setState(() {
                if (checked == true) {
                  _selectedOptions.add(option);
                } else {
                  _selectedOptions.remove(option);
                }
              });

              _emitResult(CriteriaResult.selectWithNote(
                name: widget.criterion.name,
                code: widget.criterion.code,
                selectedOptions: List.from(_selectedOptions),
                note: _noteValue,
              ));
            },
            dense: true,
          );
        }).toList(),

        const SizedBox(height: 12),

        // Note field
        TextField(
          maxLines: 3,
          decoration: const InputDecoration(
            border: OutlineInputBorder(),
            labelText: 'Zusätzliche Anmerkungen',
            hintText: 'Optional...',
            contentPadding: EdgeInsets.all(12),
          ),
          onChanged: (value) {
            setState(() => _noteValue = value);
            _emitResult(CriteriaResult.selectWithNote(
              name: widget.criterion.name,
              code: widget.criterion.code,
              selectedOptions: List.from(_selectedOptions),
              note: value.isEmpty ? null : value,
            ));
          },
          controller: TextEditingController(text: _noteValue),
        ),
      ],
    );
  }

  // 10. Signature Pad
  Widget _buildSignatureField() {
    return SignaturePadWidget(
      key: ValueKey(widget.criterion.code), // Prevent rebuild issues
      initialSignature: _signatureValue, // Pass loaded signature
      onSignatureChanged: (signature) {
        setState(() => _signatureValue = signature);

        // Emit signature as CriteriaResult
        // Note: Signature will be encrypted by the provider when saving
        if (signature != null && signature.isNotEmpty) {
          _emitResult(CriteriaResult(
            criteriaName: widget.criterion.name,
            criteriaCode: widget.criterion.code,
            criteriaType: CriterionType.signature,
            additionalData: {
              'signature_raw': signature, // Will be handled by parent
            },
          ));
        } else {
          _emitResult(null);
        }
      },
      placeholder: 'Bitte unterschreiben',
    );
  }
}
