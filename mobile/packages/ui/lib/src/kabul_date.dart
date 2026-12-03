import 'dart:ui' show Locale;

import 'digits.dart';

/// Afghanistan is UTC+4:30 all year (no daylight saving).
const kabulOffset = Duration(hours: 4, minutes: 30);

/// A Solar Hijri (Jalali) calendar date.
typedef JalaliDate = ({int year, int month, int day});

const _psMonths = ['وری', 'غویی', 'غبرگولی', 'چنگاښ', 'زمری', 'وږی', 'تله', 'لړم', 'لیندۍ', 'مرغومی', 'سلواغه', 'کب'];
const _faMonths = ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبلهٔ', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'];
const _enMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/// The calendar day in Kabul for an instant.
DateTime kabulDay(DateTime instant) => instant.toUtc().add(kabulOffset);

/// Medium date in Kabul time, as the website shows it (web/packages/i18n formatDate):
/// ps "۱۴۰۵ لیندۍ ۱۲", fa "۱۲ قوس ۱۴۰۵" (Solar Hijri, Afghan month names), en "Dec 3, 2026".
String formatKabulDate(DateTime instant, Locale locale) {
  final k = kabulDay(instant);
  switch (locale.languageCode) {
    case 'ps':
      final j = toJalali(k.year, k.month, k.day);
      return localDigits('${j.year} ${_psMonths[j.month - 1]} ${j.day}', locale);
    case 'fa':
      final j = toJalali(k.year, k.month, k.day);
      return localDigits('${j.day} ${_faMonths[j.month - 1]} ${j.year}', locale);
    default:
      return '${_enMonths[k.month - 1]} ${k.day}, ${k.year}';
  }
}

// Gregorian → Jalali, the arithmetic algorithm used by jalaali-js (valid for Jalali years
// -61 to 3177). Integer maths only; `~/` and `remainder` truncate like the original.
const _breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

JalaliDate toJalali(int gy, int gm, int gd) => _d2j(_g2d(gy, gm, gd));

({int leap, int gy, int march}) _jalCal(int jy) {
  final gy = jy + 621;
  var leapJ = -14, jp = _breaks[0], jump = 0;
  if (jy < jp || jy >= _breaks.last) throw RangeError.value(jy, 'jy', 'outside the supported Jalali years');
  for (var i = 1; i < _breaks.length; i++) {
    final jm = _breaks[i];
    jump = jm - jp;
    if (jy < jm) break;
    leapJ += (jump ~/ 33) * 8 + (jump.remainder(33)) ~/ 4;
    jp = jm;
  }
  var n = jy - jp;
  leapJ += (n ~/ 33) * 8 + (n.remainder(33) + 3) ~/ 4;
  if (jump.remainder(33) == 4 && jump - n == 4) leapJ += 1;
  final leapG = gy ~/ 4 - ((gy ~/ 100 + 1) * 3) ~/ 4 - 150;
  final march = 20 + leapJ - leapG;
  if (jump - n < 6) n = n - jump + ((jump + 4) ~/ 33) * 33;
  var leap = ((n + 1).remainder(33) - 1).remainder(4);
  if (leap == -1) leap = 4;
  return (leap: leap, gy: gy, march: march);
}

int _g2d(int gy, int gm, int gd) {
  var d = ((gy + (gm - 8) ~/ 6 + 100100) * 1461) ~/ 4 + (153 * ((gm + 9).remainder(12)) + 2) ~/ 5 + gd - 34840408;
  d = d - (((gy + 100100 + (gm - 8) ~/ 6) ~/ 100) * 3) ~/ 4 + 752;
  return d;
}

int _d2gYear(int jdn) {
  var j = 4 * jdn + 139361631;
  j = j + (((4 * jdn + 183187720) ~/ 146097) * 3) ~/ 4 * 4 - 3908;
  final i = (j.remainder(1461) ~/ 4) * 5 + 308;
  final gm = (i ~/ 153).remainder(12) + 1;
  return j ~/ 1461 - 100100 + (8 - gm) ~/ 6;
}

JalaliDate _d2j(int jdn) {
  final gy = _d2gYear(jdn);
  var jy = gy - 621;
  final r = _jalCal(jy);
  var k = jdn - _g2d(gy, 3, r.march);
  if (k >= 0) {
    if (k <= 185) return (year: jy, month: 1 + k ~/ 31, day: k.remainder(31) + 1);
    k -= 186;
  } else {
    jy -= 1;
    k += 179;
    if (r.leap == 1) k += 1;
  }
  return (year: jy, month: 7 + k ~/ 30, day: k.remainder(30) + 1);
}
