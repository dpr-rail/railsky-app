/// Likert Scale Definitions for Evaluation Criteria
///
/// Provides predefined Likert scale options with German labels
library;

/// Likert scale option
class LikertOption {
  final int value;
  final String label;
  final String? description;

  const LikertOption({
    required this.value,
    required this.label,
    this.description,
  });
}

/// Likert scale definition
class LikertScale {
  final String type;
  final List<LikertOption> options;

  const LikertScale({
    required this.type,
    required this.options,
  });

  /// Get option by value
  LikertOption? getOption(int value) {
    try {
      return options.firstWhere((opt) => opt.value == value);
    } catch (e) {
      return null;
    }
  }

  /// Get option label by value
  String? getLabel(int value) {
    return getOption(value)?.label;
  }
}

/// All available Likert scales
class LikertScales {
  /// 5-Point Agreement Scale (Zustimmung)
  static const LikertScale agreement5 = LikertScale(
    type: '5',
    options: [
      LikertOption(
        value: 1,
        label: 'Stimme überhaupt nicht zu',
        description: 'Völlige Ablehnung',
      ),
      LikertOption(
        value: 2,
        label: 'Stimme nicht zu',
        description: 'Ablehnung',
      ),
      LikertOption(
        value: 3,
        label: 'Neutral',
        description: 'Weder Zustimmung noch Ablehnung',
      ),
      LikertOption(
        value: 4,
        label: 'Stimme zu',
        description: 'Zustimmung',
      ),
      LikertOption(
        value: 5,
        label: 'Stimme voll und ganz zu',
        description: 'Völlige Zustimmung',
      ),
    ],
  );

  /// 7-Point Agreement Scale (Zustimmung)
  static const LikertScale agreement7 = LikertScale(
    type: '7',
    options: [
      LikertOption(value: 1, label: 'Stimme überhaupt nicht zu'),
      LikertOption(value: 2, label: 'Stimme nicht zu'),
      LikertOption(value: 3, label: 'Stimme eher nicht zu'),
      LikertOption(value: 4, label: 'Neutral'),
      LikertOption(value: 5, label: 'Stimme eher zu'),
      LikertOption(value: 6, label: 'Stimme zu'),
      LikertOption(value: 7, label: 'Stimme voll und ganz zu'),
    ],
  );

  /// 5-Point Satisfaction Scale (Zufriedenheit)
  static const LikertScale satisfaction5 = LikertScale(
    type: 'satisfaction_5',
    options: [
      LikertOption(
        value: 1,
        label: 'Sehr unzufrieden',
        description: 'Völlig unzufrieden',
      ),
      LikertOption(
        value: 2,
        label: 'Unzufrieden',
        description: 'Nicht zufrieden',
      ),
      LikertOption(
        value: 3,
        label: 'Neutral',
        description: 'Weder zufrieden noch unzufrieden',
      ),
      LikertOption(
        value: 4,
        label: 'Zufrieden',
        description: 'Zufrieden',
      ),
      LikertOption(
        value: 5,
        label: 'Sehr zufrieden',
        description: 'Völlig zufrieden',
      ),
    ],
  );

  /// 5-Point Frequency Scale (Häufigkeit)
  static const LikertScale frequency5 = LikertScale(
    type: 'frequency_5',
    options: [
      LikertOption(
        value: 1,
        label: 'Nie',
        description: 'Niemals',
      ),
      LikertOption(
        value: 2,
        label: 'Selten',
        description: 'Gelegentlich',
      ),
      LikertOption(
        value: 3,
        label: 'Manchmal',
        description: 'Ab und zu',
      ),
      LikertOption(
        value: 4,
        label: 'Oft',
        description: 'Häufig',
      ),
      LikertOption(
        value: 5,
        label: 'Immer',
        description: 'Ständig',
      ),
    ],
  );

  /// 5-Point Quality Scale (Qualität)
  static const LikertScale quality5 = LikertScale(
    type: 'quality_5',
    options: [
      LikertOption(
        value: 1,
        label: 'Sehr schlecht',
        description: 'Mangelhaft',
      ),
      LikertOption(
        value: 2,
        label: 'Schlecht',
        description: 'Ungenügend',
      ),
      LikertOption(
        value: 3,
        label: 'Befriedigend',
        description: 'Ausreichend',
      ),
      LikertOption(
        value: 4,
        label: 'Gut',
        description: 'Gut',
      ),
      LikertOption(
        value: 5,
        label: 'Sehr gut',
        description: 'Ausgezeichnet',
      ),
    ],
  );

  /// Get Likert scale by type
  static LikertScale? getScale(String type) {
    switch (type) {
      case '5':
        return agreement5;
      case '7':
        return agreement7;
      case 'satisfaction_5':
        return satisfaction5;
      case 'frequency_5':
        return frequency5;
      case 'quality_5':
        return quality5;
      default:
        return null;
    }
  }

  /// Get all available scale types
  static List<String> get allScaleTypes => [
        '5',
        '7',
        'satisfaction_5',
        'frequency_5',
        'quality_5',
      ];

  /// Get scale type display name
  static String getScaleTypeName(String type) {
    switch (type) {
      case '5':
        return '5-Punkt Zustimmungsskala';
      case '7':
        return '7-Punkt Zustimmungsskala';
      case 'satisfaction_5':
        return '5-Punkt Zufriedenheitsskala';
      case 'frequency_5':
        return '5-Punkt Häufigkeitsskala';
      case 'quality_5':
        return '5-Punkt Qualitätsskala';
      default:
        return 'Unbekannter Skalatyp';
    }
  }
}
