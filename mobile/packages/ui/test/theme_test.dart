import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

void main() {
  for (final code in ['ps', 'fa']) {
    test('$code: Vazirmatn, line-height 1.7, Afghani-sign fallback', () {
      final t = TbTheme.light(Locale(code)).textTheme;
      for (final s in [t.bodyMedium!, t.titleLarge!, t.labelLarge!]) {
        expect(s.height, 1.7);
        expect(s.fontFamily, 'packages/tolbazar_ui/Vazirmatn');
        expect(s.fontFamilyFallback, contains('packages/tolbazar_ui/TbAfghaniSign'));
      }
    });
  }

  test('en: platform font, line-height 1.5, still has the ؋ fallback', () {
    final s = TbTheme.light(const Locale('en')).textTheme.bodyMedium!;
    expect(s.height, 1.5);
    expect(s.fontFamily, isNot(contains('Vazirmatn'))); // platform default
    expect(s.fontFamilyFallback, contains('packages/tolbazar_ui/TbAfghaniSign'));
  });

  test('colours come from the tokens; filled buttons use primary-dark', () {
    final theme = TbTheme.light(const Locale('ps'));
    expect(theme.colorScheme.primary, TbColors.primaryDark);
    expect(theme.colorScheme.error, TbColors.danger);
    expect(theme.scaffoldBackgroundColor, TbColors.background);
  });

  test('white on primary-dark meets WCAG AA (4.5:1)', () {
    double lum(Color c) => c.computeLuminance();
    final ratio = (lum(TbColors.onPrimary) + 0.05) / (lum(TbColors.primaryDark) + 0.05);
    expect(ratio, greaterThanOrEqualTo(4.5));
  });
}
