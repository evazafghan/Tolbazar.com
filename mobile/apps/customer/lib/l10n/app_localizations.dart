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

  /// No description provided for @nav_orders.
  ///
  /// In en, this message translates to:
  /// **'Orders'**
  String get nav_orders;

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

  /// No description provided for @checkout_title.
  ///
  /// In en, this message translates to:
  /// **'Checkout'**
  String get checkout_title;

  /// No description provided for @checkout_deliverTo.
  ///
  /// In en, this message translates to:
  /// **'Delivery address'**
  String get checkout_deliverTo;

  /// No description provided for @checkout_noAddress.
  ///
  /// In en, this message translates to:
  /// **'No address: I\'ll pick up'**
  String get checkout_noAddress;

  /// No description provided for @checkout_addAddress.
  ///
  /// In en, this message translates to:
  /// **'Add a new address'**
  String get checkout_addAddress;

  /// No description provided for @checkout_howToReceive.
  ///
  /// In en, this message translates to:
  /// **'How do you want to receive it?'**
  String get checkout_howToReceive;

  /// No description provided for @checkout_free.
  ///
  /// In en, this message translates to:
  /// **'Free'**
  String get checkout_free;

  /// No description provided for @checkout_eta.
  ///
  /// In en, this message translates to:
  /// **'{min}–{max} min'**
  String checkout_eta(String min, String max);

  /// No description provided for @checkout_etaHours.
  ///
  /// In en, this message translates to:
  /// **'{min}–{max} hours'**
  String checkout_etaHours(String min, String max);

  /// No description provided for @checkout_etaExact.
  ///
  /// In en, this message translates to:
  /// **'{min} min'**
  String checkout_etaExact(String min);

  /// No description provided for @checkout_etaHoursExact.
  ///
  /// In en, this message translates to:
  /// **'{min} hours'**
  String checkout_etaHoursExact(String min);

  /// No description provided for @checkout_distance.
  ///
  /// In en, this message translates to:
  /// **'{km} km away'**
  String checkout_distance(String km);

  /// No description provided for @checkout_method_vendor_delivery.
  ///
  /// In en, this message translates to:
  /// **'Store delivery'**
  String get checkout_method_vendor_delivery;

  /// No description provided for @checkout_method_platform_delivery.
  ///
  /// In en, this message translates to:
  /// **'TolBazar delivery'**
  String get checkout_method_platform_delivery;

  /// No description provided for @checkout_method_pickup.
  ///
  /// In en, this message translates to:
  /// **'Pick up at the store'**
  String get checkout_method_pickup;

  /// No description provided for @checkout_reason_NOT_OFFERED.
  ///
  /// In en, this message translates to:
  /// **'Not offered by this store'**
  String get checkout_reason_NOT_OFFERED;

  /// No description provided for @checkout_reason_NOT_YET_AVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'Coming soon'**
  String get checkout_reason_NOT_YET_AVAILABLE;

  /// No description provided for @checkout_reason_ADDRESS_REQUIRED.
  ///
  /// In en, this message translates to:
  /// **'Choose a delivery address first'**
  String get checkout_reason_ADDRESS_REQUIRED;

  /// No description provided for @checkout_reason_OUT_OF_RANGE.
  ///
  /// In en, this message translates to:
  /// **'Outside this store\'s delivery area'**
  String get checkout_reason_OUT_OF_RANGE;

  /// No description provided for @checkout_reason_OUT_OF_AREA.
  ///
  /// In en, this message translates to:
  /// **'TolBazar does not deliver to this area yet'**
  String get checkout_reason_OUT_OF_AREA;

  /// No description provided for @checkout_pickupAt.
  ///
  /// In en, this message translates to:
  /// **'Pick up at: {address}'**
  String checkout_pickupAt(String address);

  /// No description provided for @checkout_issue_ITEM_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'An item is no longer available.'**
  String get checkout_issue_ITEM_UNAVAILABLE;

  /// No description provided for @checkout_issue_ITEM_QUANTITY_LIMIT.
  ///
  /// In en, this message translates to:
  /// **'An item is over the per-order limit.'**
  String get checkout_issue_ITEM_QUANTITY_LIMIT;

  /// No description provided for @checkout_issue_ITEM_INSUFFICIENT_STOCK.
  ///
  /// In en, this message translates to:
  /// **'Not enough stock for an item.'**
  String get checkout_issue_ITEM_INSUFFICIENT_STOCK;

  /// No description provided for @checkout_issue_STORE_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'This store is not taking orders right now.'**
  String get checkout_issue_STORE_UNAVAILABLE;

  /// No description provided for @checkout_issue_NO_FULFILLMENT_METHOD.
  ///
  /// In en, this message translates to:
  /// **'This store can\'t get the order to you yet.'**
  String get checkout_issue_NO_FULFILLMENT_METHOD;

  /// No description provided for @checkout_issue_METHOD_UNAVAILABLE.
  ///
  /// In en, this message translates to:
  /// **'Choose another way to receive this order.'**
  String get checkout_issue_METHOD_UNAVAILABLE;

  /// No description provided for @checkout_issue_BELOW_MIN_ORDER.
  ///
  /// In en, this message translates to:
  /// **'Below this store\'s minimum order of {amount}.'**
  String checkout_issue_BELOW_MIN_ORDER(String amount);

  /// No description provided for @checkout_issue_CURRENCY_MISMATCH.
  ///
  /// In en, this message translates to:
  /// **'This order can\'t be priced right now.'**
  String get checkout_issue_CURRENCY_MISMATCH;

  /// No description provided for @checkout_issue_CART_EMPTY.
  ///
  /// In en, this message translates to:
  /// **'Your cart is empty.'**
  String get checkout_issue_CART_EMPTY;

  /// No description provided for @checkout_fixInCart.
  ///
  /// In en, this message translates to:
  /// **'Change your cart'**
  String get checkout_fixInCart;

  /// No description provided for @checkout_subtotal.
  ///
  /// In en, this message translates to:
  /// **'Items'**
  String get checkout_subtotal;

  /// No description provided for @checkout_deliveryFee.
  ///
  /// In en, this message translates to:
  /// **'Delivery'**
  String get checkout_deliveryFee;

  /// No description provided for @checkout_total.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get checkout_total;

  /// No description provided for @checkout_savings.
  ///
  /// In en, this message translates to:
  /// **'You save {amount}'**
  String checkout_savings(String amount);

  /// No description provided for @checkout_payment.
  ///
  /// In en, this message translates to:
  /// **'Payment'**
  String get checkout_payment;

  /// No description provided for @checkout_cod.
  ///
  /// In en, this message translates to:
  /// **'Cash when you receive it'**
  String get checkout_cod;

  /// No description provided for @checkout_codHint.
  ///
  /// In en, this message translates to:
  /// **'Pay the store or courier in cash when you get your order. Online payment comes later.'**
  String get checkout_codHint;

  /// No description provided for @checkout_note.
  ///
  /// In en, this message translates to:
  /// **'Note for the stores (optional)'**
  String get checkout_note;

  /// No description provided for @checkout_place.
  ///
  /// In en, this message translates to:
  /// **'Place order'**
  String get checkout_place;

  /// No description provided for @checkout_placing.
  ///
  /// In en, this message translates to:
  /// **'Placing your order…'**
  String get checkout_placing;

  /// No description provided for @checkout_changed.
  ///
  /// In en, this message translates to:
  /// **'Prices or stock changed. Please check your order again.'**
  String get checkout_changed;

  /// No description provided for @checkout_expired.
  ///
  /// In en, this message translates to:
  /// **'Your checkout timed out, so we refreshed it.'**
  String get checkout_expired;

  /// No description provided for @address_label.
  ///
  /// In en, this message translates to:
  /// **'Label (e.g. Home)'**
  String get address_label;

  /// No description provided for @address_recipientName.
  ///
  /// In en, this message translates to:
  /// **'Recipient name'**
  String get address_recipientName;

  /// No description provided for @address_recipientPhone.
  ///
  /// In en, this message translates to:
  /// **'Recipient mobile number'**
  String get address_recipientPhone;

  /// No description provided for @address_province.
  ///
  /// In en, this message translates to:
  /// **'Province'**
  String get address_province;

  /// No description provided for @address_chooseProvince.
  ///
  /// In en, this message translates to:
  /// **'Choose a province'**
  String get address_chooseProvince;

  /// No description provided for @address_landmark.
  ///
  /// In en, this message translates to:
  /// **'Landmark and directions'**
  String get address_landmark;

  /// No description provided for @address_landmarkHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. behind the blue mosque, second gate'**
  String get address_landmarkHint;

  /// No description provided for @address_addressLine.
  ///
  /// In en, this message translates to:
  /// **'Street and house (optional)'**
  String get address_addressLine;

  /// No description provided for @address_location.
  ///
  /// In en, this message translates to:
  /// **'Location'**
  String get address_location;

  /// No description provided for @address_useLocation.
  ///
  /// In en, this message translates to:
  /// **'Use my current location'**
  String get address_useLocation;

  /// No description provided for @address_locating.
  ///
  /// In en, this message translates to:
  /// **'Finding your location…'**
  String get address_locating;

  /// No description provided for @address_locationSet.
  ///
  /// In en, this message translates to:
  /// **'Location set'**
  String get address_locationSet;

  /// No description provided for @address_locationDenied.
  ///
  /// In en, this message translates to:
  /// **'We couldn\'t get your location. Allow location access and try again.'**
  String get address_locationDenied;

  /// No description provided for @address_locationRequired.
  ///
  /// In en, this message translates to:
  /// **'Your location is needed so stores can deliver to you.'**
  String get address_locationRequired;

  /// No description provided for @address_save.
  ///
  /// In en, this message translates to:
  /// **'Save address'**
  String get address_save;

  /// No description provided for @address_cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get address_cancel;

  /// No description provided for @orders_title.
  ///
  /// In en, this message translates to:
  /// **'My orders'**
  String get orders_title;

  /// No description provided for @orders_empty.
  ///
  /// In en, this message translates to:
  /// **'You have no orders yet.'**
  String get orders_empty;

  /// No description provided for @orders_number.
  ///
  /// In en, this message translates to:
  /// **'Order {number}'**
  String orders_number(String number);

  /// No description provided for @orders_placedOn.
  ///
  /// In en, this message translates to:
  /// **'Placed {date}'**
  String orders_placedOn(String date);

  /// No description provided for @orders_placedBanner.
  ///
  /// In en, this message translates to:
  /// **'Thank you! Your order has been placed.'**
  String get orders_placedBanner;

  /// No description provided for @orders_placedHint.
  ///
  /// In en, this message translates to:
  /// **'Each store confirms its part of the order. Pay in cash when you receive it.'**
  String get orders_placedHint;

  /// No description provided for @orders_status_pending_payment.
  ///
  /// In en, this message translates to:
  /// **'Awaiting payment'**
  String get orders_status_pending_payment;

  /// No description provided for @orders_status_in_progress.
  ///
  /// In en, this message translates to:
  /// **'In progress'**
  String get orders_status_in_progress;

  /// No description provided for @orders_status_partially_completed.
  ///
  /// In en, this message translates to:
  /// **'Partly completed'**
  String get orders_status_partially_completed;

  /// No description provided for @orders_status_completed.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get orders_status_completed;

  /// No description provided for @orders_status_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get orders_status_cancelled;

  /// No description provided for @orders_voStatus_pending_payment.
  ///
  /// In en, this message translates to:
  /// **'Awaiting payment'**
  String get orders_voStatus_pending_payment;

  /// No description provided for @orders_voStatus_placed.
  ///
  /// In en, this message translates to:
  /// **'Waiting for the store'**
  String get orders_voStatus_placed;

  /// No description provided for @orders_voStatus_accepted.
  ///
  /// In en, this message translates to:
  /// **'Accepted'**
  String get orders_voStatus_accepted;

  /// No description provided for @orders_voStatus_rejected.
  ///
  /// In en, this message translates to:
  /// **'Declined by the store'**
  String get orders_voStatus_rejected;

  /// No description provided for @orders_voStatus_preparing.
  ///
  /// In en, this message translates to:
  /// **'Being prepared'**
  String get orders_voStatus_preparing;

  /// No description provided for @orders_voStatus_ready.
  ///
  /// In en, this message translates to:
  /// **'Ready for delivery'**
  String get orders_voStatus_ready;

  /// No description provided for @orders_voStatus_ready_for_pickup.
  ///
  /// In en, this message translates to:
  /// **'Ready for pickup'**
  String get orders_voStatus_ready_for_pickup;

  /// No description provided for @orders_voStatus_out_for_delivery.
  ///
  /// In en, this message translates to:
  /// **'On the way'**
  String get orders_voStatus_out_for_delivery;

  /// No description provided for @orders_voStatus_delivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get orders_voStatus_delivered;

  /// No description provided for @orders_voStatus_picked_up.
  ///
  /// In en, this message translates to:
  /// **'Picked up'**
  String get orders_voStatus_picked_up;

  /// No description provided for @orders_voStatus_completed.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get orders_voStatus_completed;

  /// No description provided for @orders_voStatus_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get orders_voStatus_cancelled;

  /// No description provided for @orders_voStatus_return_requested.
  ///
  /// In en, this message translates to:
  /// **'Return requested'**
  String get orders_voStatus_return_requested;

  /// No description provided for @orders_voStatus_returned.
  ///
  /// In en, this message translates to:
  /// **'Returned'**
  String get orders_voStatus_returned;

  /// No description provided for @orders_voStatus_refunded.
  ///
  /// In en, this message translates to:
  /// **'Refunded'**
  String get orders_voStatus_refunded;

  /// No description provided for @orders_pickupCode.
  ///
  /// In en, this message translates to:
  /// **'Pickup code'**
  String get orders_pickupCode;

  /// No description provided for @orders_pickupCodeHint.
  ///
  /// In en, this message translates to:
  /// **'Show this code at the store.'**
  String get orders_pickupCodeHint;

  /// No description provided for @orders_storePhone.
  ///
  /// In en, this message translates to:
  /// **'Store phone'**
  String get orders_storePhone;

  /// No description provided for @orders_note.
  ///
  /// In en, this message translates to:
  /// **'Your note'**
  String get orders_note;

  /// No description provided for @orders_cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel this part'**
  String get orders_cancel;

  /// No description provided for @orders_cancelReason.
  ///
  /// In en, this message translates to:
  /// **'Why are you cancelling?'**
  String get orders_cancelReason;

  /// No description provided for @orders_confirmCancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel order'**
  String get orders_confirmCancel;

  /// No description provided for @orders_keep.
  ///
  /// In en, this message translates to:
  /// **'Keep it'**
  String get orders_keep;

  /// No description provided for @orders_reason_changed_mind.
  ///
  /// In en, this message translates to:
  /// **'I changed my mind'**
  String get orders_reason_changed_mind;

  /// No description provided for @orders_reason_ordered_by_mistake.
  ///
  /// In en, this message translates to:
  /// **'Ordered by mistake'**
  String get orders_reason_ordered_by_mistake;

  /// No description provided for @orders_reason_found_cheaper.
  ///
  /// In en, this message translates to:
  /// **'Found it cheaper'**
  String get orders_reason_found_cheaper;

  /// No description provided for @orders_reason_delivery_too_slow.
  ///
  /// In en, this message translates to:
  /// **'Delivery is too slow'**
  String get orders_reason_delivery_too_slow;

  /// No description provided for @orders_reason_other.
  ///
  /// In en, this message translates to:
  /// **'Other reason'**
  String get orders_reason_other;

  /// No description provided for @orders_requestReturn.
  ///
  /// In en, this message translates to:
  /// **'Request a return'**
  String get orders_requestReturn;

  /// No description provided for @orders_returnReason.
  ///
  /// In en, this message translates to:
  /// **'What is wrong with the order?'**
  String get orders_returnReason;

  /// No description provided for @orders_returnBy.
  ///
  /// In en, this message translates to:
  /// **'You can ask for a return until {date}'**
  String orders_returnBy(String date);

  /// No description provided for @orders_sendReturn.
  ///
  /// In en, this message translates to:
  /// **'Send return request'**
  String get orders_sendReturn;

  /// No description provided for @orders_refund.
  ///
  /// In en, this message translates to:
  /// **'Refund {amount}'**
  String orders_refund(String amount);

  /// No description provided for @orders_refundStatus_requested.
  ///
  /// In en, this message translates to:
  /// **'requested'**
  String get orders_refundStatus_requested;

  /// No description provided for @orders_refundStatus_approved.
  ///
  /// In en, this message translates to:
  /// **'approved'**
  String get orders_refundStatus_approved;

  /// No description provided for @orders_refundStatus_processing.
  ///
  /// In en, this message translates to:
  /// **'in progress'**
  String get orders_refundStatus_processing;

  /// No description provided for @orders_refundStatus_completed.
  ///
  /// In en, this message translates to:
  /// **'paid'**
  String get orders_refundStatus_completed;

  /// No description provided for @orders_refundStatus_rejected.
  ///
  /// In en, this message translates to:
  /// **'declined'**
  String get orders_refundStatus_rejected;

  /// No description provided for @orders_history.
  ///
  /// In en, this message translates to:
  /// **'Progress'**
  String get orders_history;

  /// No description provided for @orders_more.
  ///
  /// In en, this message translates to:
  /// **'Show more orders'**
  String get orders_more;

  /// No description provided for @orders_view.
  ///
  /// In en, this message translates to:
  /// **'View order'**
  String get orders_view;

  /// No description provided for @tracking_title.
  ///
  /// In en, this message translates to:
  /// **'Delivery'**
  String get tracking_title;

  /// No description provided for @tracking_code.
  ///
  /// In en, this message translates to:
  /// **'Delivery code'**
  String get tracking_code;

  /// No description provided for @tracking_codeHint.
  ///
  /// In en, this message translates to:
  /// **'Give this code to the courier only when you have your order in hand.'**
  String get tracking_codeHint;

  /// No description provided for @tracking_courier.
  ///
  /// In en, this message translates to:
  /// **'{name} is bringing your order'**
  String tracking_courier(String name);

  /// No description provided for @tracking_waiting.
  ///
  /// In en, this message translates to:
  /// **'Looking for a courier'**
  String get tracking_waiting;

  /// No description provided for @tracking_assigned.
  ///
  /// In en, this message translates to:
  /// **'A courier is on the way to the store'**
  String get tracking_assigned;

  /// No description provided for @tracking_onTheWay.
  ///
  /// In en, this message translates to:
  /// **'Your order is on the way'**
  String get tracking_onTheWay;

  /// No description provided for @tracking_delivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get tracking_delivered;

  /// No description provided for @tracking_failed.
  ///
  /// In en, this message translates to:
  /// **'The courier could not deliver. The store will contact you.'**
  String get tracking_failed;

  /// No description provided for @tracking_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Delivery cancelled'**
  String get tracking_cancelled;

  /// No description provided for @tracking_position.
  ///
  /// In en, this message translates to:
  /// **'Courier position (updated {time})'**
  String tracking_position(String time);

  /// No description provided for @tracking_vehicle_bicycle.
  ///
  /// In en, this message translates to:
  /// **'Bicycle'**
  String get tracking_vehicle_bicycle;

  /// No description provided for @tracking_vehicle_motorcycle.
  ///
  /// In en, this message translates to:
  /// **'Motorcycle'**
  String get tracking_vehicle_motorcycle;

  /// No description provided for @tracking_vehicle_car.
  ///
  /// In en, this message translates to:
  /// **'Car'**
  String get tracking_vehicle_car;

  /// No description provided for @tracking_vehicle_van.
  ///
  /// In en, this message translates to:
  /// **'Van'**
  String get tracking_vehicle_van;

  /// No description provided for @tracking_vehicle_rickshaw.
  ///
  /// In en, this message translates to:
  /// **'Rickshaw'**
  String get tracking_vehicle_rickshaw;

  /// No description provided for @tracking_track.
  ///
  /// In en, this message translates to:
  /// **'Track delivery'**
  String get tracking_track;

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
