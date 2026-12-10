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

  /// No description provided for @nav_auctions.
  ///
  /// In en, this message translates to:
  /// **'Auctions'**
  String get nav_auctions;

  /// No description provided for @nav_stars.
  ///
  /// In en, this message translates to:
  /// **'Stars'**
  String get nav_stars;

  /// No description provided for @nav_ratings.
  ///
  /// In en, this message translates to:
  /// **'Ratings'**
  String get nav_ratings;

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

  /// No description provided for @checkout_issue_COUPON_NOT_FOUND.
  ///
  /// In en, this message translates to:
  /// **'This coupon can\'t be found.'**
  String get checkout_issue_COUPON_NOT_FOUND;

  /// No description provided for @checkout_issue_COUPON_USED.
  ///
  /// In en, this message translates to:
  /// **'This coupon has already been used.'**
  String get checkout_issue_COUPON_USED;

  /// No description provided for @checkout_issue_COUPON_EXPIRED.
  ///
  /// In en, this message translates to:
  /// **'This coupon has expired.'**
  String get checkout_issue_COUPON_EXPIRED;

  /// No description provided for @checkout_issue_COUPON_CURRENCY.
  ///
  /// In en, this message translates to:
  /// **'This coupon can\'t be used for this order.'**
  String get checkout_issue_COUPON_CURRENCY;

  /// No description provided for @checkout_issue_COUPON_MIN_ORDER.
  ///
  /// In en, this message translates to:
  /// **'Add more items to use this coupon (minimum {amount}).'**
  String checkout_issue_COUPON_MIN_ORDER(String amount);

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

  /// No description provided for @checkout_coupon.
  ///
  /// In en, this message translates to:
  /// **'Stars coupon'**
  String get checkout_coupon;

  /// No description provided for @checkout_noCoupon.
  ///
  /// In en, this message translates to:
  /// **'No coupon'**
  String get checkout_noCoupon;

  /// No description provided for @checkout_couponOption.
  ///
  /// In en, this message translates to:
  /// **'{name} · {amount} off'**
  String checkout_couponOption(String name, String amount);

  /// No description provided for @checkout_starsDiscount.
  ///
  /// In en, this message translates to:
  /// **'Stars coupon'**
  String get checkout_starsDiscount;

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

  /// No description provided for @auctions_title.
  ///
  /// In en, this message translates to:
  /// **'Auctions'**
  String get auctions_title;

  /// No description provided for @auctions_subtitle.
  ///
  /// In en, this message translates to:
  /// **'Bid on items sold by people across Afghanistan'**
  String get auctions_subtitle;

  /// No description provided for @auctions_tabs_live.
  ///
  /// In en, this message translates to:
  /// **'Live'**
  String get auctions_tabs_live;

  /// No description provided for @auctions_tabs_scheduled.
  ///
  /// In en, this message translates to:
  /// **'Starting soon'**
  String get auctions_tabs_scheduled;

  /// No description provided for @auctions_tabs_ended.
  ///
  /// In en, this message translates to:
  /// **'Ended'**
  String get auctions_tabs_ended;

  /// No description provided for @auctions_sort_label.
  ///
  /// In en, this message translates to:
  /// **'Sort'**
  String get auctions_sort_label;

  /// No description provided for @auctions_sort_ending_soon.
  ///
  /// In en, this message translates to:
  /// **'Ending soon'**
  String get auctions_sort_ending_soon;

  /// No description provided for @auctions_sort_newest.
  ///
  /// In en, this message translates to:
  /// **'Newest'**
  String get auctions_sort_newest;

  /// No description provided for @auctions_sort_price_asc.
  ///
  /// In en, this message translates to:
  /// **'Price: low to high'**
  String get auctions_sort_price_asc;

  /// No description provided for @auctions_sort_price_desc.
  ///
  /// In en, this message translates to:
  /// **'Price: high to low'**
  String get auctions_sort_price_desc;

  /// No description provided for @auctions_sort_most_bids.
  ///
  /// In en, this message translates to:
  /// **'Most bids'**
  String get auctions_sort_most_bids;

  /// No description provided for @auctions_empty.
  ///
  /// In en, this message translates to:
  /// **'No auctions here yet.'**
  String get auctions_empty;

  /// No description provided for @auctions_status_draft.
  ///
  /// In en, this message translates to:
  /// **'Draft'**
  String get auctions_status_draft;

  /// No description provided for @auctions_status_pending_review.
  ///
  /// In en, this message translates to:
  /// **'In review'**
  String get auctions_status_pending_review;

  /// No description provided for @auctions_status_scheduled.
  ///
  /// In en, this message translates to:
  /// **'Starting soon'**
  String get auctions_status_scheduled;

  /// No description provided for @auctions_status_live.
  ///
  /// In en, this message translates to:
  /// **'Live'**
  String get auctions_status_live;

  /// No description provided for @auctions_status_won.
  ///
  /// In en, this message translates to:
  /// **'Sold'**
  String get auctions_status_won;

  /// No description provided for @auctions_status_unsold.
  ///
  /// In en, this message translates to:
  /// **'Not sold'**
  String get auctions_status_unsold;

  /// No description provided for @auctions_status_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get auctions_status_cancelled;

  /// No description provided for @auctions_status_rejected.
  ///
  /// In en, this message translates to:
  /// **'Rejected'**
  String get auctions_status_rejected;

  /// No description provided for @auctions_currentBid.
  ///
  /// In en, this message translates to:
  /// **'Current bid'**
  String get auctions_currentBid;

  /// No description provided for @auctions_startingPrice.
  ///
  /// In en, this message translates to:
  /// **'Starting price'**
  String get auctions_startingPrice;

  /// No description provided for @auctions_endsIn.
  ///
  /// In en, this message translates to:
  /// **'Ends in {time}'**
  String auctions_endsIn(String time);

  /// No description provided for @auctions_startsIn.
  ///
  /// In en, this message translates to:
  /// **'Starts in {time}'**
  String auctions_startsIn(String time);

  /// No description provided for @auctions_endedOn.
  ///
  /// In en, this message translates to:
  /// **'Ended {date}'**
  String auctions_endedOn(String date);

  /// No description provided for @auctions_endsAt.
  ///
  /// In en, this message translates to:
  /// **'Ends {date}'**
  String auctions_endsAt(String date);

  /// No description provided for @auctions_time_days.
  ///
  /// In en, this message translates to:
  /// **'{days} d {hours} h'**
  String auctions_time_days(String days, String hours);

  /// No description provided for @auctions_time_hours.
  ///
  /// In en, this message translates to:
  /// **'{hours} h {minutes} min'**
  String auctions_time_hours(String hours, String minutes);

  /// No description provided for @auctions_time_minutes.
  ///
  /// In en, this message translates to:
  /// **'{minutes} min {seconds} s'**
  String auctions_time_minutes(String minutes, String seconds);

  /// No description provided for @auctions_endingNow.
  ///
  /// In en, this message translates to:
  /// **'Ending now'**
  String get auctions_endingNow;

  /// No description provided for @auctions_reserveNotMet.
  ///
  /// In en, this message translates to:
  /// **'Reserve price not met yet'**
  String get auctions_reserveNotMet;

  /// No description provided for @auctions_reserveMet.
  ///
  /// In en, this message translates to:
  /// **'Reserve price met'**
  String get auctions_reserveMet;

  /// No description provided for @auctions_seller.
  ///
  /// In en, this message translates to:
  /// **'Seller'**
  String get auctions_seller;

  /// No description provided for @auctions_memberSince.
  ///
  /// In en, this message translates to:
  /// **'Member since {date}'**
  String auctions_memberSince(String date);

  /// No description provided for @auctions_location.
  ///
  /// In en, this message translates to:
  /// **'Location'**
  String get auctions_location;

  /// No description provided for @auctions_handover.
  ///
  /// In en, this message translates to:
  /// **'Handover'**
  String get auctions_handover;

  /// No description provided for @auctions_pickup.
  ///
  /// In en, this message translates to:
  /// **'Pickup from the seller'**
  String get auctions_pickup;

  /// No description provided for @auctions_sellerDelivery.
  ///
  /// In en, this message translates to:
  /// **'The seller delivers'**
  String get auctions_sellerDelivery;

  /// No description provided for @auctions_cashOnly.
  ///
  /// In en, this message translates to:
  /// **'Pay the seller in cash when you receive the item.'**
  String get auctions_cashOnly;

  /// No description provided for @auctions_antiSnipe.
  ///
  /// In en, this message translates to:
  /// **'A bid in the last {minutes} minutes extends the auction by {extension} minutes.'**
  String auctions_antiSnipe(String minutes, String extension);

  /// No description provided for @auctions_extended.
  ///
  /// In en, this message translates to:
  /// **'Extended by late bids'**
  String get auctions_extended;

  /// No description provided for @auctions_history.
  ///
  /// In en, this message translates to:
  /// **'Bid history'**
  String get auctions_history;

  /// No description provided for @auctions_noBids.
  ///
  /// In en, this message translates to:
  /// **'No bids yet. Be the first!'**
  String get auctions_noBids;

  /// No description provided for @auctions_bidderN.
  ///
  /// In en, this message translates to:
  /// **'Bidder {n}'**
  String auctions_bidderN(String n);

  /// No description provided for @auctions_you.
  ///
  /// In en, this message translates to:
  /// **'You'**
  String get auctions_you;

  /// No description provided for @auctions_yourBid.
  ///
  /// In en, this message translates to:
  /// **'Your bid (AFN)'**
  String get auctions_yourBid;

  /// No description provided for @auctions_minimumBid.
  ///
  /// In en, this message translates to:
  /// **'Minimum bid: {amount}'**
  String auctions_minimumBid(String amount);

  /// No description provided for @auctions_placeBid.
  ///
  /// In en, this message translates to:
  /// **'Place bid'**
  String get auctions_placeBid;

  /// No description provided for @auctions_bidPlaced.
  ///
  /// In en, this message translates to:
  /// **'Your bid is in. You are the highest bidder.'**
  String get auctions_bidPlaced;

  /// No description provided for @auctions_leading.
  ///
  /// In en, this message translates to:
  /// **'You are the highest bidder'**
  String get auctions_leading;

  /// No description provided for @auctions_signInToBid.
  ///
  /// In en, this message translates to:
  /// **'Sign in to bid'**
  String get auctions_signInToBid;

  /// No description provided for @auctions_yourAuction.
  ///
  /// In en, this message translates to:
  /// **'This is your auction.'**
  String get auctions_yourAuction;

  /// No description provided for @auctions_watch.
  ///
  /// In en, this message translates to:
  /// **'Watch'**
  String get auctions_watch;

  /// No description provided for @auctions_watching.
  ///
  /// In en, this message translates to:
  /// **'Watching'**
  String get auctions_watching;

  /// No description provided for @auctions_notStarted.
  ///
  /// In en, this message translates to:
  /// **'Bidding opens when the auction starts.'**
  String get auctions_notStarted;

  /// No description provided for @auctions_closed.
  ///
  /// In en, this message translates to:
  /// **'Bidding has ended.'**
  String get auctions_closed;

  /// No description provided for @auctions_wonByYou.
  ///
  /// In en, this message translates to:
  /// **'You won this auction.'**
  String get auctions_wonByYou;

  /// No description provided for @auctions_seeDeal.
  ///
  /// In en, this message translates to:
  /// **'See how to collect it'**
  String get auctions_seeDeal;

  /// No description provided for @auctions_my_title.
  ///
  /// In en, this message translates to:
  /// **'My auctions'**
  String get auctions_my_title;

  /// No description provided for @auctions_my_tabs_bids.
  ///
  /// In en, this message translates to:
  /// **'My bids'**
  String get auctions_my_tabs_bids;

  /// No description provided for @auctions_my_tabs_watching.
  ///
  /// In en, this message translates to:
  /// **'Watching'**
  String get auctions_my_tabs_watching;

  /// No description provided for @auctions_my_tabs_won.
  ///
  /// In en, this message translates to:
  /// **'Won'**
  String get auctions_my_tabs_won;

  /// No description provided for @auctions_my_tabs_sold.
  ///
  /// In en, this message translates to:
  /// **'Sold'**
  String get auctions_my_tabs_sold;

  /// No description provided for @auctions_my_tabs_selling.
  ///
  /// In en, this message translates to:
  /// **'Selling'**
  String get auctions_my_tabs_selling;

  /// No description provided for @auctions_my_empty_bids.
  ///
  /// In en, this message translates to:
  /// **'You have not bid on anything yet.'**
  String get auctions_my_empty_bids;

  /// No description provided for @auctions_my_empty_watching.
  ///
  /// In en, this message translates to:
  /// **'You are not watching any auction.'**
  String get auctions_my_empty_watching;

  /// No description provided for @auctions_my_empty_won.
  ///
  /// In en, this message translates to:
  /// **'Auctions you win appear here.'**
  String get auctions_my_empty_won;

  /// No description provided for @auctions_my_empty_sold.
  ///
  /// In en, this message translates to:
  /// **'Items you sell appear here.'**
  String get auctions_my_empty_sold;

  /// No description provided for @auctions_my_empty_selling.
  ///
  /// In en, this message translates to:
  /// **'You are not selling anything yet.'**
  String get auctions_my_empty_selling;

  /// No description provided for @auctions_my_highestBid.
  ///
  /// In en, this message translates to:
  /// **'Your highest bid: {amount}'**
  String auctions_my_highestBid(String amount);

  /// No description provided for @auctions_my_outbid.
  ///
  /// In en, this message translates to:
  /// **'Outbid'**
  String get auctions_my_outbid;

  /// No description provided for @auctions_tx_status_awaiting_fulfillment.
  ///
  /// In en, this message translates to:
  /// **'Waiting for handover'**
  String get auctions_tx_status_awaiting_fulfillment;

  /// No description provided for @auctions_tx_status_completed.
  ///
  /// In en, this message translates to:
  /// **'Completed'**
  String get auctions_tx_status_completed;

  /// No description provided for @auctions_tx_status_payment_failed.
  ///
  /// In en, this message translates to:
  /// **'Buyer did not come'**
  String get auctions_tx_status_payment_failed;

  /// No description provided for @auctions_tx_status_disputed.
  ///
  /// In en, this message translates to:
  /// **'Problem reported'**
  String get auctions_tx_status_disputed;

  /// No description provided for @auctions_tx_status_refunded.
  ///
  /// In en, this message translates to:
  /// **'Settled for the buyer'**
  String get auctions_tx_status_refunded;

  /// No description provided for @auctions_tx_payCash.
  ///
  /// In en, this message translates to:
  /// **'Pay {amount} in cash at handover.'**
  String auctions_tx_payCash(String amount);

  /// No description provided for @auctions_tx_receiveCash.
  ///
  /// In en, this message translates to:
  /// **'Receive {amount} in cash at handover.'**
  String auctions_tx_receiveCash(String amount);

  /// No description provided for @auctions_tx_payBy.
  ///
  /// In en, this message translates to:
  /// **'Arrange the handover by {date}.'**
  String auctions_tx_payBy(String date);

  /// No description provided for @auctions_tx_buyer.
  ///
  /// In en, this message translates to:
  /// **'Buyer'**
  String get auctions_tx_buyer;

  /// No description provided for @auctions_tx_handedOver.
  ///
  /// In en, this message translates to:
  /// **'I handed it over'**
  String get auctions_tx_handedOver;

  /// No description provided for @auctions_tx_handedOverHow.
  ///
  /// In en, this message translates to:
  /// **'How did you hand it over?'**
  String get auctions_tx_handedOverHow;

  /// No description provided for @auctions_tx_handedOverOn.
  ///
  /// In en, this message translates to:
  /// **'Handed over {date}'**
  String auctions_tx_handedOverOn(String date);

  /// No description provided for @auctions_tx_completedOn.
  ///
  /// In en, this message translates to:
  /// **'Completed {date}'**
  String auctions_tx_completedOn(String date);

  /// No description provided for @auctions_tx_autoComplete.
  ///
  /// In en, this message translates to:
  /// **'If there is no problem, the sale completes {days} days after handover.'**
  String auctions_tx_autoComplete(String days);

  /// No description provided for @auctions_tx_confirm.
  ///
  /// In en, this message translates to:
  /// **'I received the item'**
  String get auctions_tx_confirm;

  /// No description provided for @auctions_tx_noShow.
  ///
  /// In en, this message translates to:
  /// **'The buyer did not come'**
  String get auctions_tx_noShow;

  /// No description provided for @auctions_tx_dispute.
  ///
  /// In en, this message translates to:
  /// **'Report a problem'**
  String get auctions_tx_dispute;

  /// No description provided for @auctions_tx_disputeReason.
  ///
  /// In en, this message translates to:
  /// **'What is wrong?'**
  String get auctions_tx_disputeReason;

  /// No description provided for @auctions_tx_disputeDescription.
  ///
  /// In en, this message translates to:
  /// **'Describe the problem'**
  String get auctions_tx_disputeDescription;

  /// No description provided for @auctions_tx_send.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get auctions_tx_send;

  /// No description provided for @auctions_tx_keep.
  ///
  /// In en, this message translates to:
  /// **'Back'**
  String get auctions_tx_keep;

  /// No description provided for @auctions_tx_reason_not_received.
  ///
  /// In en, this message translates to:
  /// **'I did not receive it'**
  String get auctions_tx_reason_not_received;

  /// No description provided for @auctions_tx_reason_not_as_described.
  ///
  /// In en, this message translates to:
  /// **'Not as described'**
  String get auctions_tx_reason_not_as_described;

  /// No description provided for @auctions_tx_reason_damaged.
  ///
  /// In en, this message translates to:
  /// **'It is damaged'**
  String get auctions_tx_reason_damaged;

  /// No description provided for @auctions_tx_reason_other.
  ///
  /// In en, this message translates to:
  /// **'Something else'**
  String get auctions_tx_reason_other;

  /// No description provided for @auctions_tx_disputeOpen.
  ///
  /// In en, this message translates to:
  /// **'A TolBazar moderator is looking at your report.'**
  String get auctions_tx_disputeOpen;

  /// No description provided for @auctions_tx_resolution.
  ///
  /// In en, this message translates to:
  /// **'Decision: {text}'**
  String auctions_tx_resolution(String text);

  /// No description provided for @auctions_tx_commission.
  ///
  /// In en, this message translates to:
  /// **'TolBazar commission: {amount}'**
  String auctions_tx_commission(String amount);

  /// No description provided for @auctions_tx_commissionHint.
  ///
  /// In en, this message translates to:
  /// **'Pay the commission at a TolBazar office after the sale completes.'**
  String get auctions_tx_commissionHint;

  /// No description provided for @auctions_sell_title.
  ///
  /// In en, this message translates to:
  /// **'Sell by auction'**
  String get auctions_sell_title;

  /// No description provided for @auctions_sell_cta.
  ///
  /// In en, this message translates to:
  /// **'Sell an item'**
  String get auctions_sell_cta;

  /// No description provided for @auctions_sell_profileTitle.
  ///
  /// In en, this message translates to:
  /// **'Your seller profile'**
  String get auctions_sell_profileTitle;

  /// No description provided for @auctions_sell_profileHint.
  ///
  /// In en, this message translates to:
  /// **'Buyers see this name. Your phone number is only shared with the winning buyer.'**
  String get auctions_sell_profileHint;

  /// No description provided for @auctions_sell_displayName.
  ///
  /// In en, this message translates to:
  /// **'Name shown to buyers'**
  String get auctions_sell_displayName;

  /// No description provided for @auctions_sell_province.
  ///
  /// In en, this message translates to:
  /// **'Province'**
  String get auctions_sell_province;

  /// No description provided for @auctions_sell_bio.
  ///
  /// In en, this message translates to:
  /// **'About you (optional)'**
  String get auctions_sell_bio;

  /// No description provided for @auctions_sell_saveProfile.
  ///
  /// In en, this message translates to:
  /// **'Save profile'**
  String get auctions_sell_saveProfile;

  /// No description provided for @auctions_sell_newAuction.
  ///
  /// In en, this message translates to:
  /// **'New auction'**
  String get auctions_sell_newAuction;

  /// No description provided for @auctions_sell_itemTitle.
  ///
  /// In en, this message translates to:
  /// **'Item title'**
  String get auctions_sell_itemTitle;

  /// No description provided for @auctions_sell_description.
  ///
  /// In en, this message translates to:
  /// **'Description'**
  String get auctions_sell_description;

  /// No description provided for @auctions_sell_condition.
  ///
  /// In en, this message translates to:
  /// **'Condition'**
  String get auctions_sell_condition;

  /// No description provided for @auctions_sell_category.
  ///
  /// In en, this message translates to:
  /// **'Category'**
  String get auctions_sell_category;

  /// No description provided for @auctions_sell_startingPrice.
  ///
  /// In en, this message translates to:
  /// **'Starting price (AFN)'**
  String get auctions_sell_startingPrice;

  /// No description provided for @auctions_sell_reservePrice.
  ///
  /// In en, this message translates to:
  /// **'Reserve price (AFN, optional)'**
  String get auctions_sell_reservePrice;

  /// No description provided for @auctions_sell_reserveHint.
  ///
  /// In en, this message translates to:
  /// **'The item is only sold if bidding reaches this price. Bidders do not see it.'**
  String get auctions_sell_reserveHint;

  /// No description provided for @auctions_sell_increment.
  ///
  /// In en, this message translates to:
  /// **'Minimum raise (AFN)'**
  String get auctions_sell_increment;

  /// No description provided for @auctions_sell_duration.
  ///
  /// In en, this message translates to:
  /// **'Duration'**
  String get auctions_sell_duration;

  /// No description provided for @auctions_sell_startsAt.
  ///
  /// In en, this message translates to:
  /// **'Start time (optional, otherwise right after review)'**
  String get auctions_sell_startsAt;

  /// No description provided for @auctions_sell_handover.
  ///
  /// In en, this message translates to:
  /// **'Handover options'**
  String get auctions_sell_handover;

  /// No description provided for @auctions_sell_saveDraft.
  ///
  /// In en, this message translates to:
  /// **'Save draft'**
  String get auctions_sell_saveDraft;

  /// No description provided for @auctions_sell_photos.
  ///
  /// In en, this message translates to:
  /// **'Photos'**
  String get auctions_sell_photos;

  /// No description provided for @auctions_sell_photosHint.
  ///
  /// In en, this message translates to:
  /// **'Add up to {max} photos. The first one is shown in lists.'**
  String auctions_sell_photosHint(String max);

  /// No description provided for @auctions_sell_addPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get auctions_sell_addPhoto;

  /// No description provided for @auctions_sell_removePhoto.
  ///
  /// In en, this message translates to:
  /// **'Remove photo'**
  String get auctions_sell_removePhoto;

  /// No description provided for @auctions_sell_submit.
  ///
  /// In en, this message translates to:
  /// **'Send for review'**
  String get auctions_sell_submit;

  /// No description provided for @auctions_sell_submitHint.
  ///
  /// In en, this message translates to:
  /// **'A TolBazar moderator checks the auction before it goes live.'**
  String get auctions_sell_submitHint;

  /// No description provided for @auctions_sell_cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel auction'**
  String get auctions_sell_cancel;

  /// No description provided for @auctions_sell_draftSaved.
  ///
  /// In en, this message translates to:
  /// **'Draft saved. Add photos, then send it for review.'**
  String get auctions_sell_draftSaved;

  /// No description provided for @auctions_sell_inReview.
  ///
  /// In en, this message translates to:
  /// **'Sent for review. We will publish it after a moderator checks it.'**
  String get auctions_sell_inReview;

  /// No description provided for @auctions_sell_rejected.
  ///
  /// In en, this message translates to:
  /// **'Not approved: {reason}'**
  String auctions_sell_rejected(String reason);

  /// No description provided for @auctions_sell_viewPublic.
  ///
  /// In en, this message translates to:
  /// **'View the public page'**
  String get auctions_sell_viewPublic;

  /// No description provided for @auctions_sell_languageHint.
  ///
  /// In en, this message translates to:
  /// **'Write in the language you are using; buyers in other languages see it as written.'**
  String get auctions_sell_languageHint;

  /// No description provided for @stars_title.
  ///
  /// In en, this message translates to:
  /// **'TolBazar Stars'**
  String get stars_title;

  /// No description provided for @stars_subtitle.
  ///
  /// In en, this message translates to:
  /// **'Earn Stars when your orders are completed and swap them for coupons. Stars are reward points, not product ratings.'**
  String get stars_subtitle;

  /// No description provided for @stars_available.
  ///
  /// In en, this message translates to:
  /// **'Available Stars'**
  String get stars_available;

  /// No description provided for @stars_starsCount.
  ///
  /// In en, this message translates to:
  /// **'{n} Stars'**
  String stars_starsCount(String n);

  /// No description provided for @stars_pending.
  ///
  /// In en, this message translates to:
  /// **'{n} more on the way'**
  String stars_pending(String n);

  /// No description provided for @stars_pendingHint.
  ///
  /// In en, this message translates to:
  /// **'Stars from recent orders become usable after a few days.'**
  String get stars_pendingHint;

  /// No description provided for @stars_expiring.
  ///
  /// In en, this message translates to:
  /// **'{n} Stars expire on {date}'**
  String stars_expiring(String n, String date);

  /// No description provided for @stars_frozen.
  ///
  /// In en, this message translates to:
  /// **'Your Stars are on hold. Please contact support.'**
  String get stars_frozen;

  /// No description provided for @stars_earned.
  ///
  /// In en, this message translates to:
  /// **'Earned'**
  String get stars_earned;

  /// No description provided for @stars_redeemed.
  ///
  /// In en, this message translates to:
  /// **'Used'**
  String get stars_redeemed;

  /// No description provided for @stars_expired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get stars_expired;

  /// No description provided for @stars_rewards.
  ///
  /// In en, this message translates to:
  /// **'Rewards'**
  String get stars_rewards;

  /// No description provided for @stars_rewardsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No rewards yet. Check back soon.'**
  String get stars_rewardsEmpty;

  /// No description provided for @stars_worth.
  ///
  /// In en, this message translates to:
  /// **'{amount} off your order'**
  String stars_worth(String amount);

  /// No description provided for @stars_minOrder.
  ///
  /// In en, this message translates to:
  /// **'On orders of {amount} or more'**
  String stars_minOrder(String amount);

  /// No description provided for @stars_validDays.
  ///
  /// In en, this message translates to:
  /// **'Valid for {n} days after you redeem it'**
  String stars_validDays(String n);

  /// No description provided for @stars_redeem.
  ///
  /// In en, this message translates to:
  /// **'Redeem'**
  String get stars_redeem;

  /// No description provided for @stars_redeeming.
  ///
  /// In en, this message translates to:
  /// **'Redeeming…'**
  String get stars_redeeming;

  /// No description provided for @stars_needMore.
  ///
  /// In en, this message translates to:
  /// **'{n} more Stars needed'**
  String stars_needMore(String n);

  /// No description provided for @stars_outOfStock.
  ///
  /// In en, this message translates to:
  /// **'All gone'**
  String get stars_outOfStock;

  /// No description provided for @stars_redeemed_ok.
  ///
  /// In en, this message translates to:
  /// **'Done! Your coupon is ready. Choose it at checkout.'**
  String get stars_redeemed_ok;

  /// No description provided for @stars_coupons.
  ///
  /// In en, this message translates to:
  /// **'My coupons'**
  String get stars_coupons;

  /// No description provided for @stars_couponsEmpty.
  ///
  /// In en, this message translates to:
  /// **'No coupons yet. Redeem Stars for one.'**
  String get stars_couponsEmpty;

  /// No description provided for @stars_couponStatus_issued.
  ///
  /// In en, this message translates to:
  /// **'Ready to use'**
  String get stars_couponStatus_issued;

  /// No description provided for @stars_couponStatus_used.
  ///
  /// In en, this message translates to:
  /// **'Used'**
  String get stars_couponStatus_used;

  /// No description provided for @stars_couponStatus_expired.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get stars_couponStatus_expired;

  /// No description provided for @stars_useBy.
  ///
  /// In en, this message translates to:
  /// **'Use by {date}'**
  String stars_useBy(String date);

  /// No description provided for @stars_usedOn.
  ///
  /// In en, this message translates to:
  /// **'Used on {date}'**
  String stars_usedOn(String date);

  /// No description provided for @stars_history.
  ///
  /// In en, this message translates to:
  /// **'History'**
  String get stars_history;

  /// No description provided for @stars_historyEmpty.
  ///
  /// In en, this message translates to:
  /// **'No Stars yet. You earn them when an order is completed.'**
  String get stars_historyEmpty;

  /// No description provided for @stars_more.
  ///
  /// In en, this message translates to:
  /// **'Show more'**
  String get stars_more;

  /// No description provided for @stars_type_earn.
  ///
  /// In en, this message translates to:
  /// **'Earned from an order'**
  String get stars_type_earn;

  /// No description provided for @stars_type_redeem.
  ///
  /// In en, this message translates to:
  /// **'Swapped for a coupon'**
  String get stars_type_redeem;

  /// No description provided for @stars_type_expire.
  ///
  /// In en, this message translates to:
  /// **'Expired'**
  String get stars_type_expire;

  /// No description provided for @stars_type_admin_award.
  ///
  /// In en, this message translates to:
  /// **'Added by TolBazar'**
  String get stars_type_admin_award;

  /// No description provided for @stars_type_admin_deduction.
  ///
  /// In en, this message translates to:
  /// **'Removed by TolBazar'**
  String get stars_type_admin_deduction;

  /// No description provided for @stars_type_refund_reversal.
  ///
  /// In en, this message translates to:
  /// **'Order refunded'**
  String get stars_type_refund_reversal;

  /// No description provided for @stars_type_promo_bonus.
  ///
  /// In en, this message translates to:
  /// **'Campaign bonus'**
  String get stars_type_promo_bonus;

  /// No description provided for @stars_usableFrom.
  ///
  /// In en, this message translates to:
  /// **'Usable from {date}'**
  String stars_usableFrom(String date);

  /// No description provided for @stars_cancelled.
  ///
  /// In en, this message translates to:
  /// **'Cancelled'**
  String get stars_cancelled;

  /// No description provided for @stars_code.
  ///
  /// In en, this message translates to:
  /// **'Coupon code'**
  String get stars_code;

  /// No description provided for @ratings_title.
  ///
  /// In en, this message translates to:
  /// **'Your ratings'**
  String get ratings_title;

  /// No description provided for @ratings_subtitle.
  ///
  /// In en, this message translates to:
  /// **'Tell others how the store and the courier did. Ratings are feedback, not Stars.'**
  String get ratings_subtitle;

  /// No description provided for @ratings_toRate.
  ///
  /// In en, this message translates to:
  /// **'Waiting for your rating'**
  String get ratings_toRate;

  /// No description provided for @ratings_toRateEmpty.
  ///
  /// In en, this message translates to:
  /// **'Nothing to rate right now. You can rate a store when your order is completed, and the courier once it is delivered.'**
  String get ratings_toRateEmpty;

  /// No description provided for @ratings_yours.
  ///
  /// In en, this message translates to:
  /// **'Ratings you gave'**
  String get ratings_yours;

  /// No description provided for @ratings_yoursEmpty.
  ///
  /// In en, this message translates to:
  /// **'You have not rated anything yet.'**
  String get ratings_yoursEmpty;

  /// No description provided for @ratings_rateStore.
  ///
  /// In en, this message translates to:
  /// **'Rate {store}'**
  String ratings_rateStore(String store);

  /// No description provided for @ratings_rateDriver.
  ///
  /// In en, this message translates to:
  /// **'Rate your courier {name}'**
  String ratings_rateDriver(String name);

  /// No description provided for @ratings_rateDriverNoName.
  ///
  /// In en, this message translates to:
  /// **'Rate your courier'**
  String get ratings_rateDriverNoName;

  /// No description provided for @ratings_order.
  ///
  /// In en, this message translates to:
  /// **'Order {number}'**
  String ratings_order(String number);

  /// No description provided for @ratings_rateBy.
  ///
  /// In en, this message translates to:
  /// **'Rate by {date}'**
  String ratings_rateBy(String date);

  /// No description provided for @ratings_overall.
  ///
  /// In en, this message translates to:
  /// **'Your rating'**
  String get ratings_overall;

  /// No description provided for @ratings_outOf.
  ///
  /// In en, this message translates to:
  /// **'{n} out of 5'**
  String ratings_outOf(String n);

  /// No description provided for @ratings_choose.
  ///
  /// In en, this message translates to:
  /// **'Choose 1 to 5'**
  String get ratings_choose;

  /// No description provided for @ratings_details.
  ///
  /// In en, this message translates to:
  /// **'More detail (optional)'**
  String get ratings_details;

  /// No description provided for @ratings_topic_quality.
  ///
  /// In en, this message translates to:
  /// **'Quality'**
  String get ratings_topic_quality;

  /// No description provided for @ratings_topic_communication.
  ///
  /// In en, this message translates to:
  /// **'Communication'**
  String get ratings_topic_communication;

  /// No description provided for @ratings_topic_packaging.
  ///
  /// In en, this message translates to:
  /// **'Packaging'**
  String get ratings_topic_packaging;

  /// No description provided for @ratings_topic_preparation.
  ///
  /// In en, this message translates to:
  /// **'Preparation time'**
  String get ratings_topic_preparation;

  /// No description provided for @ratings_topic_speed.
  ///
  /// In en, this message translates to:
  /// **'Speed'**
  String get ratings_topic_speed;

  /// No description provided for @ratings_topic_behavior.
  ///
  /// In en, this message translates to:
  /// **'Behaviour'**
  String get ratings_topic_behavior;

  /// No description provided for @ratings_topic_handling.
  ///
  /// In en, this message translates to:
  /// **'Care of the goods'**
  String get ratings_topic_handling;

  /// No description provided for @ratings_comment.
  ///
  /// In en, this message translates to:
  /// **'Comment (optional)'**
  String get ratings_comment;

  /// No description provided for @ratings_commentHint.
  ///
  /// In en, this message translates to:
  /// **'Do not include phone numbers or links.'**
  String get ratings_commentHint;

  /// No description provided for @ratings_submit.
  ///
  /// In en, this message translates to:
  /// **'Send rating'**
  String get ratings_submit;

  /// No description provided for @ratings_saving.
  ///
  /// In en, this message translates to:
  /// **'Sending…'**
  String get ratings_saving;

  /// No description provided for @ratings_saved.
  ///
  /// In en, this message translates to:
  /// **'Thank you for your rating.'**
  String get ratings_saved;

  /// No description provided for @ratings_edit.
  ///
  /// In en, this message translates to:
  /// **'Change'**
  String get ratings_edit;

  /// No description provided for @ratings_save.
  ///
  /// In en, this message translates to:
  /// **'Save changes'**
  String get ratings_save;

  /// No description provided for @ratings_cancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get ratings_cancel;

  /// No description provided for @ratings_editableUntil.
  ///
  /// In en, this message translates to:
  /// **'You can change it until {date}.'**
  String ratings_editableUntil(String date);

  /// No description provided for @ratings_status_published.
  ///
  /// In en, this message translates to:
  /// **'Published'**
  String get ratings_status_published;

  /// No description provided for @ratings_status_pending_moderation.
  ///
  /// In en, this message translates to:
  /// **'Being checked by TolBazar'**
  String get ratings_status_pending_moderation;

  /// No description provided for @ratings_status_hidden.
  ///
  /// In en, this message translates to:
  /// **'Hidden by TolBazar'**
  String get ratings_status_hidden;

  /// No description provided for @ratings_status_removed.
  ///
  /// In en, this message translates to:
  /// **'Removed by TolBazar'**
  String get ratings_status_removed;

  /// No description provided for @ratings_storeReply.
  ///
  /// In en, this message translates to:
  /// **'Reply from the store'**
  String get ratings_storeReply;

  /// No description provided for @ratings_subjectStore.
  ///
  /// In en, this message translates to:
  /// **'Store'**
  String get ratings_subjectStore;

  /// No description provided for @ratings_subjectDriver.
  ///
  /// In en, this message translates to:
  /// **'Courier'**
  String get ratings_subjectDriver;

  /// No description provided for @ratings_summary.
  ///
  /// In en, this message translates to:
  /// **'{average} out of 5'**
  String ratings_summary(String average);

  /// No description provided for @ratings_count.
  ///
  /// In en, this message translates to:
  /// **'{n} ratings'**
  String ratings_count(String n);

  /// No description provided for @ratings_none.
  ///
  /// In en, this message translates to:
  /// **'No ratings yet.'**
  String get ratings_none;

  /// No description provided for @ratings_section.
  ///
  /// In en, this message translates to:
  /// **'Customer ratings'**
  String get ratings_section;

  /// No description provided for @ratings_customer.
  ///
  /// In en, this message translates to:
  /// **'Customer'**
  String get ratings_customer;

  /// No description provided for @ratings_edited.
  ///
  /// In en, this message translates to:
  /// **'edited'**
  String get ratings_edited;

  /// No description provided for @ratings_more.
  ///
  /// In en, this message translates to:
  /// **'Show more'**
  String get ratings_more;

  /// No description provided for @ratings_report.
  ///
  /// In en, this message translates to:
  /// **'Report'**
  String get ratings_report;

  /// No description provided for @ratings_reportTitle.
  ///
  /// In en, this message translates to:
  /// **'Why are you reporting this rating?'**
  String get ratings_reportTitle;

  /// No description provided for @ratings_reported.
  ///
  /// In en, this message translates to:
  /// **'Thank you. TolBazar will check it.'**
  String get ratings_reported;

  /// No description provided for @ratings_reason_spam.
  ///
  /// In en, this message translates to:
  /// **'Spam or advertising'**
  String get ratings_reason_spam;

  /// No description provided for @ratings_reason_abusive.
  ///
  /// In en, this message translates to:
  /// **'Rude or abusive'**
  String get ratings_reason_abusive;

  /// No description provided for @ratings_reason_personal_info.
  ///
  /// In en, this message translates to:
  /// **'Shares personal details'**
  String get ratings_reason_personal_info;

  /// No description provided for @ratings_reason_fake.
  ///
  /// In en, this message translates to:
  /// **'Not a real customer'**
  String get ratings_reason_fake;

  /// No description provided for @ratings_reason_other.
  ///
  /// In en, this message translates to:
  /// **'Something else'**
  String get ratings_reason_other;

  /// No description provided for @vertical_title_real_estate.
  ///
  /// In en, this message translates to:
  /// **'Property details'**
  String get vertical_title_real_estate;

  /// No description provided for @vertical_title_vehicles.
  ///
  /// In en, this message translates to:
  /// **'Vehicle details'**
  String get vertical_title_vehicles;

  /// No description provided for @vertical_title_handicrafts.
  ///
  /// In en, this message translates to:
  /// **'Handicraft details'**
  String get vertical_title_handicrafts;

  /// No description provided for @vertical_purpose.
  ///
  /// In en, this message translates to:
  /// **'For'**
  String get vertical_purpose;

  /// No description provided for @vertical_purposeValue_sale.
  ///
  /// In en, this message translates to:
  /// **'Sale'**
  String get vertical_purposeValue_sale;

  /// No description provided for @vertical_purposeValue_rent.
  ///
  /// In en, this message translates to:
  /// **'Rent'**
  String get vertical_purposeValue_rent;

  /// No description provided for @vertical_propertyType.
  ///
  /// In en, this message translates to:
  /// **'Type'**
  String get vertical_propertyType;

  /// No description provided for @vertical_propertyTypeValue_house.
  ///
  /// In en, this message translates to:
  /// **'House'**
  String get vertical_propertyTypeValue_house;

  /// No description provided for @vertical_propertyTypeValue_apartment.
  ///
  /// In en, this message translates to:
  /// **'Apartment'**
  String get vertical_propertyTypeValue_apartment;

  /// No description provided for @vertical_propertyTypeValue_land.
  ///
  /// In en, this message translates to:
  /// **'Land'**
  String get vertical_propertyTypeValue_land;

  /// No description provided for @vertical_propertyTypeValue_shop.
  ///
  /// In en, this message translates to:
  /// **'Shop'**
  String get vertical_propertyTypeValue_shop;

  /// No description provided for @vertical_propertyTypeValue_office.
  ///
  /// In en, this message translates to:
  /// **'Office'**
  String get vertical_propertyTypeValue_office;

  /// No description provided for @vertical_propertyTypeValue_other.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get vertical_propertyTypeValue_other;

  /// No description provided for @vertical_area.
  ///
  /// In en, this message translates to:
  /// **'Area'**
  String get vertical_area;

  /// No description provided for @vertical_areaValue.
  ///
  /// In en, this message translates to:
  /// **'{area} m²'**
  String vertical_areaValue(String area);

  /// No description provided for @vertical_rooms.
  ///
  /// In en, this message translates to:
  /// **'Rooms'**
  String get vertical_rooms;

  /// No description provided for @vertical_floor.
  ///
  /// In en, this message translates to:
  /// **'Floor'**
  String get vertical_floor;

  /// No description provided for @vertical_deed.
  ///
  /// In en, this message translates to:
  /// **'Title deed'**
  String get vertical_deed;

  /// No description provided for @vertical_deedValue_sharia.
  ///
  /// In en, this message translates to:
  /// **'Sharia deed (qabala)'**
  String get vertical_deedValue_sharia;

  /// No description provided for @vertical_deedValue_customary.
  ///
  /// In en, this message translates to:
  /// **'Customary deed'**
  String get vertical_deedValue_customary;

  /// No description provided for @vertical_deedValue_other.
  ///
  /// In en, this message translates to:
  /// **'Other deed'**
  String get vertical_deedValue_other;

  /// No description provided for @vertical_noDeed.
  ///
  /// In en, this message translates to:
  /// **'No deed'**
  String get vertical_noDeed;

  /// No description provided for @vertical_features.
  ///
  /// In en, this message translates to:
  /// **'Features'**
  String get vertical_features;

  /// No description provided for @vertical_feature_water.
  ///
  /// In en, this message translates to:
  /// **'Water'**
  String get vertical_feature_water;

  /// No description provided for @vertical_feature_electricity.
  ///
  /// In en, this message translates to:
  /// **'Electricity'**
  String get vertical_feature_electricity;

  /// No description provided for @vertical_feature_solar.
  ///
  /// In en, this message translates to:
  /// **'Solar power'**
  String get vertical_feature_solar;

  /// No description provided for @vertical_feature_generator.
  ///
  /// In en, this message translates to:
  /// **'Generator'**
  String get vertical_feature_generator;

  /// No description provided for @vertical_feature_well.
  ///
  /// In en, this message translates to:
  /// **'Well'**
  String get vertical_feature_well;

  /// No description provided for @vertical_feature_parking.
  ///
  /// In en, this message translates to:
  /// **'Parking'**
  String get vertical_feature_parking;

  /// No description provided for @vertical_feature_garden.
  ///
  /// In en, this message translates to:
  /// **'Garden'**
  String get vertical_feature_garden;

  /// No description provided for @vertical_feature_furnished.
  ///
  /// In en, this message translates to:
  /// **'Furnished'**
  String get vertical_feature_furnished;

  /// No description provided for @vertical_feature_heating.
  ///
  /// In en, this message translates to:
  /// **'Heating'**
  String get vertical_feature_heating;

  /// No description provided for @vertical_feature_basement.
  ///
  /// In en, this message translates to:
  /// **'Basement'**
  String get vertical_feature_basement;

  /// No description provided for @vertical_feature_balcony.
  ///
  /// In en, this message translates to:
  /// **'Balcony'**
  String get vertical_feature_balcony;

  /// No description provided for @vertical_feature_security.
  ///
  /// In en, this message translates to:
  /// **'Guard / security'**
  String get vertical_feature_security;

  /// No description provided for @vertical_make.
  ///
  /// In en, this message translates to:
  /// **'Make'**
  String get vertical_make;

  /// No description provided for @vertical_model.
  ///
  /// In en, this message translates to:
  /// **'Model'**
  String get vertical_model;

  /// No description provided for @vertical_year.
  ///
  /// In en, this message translates to:
  /// **'Year'**
  String get vertical_year;

  /// No description provided for @vertical_mileage.
  ///
  /// In en, this message translates to:
  /// **'Mileage'**
  String get vertical_mileage;

  /// No description provided for @vertical_mileageValue.
  ///
  /// In en, this message translates to:
  /// **'{km} km'**
  String vertical_mileageValue(String km);

  /// No description provided for @vertical_fuel.
  ///
  /// In en, this message translates to:
  /// **'Fuel'**
  String get vertical_fuel;

  /// No description provided for @vertical_fuelValue_petrol.
  ///
  /// In en, this message translates to:
  /// **'Petrol'**
  String get vertical_fuelValue_petrol;

  /// No description provided for @vertical_fuelValue_diesel.
  ///
  /// In en, this message translates to:
  /// **'Diesel'**
  String get vertical_fuelValue_diesel;

  /// No description provided for @vertical_fuelValue_hybrid.
  ///
  /// In en, this message translates to:
  /// **'Hybrid'**
  String get vertical_fuelValue_hybrid;

  /// No description provided for @vertical_fuelValue_electric.
  ///
  /// In en, this message translates to:
  /// **'Electric'**
  String get vertical_fuelValue_electric;

  /// No description provided for @vertical_fuelValue_lpg.
  ///
  /// In en, this message translates to:
  /// **'LPG'**
  String get vertical_fuelValue_lpg;

  /// No description provided for @vertical_fuelValue_cng.
  ///
  /// In en, this message translates to:
  /// **'CNG'**
  String get vertical_fuelValue_cng;

  /// No description provided for @vertical_transmission.
  ///
  /// In en, this message translates to:
  /// **'Gearbox'**
  String get vertical_transmission;

  /// No description provided for @vertical_transmissionValue_manual.
  ///
  /// In en, this message translates to:
  /// **'Manual'**
  String get vertical_transmissionValue_manual;

  /// No description provided for @vertical_transmissionValue_automatic.
  ///
  /// In en, this message translates to:
  /// **'Automatic'**
  String get vertical_transmissionValue_automatic;

  /// No description provided for @vertical_plate.
  ///
  /// In en, this message translates to:
  /// **'Plate province'**
  String get vertical_plate;

  /// No description provided for @vertical_customs.
  ///
  /// In en, this message translates to:
  /// **'Customs cleared'**
  String get vertical_customs;

  /// No description provided for @vertical_yes.
  ///
  /// In en, this message translates to:
  /// **'Yes'**
  String get vertical_yes;

  /// No description provided for @vertical_no.
  ///
  /// In en, this message translates to:
  /// **'No'**
  String get vertical_no;

  /// No description provided for @vertical_origin.
  ///
  /// In en, this message translates to:
  /// **'Made in'**
  String get vertical_origin;

  /// No description provided for @vertical_artisan.
  ///
  /// In en, this message translates to:
  /// **'Artisan'**
  String get vertical_artisan;

  /// No description provided for @vertical_materials.
  ///
  /// In en, this message translates to:
  /// **'Materials'**
  String get vertical_materials;

  /// No description provided for @vertical_technique.
  ///
  /// In en, this message translates to:
  /// **'Technique'**
  String get vertical_technique;

  /// No description provided for @vertical_handmade.
  ///
  /// In en, this message translates to:
  /// **'Made by hand'**
  String get vertical_handmade;

  /// No description provided for @vertical_enquiry.
  ///
  /// In en, this message translates to:
  /// **'Sold by enquiry: contact the store to buy.'**
  String get vertical_enquiry;

  /// No description provided for @vertical_contact.
  ///
  /// In en, this message translates to:
  /// **'Show the store phone number'**
  String get vertical_contact;

  /// No description provided for @vertical_contactLoading.
  ///
  /// In en, this message translates to:
  /// **'Loading…'**
  String get vertical_contactLoading;

  /// No description provided for @vertical_call.
  ///
  /// In en, this message translates to:
  /// **'Call {store}'**
  String vertical_call(String store);

  /// No description provided for @vertical_noPhone.
  ///
  /// In en, this message translates to:
  /// **'This store has no phone number listed.'**
  String get vertical_noPhone;

  /// No description provided for @vertical_filters.
  ///
  /// In en, this message translates to:
  /// **'Filters'**
  String get vertical_filters;

  /// No description provided for @vertical_yearMin.
  ///
  /// In en, this message translates to:
  /// **'Year from'**
  String get vertical_yearMin;

  /// No description provided for @vertical_yearMax.
  ///
  /// In en, this message translates to:
  /// **'Year to'**
  String get vertical_yearMax;

  /// No description provided for @vertical_roomsMin.
  ///
  /// In en, this message translates to:
  /// **'Rooms (at least)'**
  String get vertical_roomsMin;

  /// No description provided for @vertical_areaMin.
  ///
  /// In en, this message translates to:
  /// **'Area from (m²)'**
  String get vertical_areaMin;

  /// No description provided for @vertical_any.
  ///
  /// In en, this message translates to:
  /// **'Any'**
  String get vertical_any;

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

  /// No description provided for @auctions_bids.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} bid} other{{countText} bids}}'**
  String auctions_bids(int count, String countText);

  /// No description provided for @auctions_liveCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} live auction} other{{countText} live auctions}}'**
  String auctions_liveCount(int count, String countText);

  /// No description provided for @auctions_salesCount.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} completed sale} other{{countText} completed sales}}'**
  String auctions_salesCount(int count, String countText);

  /// No description provided for @auctions_sell_hours.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} hour} other{{countText} hours}}'**
  String auctions_sell_hours(int count, String countText);

  /// No description provided for @auctions_sell_days.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, one{{countText} day} other{{countText} days}}'**
  String auctions_sell_days(int count, String countText);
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
