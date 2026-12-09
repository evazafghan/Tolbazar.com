import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_en.dart';
import 'app_localizations_fa.dart';
import 'app_localizations_ps.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'l10n/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('en'),
    Locale('fa'),
    Locale('ps'),
  ];

  /// No description provided for @lang_ps.
  ///
  /// In en, this message translates to:
  /// **'پښتو'**
  String get lang_ps;

  /// No description provided for @lang_fa.
  ///
  /// In en, this message translates to:
  /// **'دری'**
  String get lang_fa;

  /// No description provided for @lang_en.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get lang_en;

  /// No description provided for @lang_label.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get lang_label;

  /// No description provided for @common_seeAll.
  ///
  /// In en, this message translates to:
  /// **'See all'**
  String get common_seeAll;

  /// No description provided for @common_retry.
  ///
  /// In en, this message translates to:
  /// **'Try again'**
  String get common_retry;

  /// No description provided for @common_loading.
  ///
  /// In en, this message translates to:
  /// **'Loading…'**
  String get common_loading;

  /// No description provided for @common_back.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get common_back;

  /// No description provided for @common_close.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get common_close;

  /// No description provided for @common_previous.
  ///
  /// In en, this message translates to:
  /// **'Previous'**
  String get common_previous;

  /// No description provided for @common_next.
  ///
  /// In en, this message translates to:
  /// **'Next'**
  String get common_next;

  /// No description provided for @common_pageOf.
  ///
  /// In en, this message translates to:
  /// **'Page {page} of {pages}'**
  String common_pageOf(String page, String pages);

  /// No description provided for @common_demoImage.
  ///
  /// In en, this message translates to:
  /// **'Placeholder image'**
  String get common_demoImage;

  /// No description provided for @auth_signIn.
  ///
  /// In en, this message translates to:
  /// **'Sign in'**
  String get auth_signIn;

  /// No description provided for @auth_signOut.
  ///
  /// In en, this message translates to:
  /// **'Sign out'**
  String get auth_signOut;

  /// No description provided for @auth_phone.
  ///
  /// In en, this message translates to:
  /// **'Mobile number'**
  String get auth_phone;

  /// No description provided for @auth_phoneHint.
  ///
  /// In en, this message translates to:
  /// **'Afghan mobile number, e.g. 0790 123 456'**
  String get auth_phoneHint;

  /// No description provided for @auth_sendCode.
  ///
  /// In en, this message translates to:
  /// **'Send code'**
  String get auth_sendCode;

  /// No description provided for @auth_code.
  ///
  /// In en, this message translates to:
  /// **'Verification code'**
  String get auth_code;

  /// No description provided for @auth_codeSent.
  ///
  /// In en, this message translates to:
  /// **'We sent a code by SMS to {phone}.'**
  String auth_codeSent(String phone);

  /// No description provided for @auth_verify.
  ///
  /// In en, this message translates to:
  /// **'Verify and sign in'**
  String get auth_verify;

  /// No description provided for @auth_changePhone.
  ///
  /// In en, this message translates to:
  /// **'Change number'**
  String get auth_changePhone;

  /// No description provided for @auth_resendIn.
  ///
  /// In en, this message translates to:
  /// **'Resend code in {seconds} s'**
  String auth_resendIn(String seconds);

  /// No description provided for @auth_resend.
  ///
  /// In en, this message translates to:
  /// **'Resend code'**
  String get auth_resend;

  /// No description provided for @auth_signedInAs.
  ///
  /// In en, this message translates to:
  /// **'Signed in as {phone}'**
  String auth_signedInAs(String phone);

  /// No description provided for @error_title.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong'**
  String get error_title;

  /// No description provided for @error_generic.
  ///
  /// In en, this message translates to:
  /// **'Please try again in a moment.'**
  String get error_generic;

  /// No description provided for @error_notFound.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t find that page.'**
  String get error_notFound;

  /// No description provided for @error_offline.
  ///
  /// In en, this message translates to:
  /// **'You\'re offline. Showing what we have.'**
  String get error_offline;

  /// No description provided for @error_OFFER_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'This product is no longer available.'**
  String get error_OFFER_UNAVAILABLE;

  /// No description provided for @error_INSUFFICIENT_STOCK.
  ///
  /// In en, this message translates to:
  /// **'Not enough stock for that quantity.'**
  String get error_INSUFFICIENT_STOCK;

  /// No description provided for @error_QUANTITY_LIMIT.
  ///
  /// In en, this message translates to:
  /// **'That quantity is over the per-order limit.'**
  String get error_QUANTITY_LIMIT;

  /// No description provided for @error_CART_FULL.
  ///
  /// In en, this message translates to:
  /// **'Your cart is full.'**
  String get error_CART_FULL;

  /// No description provided for @error_WISHLIST_FULL.
  ///
  /// In en, this message translates to:
  /// **'Your wishlist is full.'**
  String get error_WISHLIST_FULL;

  /// No description provided for @error_OTP_INVALID.
  ///
  /// In en, this message translates to:
  /// **'That code is not correct.'**
  String get error_OTP_INVALID;

  /// No description provided for @error_OTP_EXPIRED.
  ///
  /// In en, this message translates to:
  /// **'That code has expired. Request a new one.'**
  String get error_OTP_EXPIRED;

  /// No description provided for @error_VALIDATION_FAILED.
  ///
  /// In en, this message translates to:
  /// **'Please check what you entered.'**
  String get error_VALIDATION_FAILED;

  /// No description provided for @error_OTP_ATTEMPTS_EXCEEDED.
  ///
  /// In en, this message translates to:
  /// **'Too many wrong codes. Request a new code.'**
  String get error_OTP_ATTEMPTS_EXCEEDED;

  /// No description provided for @error_OTP_LIMIT_REACHED.
  ///
  /// In en, this message translates to:
  /// **'Too many codes requested. Please try again later.'**
  String get error_OTP_LIMIT_REACHED;

  /// No description provided for @error_OTP_RESEND_TOO_SOON.
  ///
  /// In en, this message translates to:
  /// **'Please wait before requesting another code.'**
  String get error_OTP_RESEND_TOO_SOON;

  /// No description provided for @error_RATE_LIMITED.
  ///
  /// In en, this message translates to:
  /// **'Too many attempts. Please wait and try again.'**
  String get error_RATE_LIMITED;

  /// No description provided for @error_QUOTE_EXPIRED.
  ///
  /// In en, this message translates to:
  /// **'Your checkout timed out. Please check it again.'**
  String get error_QUOTE_EXPIRED;

  /// No description provided for @error_PRICE_CHANGED.
  ///
  /// In en, this message translates to:
  /// **'A price changed. Please check your order again.'**
  String get error_PRICE_CHANGED;

  /// No description provided for @error_STOCK_CHANGED.
  ///
  /// In en, this message translates to:
  /// **'Stock changed. Please check your order again.'**
  String get error_STOCK_CHANGED;

  /// No description provided for @error_QUOTE_NOT_PLACEABLE.
  ///
  /// In en, this message translates to:
  /// **'Please fix the problems shown before placing the order.'**
  String get error_QUOTE_NOT_PLACEABLE;

  /// No description provided for @error_QUOTE_ALREADY_PLACED.
  ///
  /// In en, this message translates to:
  /// **'This order was already placed.'**
  String get error_QUOTE_ALREADY_PLACED;

  /// No description provided for @error_QUOTE_NOT_FOUND.
  ///
  /// In en, this message translates to:
  /// **'Your checkout was not found. Please start again.'**
  String get error_QUOTE_NOT_FOUND;

  /// No description provided for @error_ADDRESS_NOT_FOUND.
  ///
  /// In en, this message translates to:
  /// **'That address was not found.'**
  String get error_ADDRESS_NOT_FOUND;

  /// No description provided for @error_CART_EMPTY.
  ///
  /// In en, this message translates to:
  /// **'Your cart is empty.'**
  String get error_CART_EMPTY;

  /// No description provided for @error_PAYMENT_METHOD_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'That payment method is not available.'**
  String get error_PAYMENT_METHOD_UNAVAILABLE;

  /// No description provided for @error_CANCEL_NOT_ALLOWED.
  ///
  /// In en, this message translates to:
  /// **'This order can no longer be cancelled.'**
  String get error_CANCEL_NOT_ALLOWED;

  /// No description provided for @error_RETURN_NOT_ALLOWED.
  ///
  /// In en, this message translates to:
  /// **'This order cannot be returned.'**
  String get error_RETURN_NOT_ALLOWED;

  /// No description provided for @error_RETURN_WINDOW_CLOSED.
  ///
  /// In en, this message translates to:
  /// **'The return period has ended.'**
  String get error_RETURN_WINDOW_CLOSED;

  /// No description provided for @error_TRANSITION_NOT_ALLOWED.
  ///
  /// In en, this message translates to:
  /// **'This order has already changed. Please refresh.'**
  String get error_TRANSITION_NOT_ALLOWED;

  /// No description provided for @error_IDEMPOTENCY_IN_PROGRESS.
  ///
  /// In en, this message translates to:
  /// **'Your order is still being placed. Please wait.'**
  String get error_IDEMPOTENCY_IN_PROGRESS;

  /// No description provided for @error_OFFER_TAKEN.
  ///
  /// In en, this message translates to:
  /// **'Another driver already took this delivery.'**
  String get error_OFFER_TAKEN;

  /// No description provided for @error_OFFER_EXPIRED.
  ///
  /// In en, this message translates to:
  /// **'This offer has expired.'**
  String get error_OFFER_EXPIRED;

  /// No description provided for @error_DRIVER_AT_CAPACITY.
  ///
  /// In en, this message translates to:
  /// **'Finish a current delivery before taking another.'**
  String get error_DRIVER_AT_CAPACITY;

  /// No description provided for @error_DELIVERY_CODE_INVALID.
  ///
  /// In en, this message translates to:
  /// **'The delivery code is incorrect.'**
  String get error_DELIVERY_CODE_INVALID;

  /// No description provided for @error_DELIVERY_CODE_LOCKED.
  ///
  /// In en, this message translates to:
  /// **'Too many wrong codes. Call TolBazar support.'**
  String get error_DELIVERY_CODE_LOCKED;

  /// No description provided for @error_LOCATION_REQUIRED.
  ///
  /// In en, this message translates to:
  /// **'Share your location before going online.'**
  String get error_LOCATION_REQUIRED;

  /// No description provided for @error_DRIVER_NOT_APPROVED.
  ///
  /// In en, this message translates to:
  /// **'Your driver account is not active.'**
  String get error_DRIVER_NOT_APPROVED;

  /// No description provided for @error_PLATFORM_DRIVER_ONLY.
  ///
  /// In en, this message translates to:
  /// **'This is only for TolBazar drivers.'**
  String get error_PLATFORM_DRIVER_ONLY;

  /// No description provided for @error_SELLER_PROFILE_REQUIRED.
  ///
  /// In en, this message translates to:
  /// **'Create a seller profile first.'**
  String get error_SELLER_PROFILE_REQUIRED;

  /// No description provided for @error_SELLER_SUSPENDED.
  ///
  /// In en, this message translates to:
  /// **'Your seller account is suspended.'**
  String get error_SELLER_SUSPENDED;

  /// No description provided for @error_SELLER_COMMISSION_OWED.
  ///
  /// In en, this message translates to:
  /// **'Pay the commission you owe at a TolBazar office before listing again.'**
  String get error_SELLER_COMMISSION_OWED;

  /// No description provided for @error_AUCTION_IMAGE_REQUIRED.
  ///
  /// In en, this message translates to:
  /// **'Add at least one photo.'**
  String get error_AUCTION_IMAGE_REQUIRED;

  /// No description provided for @error_AUCTION_DURATION_INVALID.
  ///
  /// In en, this message translates to:
  /// **'That start time or duration is not allowed.'**
  String get error_AUCTION_DURATION_INVALID;

  /// No description provided for @error_SELLER_AUCTION_LIMIT.
  ///
  /// In en, this message translates to:
  /// **'You have too many open auctions.'**
  String get error_SELLER_AUCTION_LIMIT;

  /// No description provided for @error_AUCTION_STATUS_CONFLICT.
  ///
  /// In en, this message translates to:
  /// **'This auction can no longer be changed.'**
  String get error_AUCTION_STATUS_CONFLICT;

  /// No description provided for @error_AUCTION_HAS_BIDS.
  ///
  /// In en, this message translates to:
  /// **'An auction with bids cannot be cancelled.'**
  String get error_AUCTION_HAS_BIDS;

  /// No description provided for @error_AUCTION_CLOSED.
  ///
  /// In en, this message translates to:
  /// **'This auction is not taking bids.'**
  String get error_AUCTION_CLOSED;

  /// No description provided for @error_SELF_BID.
  ///
  /// In en, this message translates to:
  /// **'You cannot bid on your own auction.'**
  String get error_SELF_BID;

  /// No description provided for @error_BID_BELOW_MINIMUM.
  ///
  /// In en, this message translates to:
  /// **'Someone bid first. Bid at least the new minimum.'**
  String get error_BID_BELOW_MINIMUM;

  /// No description provided for @error_BID_TOO_HIGH.
  ///
  /// In en, this message translates to:
  /// **'That bid looks too high. Please check the amount.'**
  String get error_BID_TOO_HIGH;

  /// No description provided for @error_ALREADY_HIGHEST_BIDDER.
  ///
  /// In en, this message translates to:
  /// **'You already have the highest bid.'**
  String get error_ALREADY_HIGHEST_BIDDER;

  /// No description provided for @error_PHONE_NOT_VERIFIED.
  ///
  /// In en, this message translates to:
  /// **'Verify your phone number first.'**
  String get error_PHONE_NOT_VERIFIED;

  /// No description provided for @error_ACCOUNT_NOT_ACTIVE.
  ///
  /// In en, this message translates to:
  /// **'Your account is not active.'**
  String get error_ACCOUNT_NOT_ACTIVE;

  /// No description provided for @error_AUCTION_PARTY_ONLY.
  ///
  /// In en, this message translates to:
  /// **'Only the buyer or the seller can do this.'**
  String get error_AUCTION_PARTY_ONLY;

  /// No description provided for @error_TRANSACTION_STATUS_CONFLICT.
  ///
  /// In en, this message translates to:
  /// **'This sale has already moved on.'**
  String get error_TRANSACTION_STATUS_CONFLICT;

  /// No description provided for @error_ALREADY_HANDED_OVER.
  ///
  /// In en, this message translates to:
  /// **'The item was already handed over.'**
  String get error_ALREADY_HANDED_OVER;

  /// No description provided for @error_FULFILLMENT_NOT_OFFERED.
  ///
  /// In en, this message translates to:
  /// **'This auction does not offer that handover.'**
  String get error_FULFILLMENT_NOT_OFFERED;

  /// No description provided for @error_PAYMENT_NOT_YET_DUE.
  ///
  /// In en, this message translates to:
  /// **'The buyer still has time to collect it.'**
  String get error_PAYMENT_NOT_YET_DUE;

  /// No description provided for @error_IMAGE_LIMIT_REACHED.
  ///
  /// In en, this message translates to:
  /// **'You have added the most photos allowed.'**
  String get error_IMAGE_LIMIT_REACHED;

  /// No description provided for @error_IMAGE_TYPE_NOT_ALLOWED.
  ///
  /// In en, this message translates to:
  /// **'Use a JPEG, PNG or WebP photo.'**
  String get error_IMAGE_TYPE_NOT_ALLOWED;

  /// No description provided for @error_IMAGE_UNREADABLE.
  ///
  /// In en, this message translates to:
  /// **'That photo could not be read. Try another one.'**
  String get error_IMAGE_UNREADABLE;

  /// No description provided for @error_IMAGE_DIMENSIONS_INVALID.
  ///
  /// In en, this message translates to:
  /// **'That photo is too small or too large.'**
  String get error_IMAGE_DIMENSIONS_INVALID;

  /// No description provided for @error_STARS_INSUFFICIENT.
  ///
  /// In en, this message translates to:
  /// **'You don\'t have enough Stars for this.'**
  String get error_STARS_INSUFFICIENT;

  /// No description provided for @error_STARS_WALLET_FROZEN.
  ///
  /// In en, this message translates to:
  /// **'Your Stars are on hold. Please contact support.'**
  String get error_STARS_WALLET_FROZEN;

  /// No description provided for @error_REWARD_NOT_FOUND.
  ///
  /// In en, this message translates to:
  /// **'This reward is no longer available.'**
  String get error_REWARD_NOT_FOUND;

  /// No description provided for @error_REWARD_OUT_OF_STOCK.
  ///
  /// In en, this message translates to:
  /// **'This reward has run out.'**
  String get error_REWARD_OUT_OF_STOCK;

  /// No description provided for @error_COUPON_NOT_FOUND.
  ///
  /// In en, this message translates to:
  /// **'This coupon can\'t be found.'**
  String get error_COUPON_NOT_FOUND;

  /// No description provided for @error_COUPON_USED.
  ///
  /// In en, this message translates to:
  /// **'This coupon has already been used.'**
  String get error_COUPON_USED;

  /// No description provided for @error_COUPON_EXPIRED.
  ///
  /// In en, this message translates to:
  /// **'This coupon has expired.'**
  String get error_COUPON_EXPIRED;

  /// No description provided for @error_COUPON_MIN_ORDER.
  ///
  /// In en, this message translates to:
  /// **'Your order is below this coupon\'s minimum.'**
  String get error_COUPON_MIN_ORDER;

  /// No description provided for @error_RATING_NOT_ELIGIBLE.
  ///
  /// In en, this message translates to:
  /// **'You can rate this only after the order is completed (or delivered, for the courier).'**
  String get error_RATING_NOT_ELIGIBLE;

  /// No description provided for @error_RATING_WINDOW_CLOSED.
  ///
  /// In en, this message translates to:
  /// **'The time to rate this order has passed.'**
  String get error_RATING_WINDOW_CLOSED;

  /// No description provided for @error_RATING_EXISTS.
  ///
  /// In en, this message translates to:
  /// **'You have already rated this. You can change your rating instead.'**
  String get error_RATING_EXISTS;

  /// No description provided for @error_RATING_NOT_EDITABLE.
  ///
  /// In en, this message translates to:
  /// **'This rating can no longer be changed.'**
  String get error_RATING_NOT_EDITABLE;

  /// No description provided for @error_RATING_OWN_STORE.
  ///
  /// In en, this message translates to:
  /// **'You cannot rate a store you work for.'**
  String get error_RATING_OWN_STORE;

  /// No description provided for @error_RATING_COMMENT_CONTACT.
  ///
  /// In en, this message translates to:
  /// **'Please remove phone numbers, links and e-mail addresses.'**
  String get error_RATING_COMMENT_CONTACT;

  /// No description provided for @error_RATING_CATEGORY_UNKNOWN.
  ///
  /// In en, this message translates to:
  /// **'One of the rating topics is not valid.'**
  String get error_RATING_CATEGORY_UNKNOWN;

  /// No description provided for @error_RATING_REPORTED.
  ///
  /// In en, this message translates to:
  /// **'You have already reported this rating.'**
  String get error_RATING_REPORTED;

  /// No description provided for @error_OFFER_ENQUIRY_ONLY.
  ///
  /// In en, this message translates to:
  /// **'This item is sold by enquiry: contact the store.'**
  String get error_OFFER_ENQUIRY_ONLY;

  /// No description provided for @error_AUCTION_DETAILS_REQUIRED.
  ///
  /// In en, this message translates to:
  /// **'Add the details this category needs (for example the year of a vehicle or the area of a property).'**
  String get error_AUCTION_DETAILS_REQUIRED;

  /// No description provided for @driver_appName.
  ///
  /// In en, this message translates to:
  /// **'TolBazar Driver'**
  String get driver_appName;

  /// No description provided for @driver_signInIntro.
  ///
  /// In en, this message translates to:
  /// **'For TolBazar drivers and store drivers. Sign in with your mobile number.'**
  String get driver_signInIntro;

  /// No description provided for @driver_notApproved.
  ///
  /// In en, this message translates to:
  /// **'This number is not an approved driver yet. Apply to drive in the TolBazar app, or ask your store to add you.'**
  String get driver_notApproved;

  /// No description provided for @driver_online.
  ///
  /// In en, this message translates to:
  /// **'Online'**
  String get driver_online;

  /// No description provided for @driver_offline.
  ///
  /// In en, this message translates to:
  /// **'Offline'**
  String get driver_offline;

  /// No description provided for @driver_onlineHint.
  ///
  /// In en, this message translates to:
  /// **'You get delivery offers near you while online.'**
  String get driver_onlineHint;

  /// No description provided for @driver_offlineHint.
  ///
  /// In en, this message translates to:
  /// **'Go online to receive delivery offers.'**
  String get driver_offlineHint;

  /// No description provided for @driver_locationNeeded.
  ///
  /// In en, this message translates to:
  /// **'Allow location access to go online and deliver.'**
  String get driver_locationNeeded;

  /// No description provided for @driver_suspended.
  ///
  /// In en, this message translates to:
  /// **'Your driver account is suspended. Contact TolBazar support.'**
  String get driver_suspended;

  /// No description provided for @driver_storeDriverFor.
  ///
  /// In en, this message translates to:
  /// **'Driver for {store}'**
  String driver_storeDriverFor(String store);

  /// No description provided for @driver_offersTitle.
  ///
  /// In en, this message translates to:
  /// **'New offers'**
  String get driver_offersTitle;

  /// No description provided for @driver_noOffers.
  ///
  /// In en, this message translates to:
  /// **'No offers right now. New jobs near you appear here.'**
  String get driver_noOffers;

  /// No description provided for @driver_jobsTitle.
  ///
  /// In en, this message translates to:
  /// **'My deliveries'**
  String get driver_jobsTitle;

  /// No description provided for @driver_noJobs.
  ///
  /// In en, this message translates to:
  /// **'No active deliveries.'**
  String get driver_noJobs;

  /// No description provided for @driver_earn.
  ///
  /// In en, this message translates to:
  /// **'You earn {amount}'**
  String driver_earn(String amount);

  /// No description provided for @driver_collect.
  ///
  /// In en, this message translates to:
  /// **'Collect {amount} in cash'**
  String driver_collect(String amount);

  /// No description provided for @driver_trip.
  ///
  /// In en, this message translates to:
  /// **'Trip {km} km'**
  String driver_trip(String km);

  /// No description provided for @driver_toPickup.
  ///
  /// In en, this message translates to:
  /// **'Store {km} km away'**
  String driver_toPickup(String km);

  /// No description provided for @driver_secondsLeft.
  ///
  /// In en, this message translates to:
  /// **'{seconds} s left'**
  String driver_secondsLeft(String seconds);

  /// No description provided for @driver_accept.
  ///
  /// In en, this message translates to:
  /// **'Accept'**
  String get driver_accept;

  /// No description provided for @driver_decline.
  ///
  /// In en, this message translates to:
  /// **'Decline'**
  String get driver_decline;

  /// No description provided for @driver_accepted.
  ///
  /// In en, this message translates to:
  /// **'The delivery is yours.'**
  String get driver_accepted;

  /// No description provided for @driver_earnings.
  ///
  /// In en, this message translates to:
  /// **'Earnings'**
  String get driver_earnings;

  /// No description provided for @driver_refresh.
  ///
  /// In en, this message translates to:
  /// **'Refresh'**
  String get driver_refresh;

  /// No description provided for @driver_job_title.
  ///
  /// In en, this message translates to:
  /// **'Delivery {number}'**
  String driver_job_title(String number);

  /// No description provided for @driver_job_pickup.
  ///
  /// In en, this message translates to:
  /// **'Pick up at'**
  String get driver_job_pickup;

  /// No description provided for @driver_job_dropoff.
  ///
  /// In en, this message translates to:
  /// **'Deliver to'**
  String get driver_job_dropoff;

  /// No description provided for @driver_job_call.
  ///
  /// In en, this message translates to:
  /// **'Call'**
  String get driver_job_call;

  /// No description provided for @driver_job_cash.
  ///
  /// In en, this message translates to:
  /// **'Cash to collect'**
  String get driver_job_cash;

  /// No description provided for @driver_job_earning.
  ///
  /// In en, this message translates to:
  /// **'Your earning'**
  String get driver_job_earning;

  /// No description provided for @driver_job_arrivedPickup.
  ///
  /// In en, this message translates to:
  /// **'I\'m at the store'**
  String get driver_job_arrivedPickup;

  /// No description provided for @driver_job_pickedUp.
  ///
  /// In en, this message translates to:
  /// **'I have the order'**
  String get driver_job_pickedUp;

  /// No description provided for @driver_job_arrivedDropoff.
  ///
  /// In en, this message translates to:
  /// **'I\'m at the customer'**
  String get driver_job_arrivedDropoff;

  /// No description provided for @driver_job_code.
  ///
  /// In en, this message translates to:
  /// **'Customer\'s delivery code'**
  String get driver_job_code;

  /// No description provided for @driver_job_codeHint.
  ///
  /// In en, this message translates to:
  /// **'Ask the customer for the 6-digit code when you hand over the order.'**
  String get driver_job_codeHint;

  /// No description provided for @driver_job_deliver.
  ///
  /// In en, this message translates to:
  /// **'Confirm delivery'**
  String get driver_job_deliver;

  /// No description provided for @driver_job_delivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered. Thank you!'**
  String get driver_job_delivered;

  /// No description provided for @driver_job_wrongCode.
  ///
  /// In en, this message translates to:
  /// **'Wrong code. Tries left: {attempts}'**
  String driver_job_wrongCode(String attempts);

  /// No description provided for @driver_job_fail.
  ///
  /// In en, this message translates to:
  /// **'Can\'t deliver'**
  String get driver_job_fail;

  /// No description provided for @driver_job_failTitle.
  ///
  /// In en, this message translates to:
  /// **'Why could the order not be delivered?'**
  String get driver_job_failTitle;

  /// No description provided for @driver_job_failNote.
  ///
  /// In en, this message translates to:
  /// **'Details'**
  String get driver_job_failNote;

  /// No description provided for @driver_job_failConfirm.
  ///
  /// In en, this message translates to:
  /// **'Return the order to the store'**
  String get driver_job_failConfirm;

  /// No description provided for @driver_job_failed.
  ///
  /// In en, this message translates to:
  /// **'Take the order back to the store.'**
  String get driver_job_failed;

  /// No description provided for @driver_job_release.
  ///
  /// In en, this message translates to:
  /// **'Hand back this delivery'**
  String get driver_job_release;

  /// No description provided for @driver_job_released.
  ///
  /// In en, this message translates to:
  /// **'The delivery was handed back.'**
  String get driver_job_released;

  /// No description provided for @driver_job_map.
  ///
  /// In en, this message translates to:
  /// **'Map of the pickup and drop-off'**
  String get driver_job_map;

  /// No description provided for @driver_status_pending.
  ///
  /// In en, this message translates to:
  /// **'Waiting for the store'**
  String get driver_status_pending;

  /// No description provided for @driver_status_offering.
  ///
  /// In en, this message translates to:
  /// **'Looking for a driver'**
  String get driver_status_offering;

  /// No description provided for @driver_status_assigned.
  ///
  /// In en, this message translates to:
  /// **'Go to the store'**
  String get driver_status_assigned;

  /// No description provided for @driver_status_picked_up.
  ///
  /// In en, this message translates to:
  /// **'On the way to the customer'**
  String get driver_status_picked_up;

  /// No description provided for @driver_status_delivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get driver_status_delivered;

  /// No description provided for @driver_status_failed.
  ///
  /// In en, this message translates to:
  /// **'Not delivered'**
  String get driver_status_failed;

  /// No description provided for @driver_status_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get driver_status_cancelled;

  /// No description provided for @driver_failReason_customer_unreachable.
  ///
  /// In en, this message translates to:
  /// **'Customer not reachable'**
  String get driver_failReason_customer_unreachable;

  /// No description provided for @driver_failReason_customer_refused.
  ///
  /// In en, this message translates to:
  /// **'Customer refused the order'**
  String get driver_failReason_customer_refused;

  /// No description provided for @driver_failReason_address_not_found.
  ///
  /// In en, this message translates to:
  /// **'Address not found'**
  String get driver_failReason_address_not_found;

  /// No description provided for @driver_failReason_vehicle_problem.
  ///
  /// In en, this message translates to:
  /// **'Vehicle problem'**
  String get driver_failReason_vehicle_problem;

  /// No description provided for @driver_failReason_other.
  ///
  /// In en, this message translates to:
  /// **'Other reason'**
  String get driver_failReason_other;

  /// No description provided for @driver_earningsPending.
  ///
  /// In en, this message translates to:
  /// **'Waiting for payout'**
  String get driver_earningsPending;

  /// No description provided for @driver_earningsHint.
  ///
  /// In en, this message translates to:
  /// **'Earnings are paid out by TolBazar. Cash you collect is handed over to TolBazar.'**
  String get driver_earningsHint;

  /// No description provided for @driver_earningsNone.
  ///
  /// In en, this message translates to:
  /// **'No earnings yet.'**
  String get driver_earningsNone;

  /// No description provided for @driver_deliveries.
  ///
  /// In en, this message translates to:
  /// **'Deliveries: {count}'**
  String driver_deliveries(String count);

  /// No description provided for @driver_cashCollected.
  ///
  /// In en, this message translates to:
  /// **'Cash collected'**
  String get driver_cashCollected;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['en', 'fa', 'ps'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'en':
      return AppLocalizationsEn();
    case 'fa':
      return AppLocalizationsFa();
    case 'ps':
      return AppLocalizationsPs();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
