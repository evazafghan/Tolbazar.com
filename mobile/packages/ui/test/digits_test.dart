import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

void main() {
  test('Pashto and Dari use extended Arabic-Indic digits; English keeps ASCII', () {
    expect(localDigits('Page 12 of 30', const Locale('ps')), 'Page ۱۲ of ۳۰');
    expect(localDigits(1250, const Locale('fa')), '۱۲۵۰');
    expect(localDigits(1250, const Locale('en')), '1250');
  });

  test('typed digits in any script become ASCII', () {
    expect(asciiDigits('۰۷۹۰ ١٢٣ 456'), '0790 123 456');
  });

  test('discount percent is whole, rounded down, integer-only', () {
    expect(discountPercent(9000, 10000), 10);
    expect(discountPercent(6667, 10000), 33);
    expect(discountPercent(10000, 10000), 0);
    expect(discountPercent(12000, 10000), 0);
    expect(discountPercent(100, 0), 0);
  });
}
