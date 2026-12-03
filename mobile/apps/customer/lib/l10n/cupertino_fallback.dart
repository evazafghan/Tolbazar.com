import 'package:flutter/cupertino.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

/// Flutter ships Material strings for Pashto but no Cupertino ones (copy / paste / select
/// all in iOS-style menus). For ps we use the Dari (fa) Cupertino strings: same script and
/// direction, and widely read in Afghanistan. Listed for native-speaker review.
class CupertinoFallbackDelegate
    extends LocalizationsDelegate<CupertinoLocalizations> {
  const CupertinoFallbackDelegate();

  static const _fallback = {'ps': Locale('fa')};

  @override
  bool isSupported(Locale locale) =>
      _fallback.containsKey(locale.languageCode) &&
      !GlobalCupertinoLocalizations.delegate.isSupported(locale);

  @override
  Future<CupertinoLocalizations> load(Locale locale) =>
      GlobalCupertinoLocalizations.delegate.load(
        _fallback[locale.languageCode]!,
      );

  @override
  bool shouldReload(CupertinoFallbackDelegate old) => false;
}
