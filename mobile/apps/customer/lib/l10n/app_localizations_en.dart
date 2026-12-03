// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get app_name => 'TolBazar';

  @override
  String get app_tagline => 'Everything Afghanistan sells, in one bazaar';

  @override
  String get app_skipToContent => 'Skip to content';

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'Language';

  @override
  String get nav_home => 'Home';

  @override
  String get nav_categories => 'Categories';

  @override
  String get nav_cart => 'Cart';

  @override
  String get nav_wishlist => 'Wishlist';

  @override
  String get nav_account => 'Account';

  @override
  String get nav_search => 'Search';

  @override
  String get common_seeAll => 'See all';

  @override
  String get common_retry => 'Try again';

  @override
  String get common_loading => 'Loading…';

  @override
  String get common_back => 'Back';

  @override
  String get common_close => 'Close';

  @override
  String get common_previous => 'Previous';

  @override
  String get common_next => 'Next';

  @override
  String common_pageOf(String page, String pages) {
    return 'Page $page of $pages';
  }

  @override
  String get common_demoImage => 'Placeholder image';

  @override
  String get home_heroTitle => 'Shop from stores across Afghanistan';

  @override
  String get home_heroSubtitle =>
      'Compare prices, pick up nearby or get it delivered.';

  @override
  String get home_categories => 'Shop by category';

  @override
  String get home_latest => 'New arrivals';

  @override
  String get home_deals => 'On sale now';

  @override
  String get search_placeholder => 'Search products and stores';

  @override
  String get search_title => 'Search';

  @override
  String search_resultsFor(String query) {
    return 'Results for “$query”';
  }

  @override
  String get search_noResults => 'No products match your search.';

  @override
  String get search_noResultsHint =>
      'Check the spelling or try a broader word.';

  @override
  String get search_sort => 'Sort';

  @override
  String get search_sortRelevance => 'Best match';

  @override
  String get search_sortPriceAsc => 'Price: low to high';

  @override
  String get search_sortPriceDesc => 'Price: high to low';

  @override
  String get search_sortNewest => 'Newest';

  @override
  String get search_inStockOnly => 'In stock only';

  @override
  String get search_allCategories => 'All categories';

  @override
  String get search_apply => 'Apply';

  @override
  String get product_addToCart => 'Add to cart';

  @override
  String get product_added => 'Added to cart';

  @override
  String get product_inStock => 'In stock';

  @override
  String get product_outOfStock => 'Out of stock';

  @override
  String get product_lowStock => 'Only a few left';

  @override
  String product_soldBy(String store) {
    return 'Sold by $store';
  }

  @override
  String get product_condition_new => 'New';

  @override
  String get product_condition_used => 'Used';

  @override
  String get product_condition_refurbished => 'Refurbished';

  @override
  String product_maxPerOrder(String max) {
    return 'Limit $max per order';
  }

  @override
  String product_saleEnds(String date) {
    return 'Sale ends $date';
  }

  @override
  String get product_description => 'Description';

  @override
  String get product_quantity => 'Quantity';

  @override
  String get product_save => 'Save to wishlist';

  @override
  String get product_saved => 'Saved';

  @override
  String product_discount(String percent) {
    return '-$percent%';
  }

  @override
  String get store_products => 'Products';

  @override
  String store_minOrder(String amount) {
    return 'Minimum order $amount';
  }

  @override
  String get store_pickup => 'Pickup';

  @override
  String get store_platformDelivery => 'TolBazar delivery';

  @override
  String get store_vendorDelivery => 'Store delivery';

  @override
  String store_prepTime(String minutes) {
    return 'Ready in about $minutes min';
  }

  @override
  String get store_noProducts => 'This store has no products yet.';

  @override
  String get cart_title => 'Cart';

  @override
  String get cart_empty => 'Your cart is empty.';

  @override
  String get cart_emptyHint => 'Browse the bazaar and add something you like.';

  @override
  String get cart_startShopping => 'Start shopping';

  @override
  String get cart_subtotal => 'Subtotal';

  @override
  String get cart_total => 'Total';

  @override
  String get cart_remove => 'Remove';

  @override
  String get cart_increase => 'Increase quantity';

  @override
  String get cart_decrease => 'Decrease quantity';

  @override
  String get cart_clear => 'Empty cart';

  @override
  String get cart_checkout => 'Checkout';

  @override
  String get cart_checkoutSoon => 'Checkout opens soon. Your cart is saved.';

  @override
  String cart_minOrderNotMet(String amount) {
    return 'Add $amount more to reach this store\'s minimum order.';
  }

  @override
  String get cart_fixIssues =>
      'Some items need your attention before checkout.';

  @override
  String get cart_issue_UNAVAILABLE => 'No longer available';

  @override
  String cart_issue_INSUFFICIENT_STOCK(String available) {
    return 'Only $available left';
  }

  @override
  String cart_issue_QUANTITY_LIMIT(String max) {
    return 'Limit $max per order';
  }

  @override
  String get wishlist_title => 'Wishlist';

  @override
  String get wishlist_empty => 'You haven\'t saved anything yet.';

  @override
  String get wishlist_unavailable => 'Currently unavailable';

  @override
  String get wishlist_remove => 'Remove from wishlist';

  @override
  String get wishlist_signInPrompt =>
      'Sign in to save products and see them on all your devices.';

  @override
  String get auth_signIn => 'Sign in';

  @override
  String get auth_signOut => 'Sign out';

  @override
  String get auth_phone => 'Mobile number';

  @override
  String get auth_phoneHint => 'Afghan mobile number, e.g. 0790 123 456';

  @override
  String get auth_sendCode => 'Send code';

  @override
  String get auth_code => 'Verification code';

  @override
  String auth_codeSent(String phone) {
    return 'We sent a code by SMS to $phone.';
  }

  @override
  String get auth_verify => 'Verify and sign in';

  @override
  String get auth_changePhone => 'Change number';

  @override
  String auth_resendIn(String seconds) {
    return 'Resend code in $seconds s';
  }

  @override
  String get auth_resend => 'Resend code';

  @override
  String auth_signedInAs(String phone) {
    return 'Signed in as $phone';
  }

  @override
  String get error_title => 'Something went wrong';

  @override
  String get error_generic => 'Please try again in a moment.';

  @override
  String get error_notFound => 'We couldn\'t find that page.';

  @override
  String get error_offline => 'You\'re offline. Showing what we have.';

  @override
  String get error_OFFER_UNAVAILABLE => 'This product is no longer available.';

  @override
  String get error_INSUFFICIENT_STOCK => 'Not enough stock for that quantity.';

  @override
  String get error_QUANTITY_LIMIT =>
      'That quantity is over the per-order limit.';

  @override
  String get error_CART_FULL => 'Your cart is full.';

  @override
  String get error_WISHLIST_FULL => 'Your wishlist is full.';

  @override
  String get error_OTP_INVALID => 'That code is not correct.';

  @override
  String get error_OTP_EXPIRED => 'That code has expired. Request a new one.';

  @override
  String get error_VALIDATION_FAILED => 'Please check what you entered.';

  @override
  String get error_OTP_ATTEMPTS_EXCEEDED =>
      'Too many wrong codes. Request a new code.';

  @override
  String get error_OTP_LIMIT_REACHED =>
      'Too many codes requested. Please try again later.';

  @override
  String get error_OTP_RESEND_TOO_SOON =>
      'Please wait before requesting another code.';

  @override
  String get error_RATE_LIMITED =>
      'Too many attempts. Please wait and try again.';

  @override
  String search_results(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText products',
      one: '$countText product',
    );
    return '$_temp0';
  }

  @override
  String product_offers(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText stores sell this',
      one: '$countText store sells this',
    );
    return '$_temp0';
  }

  @override
  String cart_items(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText items',
      one: '$countText item',
    );
    return '$_temp0';
  }
}
