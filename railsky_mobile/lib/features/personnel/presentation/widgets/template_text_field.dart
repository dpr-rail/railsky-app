import 'package:flutter/material.dart';
import '../../data/models/text_template.dart';

/// Text field with template insertion support
///
/// Allows users to type text or insert predefined templates (Textbausteine)
class TemplateTextField extends StatefulWidget {
  final String label;
  final String? hint;
  final List<TextTemplate> templates;
  final Function(String) onChanged;
  final String? initialValue;
  final int maxLines;
  final int? minLines;
  final bool required;
  final TextInputType keyboardType;

  const TemplateTextField({
    super.key,
    required this.label,
    this.hint,
    required this.templates,
    required this.onChanged,
    this.initialValue,
    this.maxLines = 5,
    this.minLines,
    this.required = false,
    this.keyboardType = TextInputType.multiline,
  });

  @override
  State<TemplateTextField> createState() => _TemplateTextFieldState();
}

class _TemplateTextFieldState extends State<TemplateTextField> {
  late TextEditingController _controller;
  final FocusNode _focusNode = FocusNode();

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.initialValue ?? '');
    _controller.addListener(_onTextChanged);
  }

  void _onTextChanged() {
    widget.onChanged(_controller.text);
  }

  @override
  void dispose() {
    _controller.removeListener(_onTextChanged);
    _controller.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  /// Insert template text at cursor position or append if no cursor
  void _insertTemplate(TextTemplate template) {
    final currentText = _controller.text;
    final cursorPosition = _controller.selection.baseOffset;

    String newText;
    int newCursorPosition;

    if (cursorPosition >= 0 && cursorPosition <= currentText.length) {
      // Insert at cursor position
      final before = currentText.substring(0, cursorPosition);
      final after = currentText.substring(cursorPosition);

      // Add separator if text exists before cursor
      final separator = before.isNotEmpty ? '\n\n' : '';

      newText = before + separator + template.text + after;
      newCursorPosition = (before + separator + template.text).length;
    } else {
      // Append at end
      final separator = currentText.isNotEmpty ? '\n\n' : '';
      newText = currentText + separator + template.text;
      newCursorPosition = newText.length;
    }

    _controller.value = TextEditingValue(
      text: newText,
      selection: TextSelection.collapsed(offset: newCursorPosition),
    );

    // Refocus on text field
    _focusNode.requestFocus();
  }

  /// Show template selection dialog
  void _showTemplateDialog() {
    if (widget.templates.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Keine Textbausteine verfügbar'),
          duration: Duration(seconds: 2),
        ),
      );
      return;
    }

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Textbaustein auswählen'),
        contentPadding: const EdgeInsets.symmetric(vertical: 12),
        content: SizedBox(
          width: double.maxFinite,
          child: ListView.builder(
            shrinkWrap: true,
            itemCount: widget.templates.length,
            itemBuilder: (context, index) {
              final template = widget.templates[index];
              return ListTile(
                title: Text(
                  template.label,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                subtitle: Text(
                  template.text.length > 100
                      ? '${template.text.substring(0, 100)}...'
                      : template.text,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 12,
                    color: Colors.grey.shade700,
                  ),
                ),
                onTap: () {
                  Navigator.of(context).pop();
                  _insertTemplate(template);
                },
              );
            },
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Abbrechen'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Label with required indicator
        Row(
          children: [
            Text(
              widget.label,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w500,
              ),
            ),
            if (widget.required)
              const Text(
                ' *',
                style: TextStyle(
                  color: Colors.red,
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                ),
              ),
          ],
        ),

        const SizedBox(height: 8),

        // Text field
        TextField(
          controller: _controller,
          focusNode: _focusNode,
          maxLines: widget.maxLines,
          minLines: widget.minLines,
          keyboardType: widget.keyboardType,
          decoration: InputDecoration(
            hintText: widget.hint,
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8.0),
            ),
            filled: true,
            fillColor: Colors.grey.shade50,
            contentPadding: const EdgeInsets.all(12),
          ),
        ),

        const SizedBox(height: 8),

        // Template button
        if (widget.templates.isNotEmpty)
          OutlinedButton.icon(
            onPressed: _showTemplateDialog,
            icon: const Icon(Icons.library_books, size: 18),
            label: Text(
              'Textbaustein einfügen (${widget.templates.length})',
            ),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            ),
          ),
      ],
    );
  }
}
