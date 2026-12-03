import 'dart:ui' show Locale;

/// Pashto and Dari (ps, fa) are written in Arabic script.
bool isArabicScript(Locale locale) => locale.languageCode == 'ps' || locale.languageCode == 'fa';

const _extendedArabicIndic = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

/// Shows ASCII digits in [text] as Pashto/Dari digits (۰–۹) for ps and fa; unchanged for en.
/// Same rule as the web (`arabext` numbering system).
String localDigits(Object text, Locale locale) {
  final s = text.toString();
  if (!isArabicScript(locale)) return s;
  return s.replaceAllMapped(RegExp('[0-9]'), (m) => _extendedArabicIndic[m[0]!.codeUnitAt(0) - 48]);
}

/// Accepts digits typed in any script (Pashto/Dari, Arabic-Indic, ASCII) and returns ASCII.
String asciiDigits(String text) => text.replaceAllMapped(RegExp('[۰-۹٠-٩]'), (m) {
      final c = m[0]!.codeUnitAt(0);
      return String.fromCharCode(48 + (c >= 0x06F0 ? c - 0x06F0 : c - 0x0660));
    });

/// Whole-percent discount, rounded down (never overstates a discount). Integer maths only.
int discountPercent(int currentMinor, int compareAtMinor) {
  if (compareAtMinor <= 0 || currentMinor >= compareAtMinor) return 0;
  return ((compareAtMinor - currentMinor) * 100) ~/ compareAtMinor;
}
