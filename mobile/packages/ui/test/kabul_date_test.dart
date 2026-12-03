import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

void main() {
  // Expected values produced by ICU (Node Intl, persian calendar, Asia/Kabul), the same
  // engine the website uses, so web and app show the same dates.
  final cases = {
    '2026-03-20T19:29:00Z': (year: 1404, month: 12, day: 29), // 23:59 in Kabul
    '2026-03-20T19:31:00Z': (year: 1405, month: 1, day: 1), // Nowruz, 00:01 in Kabul
    '2026-12-03T10:00:00Z': (year: 1405, month: 9, day: 12),
    '2024-03-19T20:00:00Z': (year: 1403, month: 1, day: 1),
    '2025-03-20T12:00:00Z': (year: 1403, month: 12, day: 30), // leap year
    '2000-02-29T00:00:00Z': (year: 1378, month: 12, day: 10),
    '2030-12-31T23:59:00Z': (year: 1409, month: 10, day: 11),
  };
  cases.forEach((iso, expected) {
    test('$iso is $expected in Kabul', () {
      final k = kabulDay(DateTime.parse(iso));
      expect(toJalali(k.year, k.month, k.day), expected);
    });
  });

  test('medium dates match the website output', () {
    final d = DateTime.parse('2026-12-03T10:00:00Z');
    expect(formatKabulDate(d, const Locale('ps')), '۱۴۰۵ لیندۍ ۱۲');
    expect(formatKabulDate(d, const Locale('fa')), '۱۲ قوس ۱۴۰۵');
    expect(formatKabulDate(d, const Locale('en')), 'Dec 3, 2026');
    // 20:30 UTC is already the next day in Kabul.
    expect(formatKabulDate(DateTime.parse('2026-12-03T20:30:00Z'), const Locale('en')), 'Dec 4, 2026');
  });

  test('every day for 40 years maps to a valid, consecutive Jalali date', () {
    var prev = toJalali(1999, 12, 31);
    for (var d = DateTime.utc(2000); d.isBefore(DateTime.utc(2040)); d = d.add(const Duration(days: 1))) {
      final j = toJalali(d.year, d.month, d.day);
      final consecutive = (j.year == prev.year && j.month == prev.month && j.day == prev.day + 1) ||
          (j.year == prev.year && j.month == prev.month + 1 && j.day == 1) ||
          (j.year == prev.year + 1 && j.month == 1 && j.day == 1 && prev.month == 12);
      expect(consecutive, isTrue, reason: '$d → $j after $prev');
      prev = j;
    }
  });
}
