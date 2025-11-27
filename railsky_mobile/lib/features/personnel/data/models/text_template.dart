/// Represents a text template (Textbaustein) for observations or recommendations
/// Used to insert pre-defined text snippets during event execution
class TextTemplate {
  final String label;
  final String text;

  TextTemplate({
    required this.label,
    required this.text,
  });

  factory TextTemplate.fromJson(Map<String, dynamic> json) {
    return TextTemplate(
      label: json['label'] as String,
      text: json['text'] as String,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'label': label,
      'text': text,
    };
  }

  @override
  String toString() {
    return 'TextTemplate(label: $label, text: ${text.length > 50 ? '${text.substring(0, 50)}...' : text})';
  }
}
