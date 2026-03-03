import 'dart:async';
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
  final bool readOnly;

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
    this.readOnly = false,
  });

  @override
  State<SignaturePadWidget> createState() => _SignaturePadWidgetState();
}

class _SignaturePadWidgetState extends State<SignaturePadWidget> {
  late SignatureController _controller;
  bool _hasSignature = false;
  bool _showInitialSignature = true; // Show saved signature until user clears it
  Timer? _exportTimer;

  @override
  void initState() {
    super.initState();

    // Initialize controller (always, even with initialSignature for editing)
    _controller = SignatureController(
      penStrokeWidth: widget.penStrokeWidth,
      penColor: widget.penColor,
      exportBackgroundColor: widget.backgroundColor,
      onDrawStart: () => _onDrawStart(),
      onDrawEnd: () => _onDrawEnd(),
    );

    // If initial signature exists, mark as having signature
    if (widget.initialSignature != null) {
      _hasSignature = true;
      _showInitialSignature = true;
    }
  }

  void _onDrawStart() {
    // Called when user starts drawing
    // Cancel any pending export to allow multi-stroke signatures
    _exportTimer?.cancel();
  }

  void _onDrawEnd() {
    // Called when user lifts finger/stylus
    if (_controller.isNotEmpty) {
      setState(() => _hasSignature = true);

      // Delay export by 1 second to allow multi-stroke signatures
      // If user starts drawing again within 1 second, timer is cancelled
      _exportTimer?.cancel();
      _exportTimer = Timer(const Duration(seconds: 1), () async {
        final signature = await _controller.toPngBytes();
        widget.onSignatureChanged(signature);
      });
    } else {
      setState(() => _hasSignature = false);
      widget.onSignatureChanged(null);
    }
  }

  void _clear() {
    _controller.clear();
    setState(() {
      _hasSignature = false;
      _showInitialSignature = false; // Hide initial signature when cleared
    });
    widget.onSignatureChanged(null);
    _exportTimer?.cancel();
  }

  @override
  void dispose() {
    _exportTimer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    // If readOnly and has initialSignature, show image only
    if (widget.readOnly && widget.initialSignature != null) {
      return Container(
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
          child: Image.memory(
            widget.initialSignature!,
            fit: BoxFit.contain,
          ),
        ),
      );
    }

    // Editable mode (with or without initialSignature)
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Signature Canvas with clear button overlay
        Stack(
          children: [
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
                child: _showInitialSignature && widget.initialSignature != null
                    ? // Show saved signature image until user clears it
                    Image.memory(
                        widget.initialSignature!,
                        fit: BoxFit.contain,
                      )
                    : // Show signature canvas for drawing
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

            // Clear button as floating action button (top-right corner)
            if (_hasSignature || (_showInitialSignature && widget.initialSignature != null))
              Positioned(
                top: 8,
                right: 8,
                child: Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: _clear,
                    borderRadius: BorderRadius.circular(20),
                    child: Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.red, width: 1.5),
                      ),
                      child: Icon(
                        Icons.delete_outline,
                        color: Colors.red.shade700,
                        size: 24,
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ],
    );
  }
}
