import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../l10n/app_localizations.dart';
import '../state/app_session.dart';

/// Makes the [AppSession] available to the tree and rebuilds dependents when it changes.
class SessionScope extends InheritedNotifier<AppSession> {
  const SessionScope({
    super.key,
    required AppSession session,
    required super.child,
  }) : super(notifier: session);

  static AppSession of(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<SessionScope>()!.notifier!;

  /// Without subscribing (for callbacks).
  static AppSession read(BuildContext context) =>
      context.getInheritedWidgetOfExactType<SessionScope>()!.notifier!;
}

extension TbContext on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this);
  AppSession get session => SessionScope.of(this);
  AppSession get readSession => SessionScope.read(this);
  Locale get locale => Localizations.localeOf(this);

  /// Numbers with Pashto/Dari digits in ps/fa.
  String digits(Object n) => localDigits(n, locale);

  /// User-facing text for an API error code (never the raw code or server text).
  String errorText(Object error) {
    final l = l10n;
    if (error is! ApiException) return l.error_generic;
    return switch (error.code) {
      'NETWORK' => l.error_offline,
      'OFFER_UNAVAILABLE' => l.error_OFFER_UNAVAILABLE,
      'OFFER_ENQUIRY_ONLY' => l.error_OFFER_ENQUIRY_ONLY,
      'AUCTION_DETAILS_REQUIRED' => l.error_AUCTION_DETAILS_REQUIRED,
      'INSUFFICIENT_STOCK' => l.error_INSUFFICIENT_STOCK,
      'QUANTITY_LIMIT' => l.error_QUANTITY_LIMIT,
      'CART_FULL' => l.error_CART_FULL,
      'WISHLIST_FULL' => l.error_WISHLIST_FULL,
      'OTP_INVALID' => l.error_OTP_INVALID,
      'OTP_EXPIRED' => l.error_OTP_EXPIRED,
      'OTP_ATTEMPTS_EXCEEDED' => l.error_OTP_ATTEMPTS_EXCEEDED,
      'OTP_LIMIT_REACHED' => l.error_OTP_LIMIT_REACHED,
      'OTP_RESEND_TOO_SOON' => l.error_OTP_RESEND_TOO_SOON,
      'RATE_LIMITED' => l.error_RATE_LIMITED,
      'VALIDATION_FAILED' => l.error_VALIDATION_FAILED,
      'QUOTE_EXPIRED' => l.error_QUOTE_EXPIRED,
      'PRICE_CHANGED' => l.error_PRICE_CHANGED,
      'STOCK_CHANGED' => l.error_STOCK_CHANGED,
      'QUOTE_NOT_PLACEABLE' => l.error_QUOTE_NOT_PLACEABLE,
      'QUOTE_ALREADY_PLACED' => l.error_QUOTE_ALREADY_PLACED,
      'QUOTE_NOT_FOUND' => l.error_QUOTE_NOT_FOUND,
      'ADDRESS_NOT_FOUND' => l.error_ADDRESS_NOT_FOUND,
      'CART_EMPTY' => l.error_CART_EMPTY,
      'PAYMENT_METHOD_UNAVAILABLE' => l.error_PAYMENT_METHOD_UNAVAILABLE,
      'CANCEL_NOT_ALLOWED' => l.error_CANCEL_NOT_ALLOWED,
      'RETURN_NOT_ALLOWED' => l.error_RETURN_NOT_ALLOWED,
      'RETURN_WINDOW_CLOSED' => l.error_RETURN_WINDOW_CLOSED,
      'TRANSITION_NOT_ALLOWED' => l.error_TRANSITION_NOT_ALLOWED,
      'IDEMPOTENCY_IN_PROGRESS' => l.error_IDEMPOTENCY_IN_PROGRESS,
      'SELLER_PROFILE_REQUIRED' => l.error_SELLER_PROFILE_REQUIRED,
      'SELLER_SUSPENDED' => l.error_SELLER_SUSPENDED,
      'SELLER_COMMISSION_OWED' => l.error_SELLER_COMMISSION_OWED,
      'AUCTION_STATUS_CONFLICT' => l.error_AUCTION_STATUS_CONFLICT,
      'AUCTION_CLOSED' => l.error_AUCTION_CLOSED,
      'SELF_BID' => l.error_SELF_BID,
      'BID_BELOW_MINIMUM' => l.error_BID_BELOW_MINIMUM,
      'BID_TOO_HIGH' => l.error_BID_TOO_HIGH,
      'ALREADY_HIGHEST_BIDDER' => l.error_ALREADY_HIGHEST_BIDDER,
      'PHONE_NOT_VERIFIED' => l.error_PHONE_NOT_VERIFIED,
      'ACCOUNT_NOT_ACTIVE' => l.error_ACCOUNT_NOT_ACTIVE,
      'AUCTION_PARTY_ONLY' => l.error_AUCTION_PARTY_ONLY,
      'TRANSACTION_STATUS_CONFLICT' => l.error_TRANSACTION_STATUS_CONFLICT,
      'ALREADY_HANDED_OVER' => l.error_ALREADY_HANDED_OVER,
      'FULFILLMENT_NOT_OFFERED' => l.error_FULFILLMENT_NOT_OFFERED,
      'PAYMENT_NOT_YET_DUE' => l.error_PAYMENT_NOT_YET_DUE,
      'STARS_INSUFFICIENT' => l.error_STARS_INSUFFICIENT,
      'STARS_WALLET_FROZEN' => l.error_STARS_WALLET_FROZEN,
      'REWARD_NOT_FOUND' => l.error_REWARD_NOT_FOUND,
      'REWARD_OUT_OF_STOCK' => l.error_REWARD_OUT_OF_STOCK,
      'COUPON_NOT_FOUND' => l.error_COUPON_NOT_FOUND,
      'COUPON_USED' => l.error_COUPON_USED,
      'COUPON_EXPIRED' => l.error_COUPON_EXPIRED,
      'COUPON_MIN_ORDER' => l.error_COUPON_MIN_ORDER,
      'RATING_NOT_ELIGIBLE' => l.error_RATING_NOT_ELIGIBLE,
      'RATING_WINDOW_CLOSED' => l.error_RATING_WINDOW_CLOSED,
      'RATING_EXISTS' => l.error_RATING_EXISTS,
      'RATING_NOT_EDITABLE' => l.error_RATING_NOT_EDITABLE,
      'RATING_OWN_STORE' => l.error_RATING_OWN_STORE,
      'RATING_COMMENT_CONTACT' => l.error_RATING_COMMENT_CONTACT,
      'RATING_CATEGORY_UNKNOWN' => l.error_RATING_CATEGORY_UNKNOWN,
      'RATING_REPORTED' => l.error_RATING_REPORTED,
      _ when error.status == 404 => l.error_notFound,
      _ => l.error_generic,
    };
  }

  void toast(String message) => ScaffoldMessenger.of(this)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}
