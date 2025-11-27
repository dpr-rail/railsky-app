import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:signature/signature.dart';

/// Signature Pad Widget for digital signatures
///
/// Provides a canvas for finger/stylus signatures with clear and export functionality
class SignaturePadWidget extends StatefulWidget {
  final Function(Uint8List?) onSignatureChanged;
  final Uint8List? initialSignature;
  final Color penColor;
  final double penStrokeWidth;
  final Color backgroundColor;
  final String clearButtonLabel;
  final String placeholder;
  final double height;

  const SignaturePadWidget({
    super.key,
    required this.onSignatureChanged,
    this.initialSignature,
    this.penColor = Colors.black,
    this.penStrokeWidth = 3.0,
    this.backgroundColor = Colors.white,
    this.clearButtonLabel = 'Löschen',
    this.placeholder = 'Bitte hier unterschreiben',
    this.height = 200.0,
  });

  @override
  State<SignaturePadWidget> createState() => _SignaturePadWidgetState();
}

class _SignaturePadWidgetState extends State<SignaturePadWidget> {
  late SignatureController _controller;
  bool _hasSignature = false;

  @override
  void initState() {
    super.initState();

    // Only initialize controller if no initial signature (editable mode)
    if (widget.initialSignature == null) {
      _controller = SignatureController(
        penStrokeWidth: widget.penStrokeWidth,
        penColor: widget.penColor,
        exportBackgroundColor: widget.backgroundColor,
        onDrawStart: () => _onDrawStart(),
        onDrawEnd: () => _onDrawEnd(),
      );
    } else {
      // Read-only mode: display existing signature
      _hasSignature = true;
    }
  }

  void _onDrawStart() {
    // Called when user starts drawing
  }

  void _onDrawEnd() async {
    // Called when user lifts finger/stylus
    if (_controller.isNotEmpty) {
      setState(() => _hasSignature = true);

      // Export signature as PNG and notify parent
      final signature = await _controller.toPngBytes();
      widget.onSignatureChanged(signature);
    } else {
      setState(() => _hasSignature = false);
      widget.onSignatureChanged(null);
    }
  }

  void _clear() {
    _controller.clear();
    setState(() => _hasSignature = false);
    widget.onSignatureChanged(null);
  }

  @override
  void dispose() {
    if (widget.initialSignature == null) {
      _controller.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Signature Canvas
        Container(
          height: widget.height,
          decoration: BoxDecoration(
            color: widget.backgroundColor,
            border: Border.all(
              color: Colors.grey.shade400,
              width: 1.5,
            ),
            borderRadius: BorderRadius.circular(8.0),
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(7.0),
            child: widget.initialSignature != null
                ? // Read-only mode: Show existing signature as image
                Image.memory(
                    widget.initialSignature!,
                    fit: BoxFit.contain,
                  )
                : // Editable mode: Show signature canvas
                Stack(
                    children: [
                      Signature(
                        controller: _controller,
                        backgroundColor: widget.backgroundColor,
                      ),

                      // Placeholder text when empty
                      if (!_hasSignature)
                        Center(
                          child: Text(
                            widget.placeholder,
                            style: TextStyle(
                              color: Colors.grey.shade400,
                              fontSize: 16,
                              fontStyle: FontStyle.italic,
                            ),
                          ),
                        ),
                    ],
                  ),
          ),
        ),

        const SizedBox(height: 8.0),

        // Clear button (only in editable mode)
        if (_hasSignature && widget.initialSignature == null)
          OutlinedButton.icon(
            onPressed: _clear,
            icon: const Icon(Icons.clear, size: 18),
            label: Text(widget.clearButtonLabel),
            style: OutlinedButton.styleFrom(
              foregroundColor: Colors.red,
              side: const BorderSide(color: Colors.red),
            ),
          ),
      ],
    );
  }
}
