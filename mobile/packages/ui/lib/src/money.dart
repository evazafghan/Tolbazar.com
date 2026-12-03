import 'dart:ui' show Locale;

import 'digits.dart';

/// Formats an amount in minor units (AFN has 100 puls) exactly like the website
/// (web/packages/i18n formatMoney, ICU): puls only when non-zero, integer maths only.
/// Prefer the API's own `formatted` string; use this only for amounts the app derives
/// (e.g. how much more is needed to reach a store's minimum order).
String formatMoney(int minor, String currency, Locale locale) {
  final arabic = isArabicScript(locale);
  final abs = minor.abs();
  final major = abs ~/ 100, fraction = abs % 100;
  final digits = major.toString();
  final group = arabic ? '٬' : ',';
  final buf = StringBuffer();
  for (var i = 0; i < digits.length; i++) {
    if (i > 0 && (digits.length - i) % 3 == 0) buf.write(group);
    buf.write(digits[i]);
  }
  if (fraction != 0) buf..write(arabic ? '٫' : '.')..write(fraction.toString().padLeft(2, '0'));
  final symbol = arabic && currency == 'AFN' ? '؋' : currency;
  final sign = minor >= 0
      ? ''
      : switch (locale.languageCode) { 'ps' => '‎-‎', 'fa' => '‎−', _ => '-' };
  return localDigits('$sign$symbol $buf', locale);
}
