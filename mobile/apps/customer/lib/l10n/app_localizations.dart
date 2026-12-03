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

  /// No description provided for @app_name.
  ///
  /// In en, this message translates to:
  /// **'TolBazar'**
  String get app_name;

  /// No description provided for @app_tagline.
  ///
  /// In en, this message translates to:
  /// **'Everything Afghanistan sells, in one bazaar'**
  String get app_tagline;

  /// No description provided for @app_skipToContent.
  ///
  /// In en, this message translates to:
  /// **'Skip to content'**
  String get app_skipToContent;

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

  /// No description provided for @nav_home.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get nav_home;

  /// No description provided for @nav_categories.
  ///
  /// In en, this message translates to:
  /// **'Categories'**
  String get nav_categories;

  /// No description provided for @nav_cart.
  ///
  /// In en, this message translates to:
  /// **'Cart'**
  String get nav_cart;

  /// No description provided for @nav_wishlist.
  ///
  /// In en, this message translates to:
  /// **'Wishlist'**
  String get nav_wishlist;

  /// No description provided for @nav_account.
  ///
  /// In en, this message translates to:
  /// **'Account'**
  String get nav_account;

  /// No description provided for @nav_search.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get nav_search;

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

  /// No description provided for @home_heroTitle.
  ///
  /// In en, this message translates to:
  /// **'Shop from stores across Afghanistan'**
  String get home_heroTitle;

  /// No description provided for @home_heroSubtitle.
  ///
  /// In en, this message translates to:
  /// **'Compare prices, pick up nearby or get it delivered.'**
  String get home_heroSubtitle;

  /// No description provided for @home_categories.
  ///
  /// In en, this message translates to:
  /// **'Shop by category'**
  String get home_categories;

  /// No description provided for @home_latest.
  ///
  /// In en, this message translates to:
  /// **'New arrivals'**
  String get home_latest;

  /// No description provided for @home_deals.
  ///
  /// In en, this message translates to:
  /// **'On sale now'**
  String get home_deals;

  /// No description provided for @search_placeholder.
  ///
  /// In en, this message translates to:
  /// **'Search products and stores'**
  String get search_placeholder;

  /// No description provided for @search_title.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get search_title;

  /// No description provided for @search_resultsFor.
  ///
  /// In en, this message translates to:
  /// **'Results for “{query}”'**
  String search_resultsFor(String query);

  /// No description provided for @search_noResults.
  ///
  /// In en, this message translates to:
  /// **'No products match your search.'**
  String get search_noResults;

  /// No description provided for @search_noResultsHint.
  ///
  /// In en, this message translates to:
  /// **'Check the spelling or try a broader word.'**
  String get search_noResultsHint;

  /// No description provided for @search_sort.
  ///
  /// In en, this message translates to:
  /// **'Sort'**
  String get search_sort;

  /// No description provided for @search_sortRelevance.
  ///
  /// In en, this message translates to:
  /// **'Best match'**
  String get search_sortRelevance;

  /// No description provided for @search_sortPriceAsc.
  ///
  /// In en, this message translates to:
  /// **'Price: low to high'**
  String get search_sortPriceAsc;

  /// No description provided for @search_sortPriceDesc.
  ///
  /// In en, this message translates to:
  /// **'Price: high to low'**
  String get search_sortPriceDesc;

  /// No description provided for @search_sortNewest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get search_sortNewest;

  /// No description provided for @search_inStockOnly.
  ///
  /// In en, this message translates to:
  /// **'In stock only'**
  String get search_inStockOnly;

  /// No description provided for @search_allCategories.
  ///
  /// In en, this message translates to:
  /// **'All categories'**
  String get search_allCategories;

  /// No description provided for @search_apply.
  ///
  /// In en, this message translates to:
  /// **'Apply'**
  String get search_apply;

  /// No description provided for @product_addToCart.
  ///
  /// In en, this message translates to:
  /// **'Add to cart'**
  String get product_addToCart;

  /// No description provided for @product_added.
  ///
  /// In en, this message translates to:
  /// **'Added to cart'**
  String get product_added;

  /// No description provided for @product_inStock.
  ///
  /// In en, this message translates to:
  /// **'In stock'**
  String get product_inStock;

  /// No description provided for @product_outOfStock.
  ///
  /// In en, this message translates to:
  /// **'Out of stock'**
  String get product_outOfStock;

  /// No description provided for @product_lowStock.
  ///
  /// In en, this message translates to:
  /// **'Only a few left'**
  String get product_lowStock;

  /// No description provided for @product_soldBy.
  ///
  /// In en, this message translates to:
  /// **'Sold by {store}'**
  String product_soldBy(String store);

  /// No description provided for @product_condition_new.
  ///
  /// In en, this message translates to:
  /// **'New'**
  String get product_condition_new;

  /// No description provided for @product_condition_used.
  ///
  /// In en, this message translates to:
  /// **'Used'**
  String get product_condition_used;

  /// No description provided for @product_condition_refurbished.
  ///
  /// In en, this message translates to:
  /// **'Refurbished'**
  String get product_condition_refurbished;

  /// No description provided for @product_maxPerOrder.
  ///
  /// In en, this message translates to:
  /// **'Limit {max} per order'**
  String product_maxPerOrder(String max);

  /// No description provided for @product_saleEnds.
  ///
  /// In en, this message translates to:
  /// **'Sale ends {date}'**
  String product_saleEnds(String date);

  /// No description provided for @product_description.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get product_description;

  /// No description provided for @product_quantity.
  ///
  /// In en, this message translates to:
  /// **'Quantity'**
  String get product_quantity;

  /// No description provided for @product_save.
  ///
  /// In en, this message translates to:
  /// **'Save to wishlist'**
  String get product_save;

  /// No description provided for @product_saved.
  ///
  /// In en, this message translates to:
  /// **'Saved'**
  String get product_saved;

  /// No description provided for @product_discount.
  ///
  /// In en, this message translates to:
  /// **'-{percent}%'**
  String product_discount(String percent);

  /// No description provided for @store_products.
  ///
  /// In en, this message translates to:
  /// **'Products'**
  String get store_products;

  /// No description provided for @store_minOrder.
  ///
  /// In en, this message translates to:
  /// **'Minimum order {amount}'**
  String store_minOrder(String amount);

  /// No description provided for @store_pickup.
  ///
  /// In en, this message translates to:
  /// **'Pickup'**
  String get store_pickup;

  /// No description provided for @store_platformDelivery.
  ///
  /// In en, this message translates to:
  /// **'TolBazar delivery'**
  String get store_platformDelivery;

  /// No description provided for @store_vendorDelivery.
  ///
  /// In en, this message translates to:
  /// **'Store delivery'**
  String get store_vendorDelivery;

  /// No description provided for @store_prepTime.
  ///
  /// In en, this message translates to:
  /// **'Ready in about {minutes} min'**
  String store_prepTime(String minutes);

  /// No description provided for @store_noProducts.
  ///
  /// In en, this message translates to:
  /// **'This store has no products yet.'**
  String get store_noProducts;

  /// No description provided for @cart_title.
  ///
  /// In en, this message translates to:
  /// **'Cart'**
  String get cart_title;

  /// No description provided for @cart_empty.
  ///
  /// In en, this message translates to:
  /// **'Your cart is empty.'**
  String get cart_empty;

  /// No description provided for @cart_emptyHint.
  ///
  /// In en, this message translates to:
  /// **'Browse the bazaar and add something you like.'**
  String get cart_emptyHint;

  /// No description provided for @cart_startShopping.
  ///
  /// In en, this message translates to:
  /// **'Start shopping'**
  String get cart_startShopping;

  /// No description provided for @cart_subtotal.
  ///
  /// In en, this message translates to:
  /// **'Subtotal'**
  String get cart_subtotal;

  /// No description provided for @cart_total.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get cart_total;

  /// No description provided for @cart_remove.
  ///
  /// In en, this message translates to:
  /// **'Remove'**
  String get cart_remove;

  /// No description provided for @cart_increase.
  ///
  /// In en, this message translates to:
  /// **'Increase quantity'**
  String get cart_increase;

  /// No description provided for @cart_decrease.
  ///
  /// In en, this message translates to:
  /// **'Decrease quantity'**
  String get cart_decrease;

  /// No description provided for @cart_clear.
  ///
  /// In en, this message translates to:
  /// **'Empty cart'**
  String get cart_clear;

  /// No description provided for @cart_checkout.
  ///
  /// In en, this message translates to:
  /// **'Checkout'**
  String get cart_checkout;

  /// No description provided for @cart_checkoutSoon.
  ///
  /// In en, this message translates to:
  /// **'Checkout opens soon. Your cart is saved.'**
  String get cart_checkoutSoon;

  /// No description provided for @cart_minOrderNotMet.
  ///
  /// In en, this message translates to:
  /// **'Add {amount} more to reach this store\'s minimum order.'**
  String cart_minOrderNotMet(String amount);

  /// No description provided for @cart_fixIssues.
  ///
  /// In en, this message translates to:
  /// **'Some items need your attention before checkout.'**
  String get cart_fixIssues;

  /// No description provided for @cart_issue_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'No longer available'**
  String get cart_issue_UNAVAILABLE;

  /// No description provided for @cart_issue_INSUFFICIENT_STOCK.
  ///
  /// In en, this message translates to:
  /// **'Only {available} left'**
  String cart_issue_INSUFFICIENT_STOCK(String available);

  /// No description provided for @cart_issue_QUANTITY_LIMIT.
  ///
  /// In en, this message translates to:
  /// **'Limit {max} per order'**
  String cart_issue_QUANTITY_LIMIT(String max);

  /// No description provided for @wishlist_title.
  ///
  /// In en, this message translates to:
  /// **'Wishlist'**
  String get wishlist_title;

  /// No description provided for @wishlist_empty.
  ///
  /// In en, this message translates to:
  /// **'You haven\'t saved anything yet.'**
  String get wishlist_empty;

  /// No description provided for @wishlist_unavailable.
  ///
  /// In en, this message translates to:
  /// **'Currently unavailable'**
  String get wishlist_unavailable;

  /// No description provided for @wishlist_remove.
  ///
  /// In en, this message translates to:
  /// **'Remove from wishlist'**
  String get wishlist_remove;

  /// No description provided for @wishlist_signInPrompt.
  ///
  /// In en, this message translates to:
  /// **'Sign in to save products and see them on all your devices.'**
  String get wishlist_signInPrompt;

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

  /// No description provided for @search_results.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} product} other{{countText} products}}'**
  String search_results(int count, String countText);

  /// No description provided for @product_offers.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} store sells this} other{{countText} stores sell this}}'**
  String product_offers(int count, String countText);

  /// No description provided for @cart_items.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} item} other{{countText} items}}'**
  String cart_items(int count, String countText);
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
