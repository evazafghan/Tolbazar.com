import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n/app_localizations.dart';
import '../state/driver_session.dart';

/// Makes the [DriverSession] available to the tree and rebuilds dependents when it changes.
class SessionScope extends InheritedNotifier<DriverSession> {
  const SessionScope({super.key, required DriverSession session, required super.child}) : super(notifier: session);

  static DriverSession of(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<SessionScope>()!.notifier!;

  static DriverSession read(BuildContext context) => context.getInheritedWidgetOfExactType<SessionScope>()!.notifier!;
}

extension TbContext on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this);
  DriverSession get session => SessionScope.of(this);
  DriverSession get readSession => SessionScope.read(this);
  Locale get locale => Localizations.localeOf(this);

  /// Numbers with Pashto/Dari digits in ps/fa.
  String digits(Object n) => localDigits(n, locale);

  /// Metres as kilometres with one decimal (local digits).
  String km(int metres) => digits((metres / 1000).toStringAsFixed(1));

  /// A store or business name: plain text, or a {ps, fa, en} map from the API.
  String name(Object? value) => value is String ? value : pickName(value, locale.languageCode);

  /// User-facing text for an API error code (never the raw code or server text).
  String errorText(Object error) {
    final l = l10n;
    if (error is! ApiException) return l.error_generic;
    return switch (error.code) {
      'NETWORK' => l.error_offline,
      'OTP_INVALID' => l.error_OTP_INVALID,
      'OTP_EXPIRED' => l.error_OTP_EXPIRED,
      'OTP_ATTEMPTS_EXCEEDED' => l.error_OTP_ATTEMPTS_EXCEEDED,
      'OTP_LIMIT_REACHED' => l.error_OTP_LIMIT_REACHED,
      'OTP_RESEND_TOO_SOON' => l.error_OTP_RESEND_TOO_SOON,
      'RATE_LIMITED' => l.error_RATE_LIMITED,
      'VALIDATION_FAILED' => l.error_VALIDATION_FAILED,
      'TRANSITION_NOT_ALLOWED' => l.error_TRANSITION_NOT_ALLOWED,
      'OFFER_TAKEN' => l.error_OFFER_TAKEN,
      'OFFER_EXPIRED' => l.error_OFFER_EXPIRED,
      'DRIVER_AT_CAPACITY' => l.error_DRIVER_AT_CAPACITY,
      'DELIVERY_CODE_INVALID' => l.error_DELIVERY_CODE_INVALID,
      'DELIVERY_CODE_LOCKED' => l.error_DELIVERY_CODE_LOCKED,
      'LOCATION_REQUIRED' => l.error_LOCATION_REQUIRED,
      'DRIVER_NOT_APPROVED' => l.driver_notApproved,
      'PLATFORM_DRIVER_ONLY' => l.error_PLATFORM_DRIVER_ONLY,
      _ when error.status == 404 => l.error_notFound,
      _ => l.error_generic,
    };
  }

  void toast(String message) => ScaffoldMessenger.of(this)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}
