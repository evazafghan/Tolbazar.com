import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

void main() {
  // Expected strings produced by the website's formatMoney (ICU), byte for byte.
  const expected = {
    'ps': ['؋ ۰', '؋ ۰٫۵۰', '؋ ۴۰۰', '؋ ۱۲٬۵۰۰', '؋ ۱۲٬۵۰۰٫۵۰', '؋ ۱٬۲۳۴٬۵۶۷٫۸۹', '‎-‎؋ ۴۰۰'],
    'fa': ['؋ ۰', '؋ ۰٫۵۰', '؋ ۴۰۰', '؋ ۱۲٬۵۰۰', '؋ ۱۲٬۵۰۰٫۵۰', '؋ ۱٬۲۳۴٬۵۶۷٫۸۹', '‎−؋ ۴۰۰'],
    'en': ['AFN 0', 'AFN 0.50', 'AFN 400', 'AFN 12,500', 'AFN 12,500.50', 'AFN 1,234,567.89', '-AFN 400'],
  };
  const amounts = [0, 50, 40000, 1250000, 1250050, 123456789, -40000];
  expected.forEach((code, strings) {
    test('$code matches the website', () {
      for (final (i, amount) in amounts.indexed) {
        expect(formatMoney(amount, 'AFN', Locale(code)), strings[i], reason: '$amount');
      }
    });
  });
}
