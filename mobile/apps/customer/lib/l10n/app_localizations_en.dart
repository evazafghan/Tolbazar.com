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
  String get nav_orders => 'Orders';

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
  String get error_QUOTE_EXPIRED =>
      'Your checkout timed out. Please check it again.';

  @override
  String get error_PRICE_CHANGED =>
      'A price changed. Please check your order again.';

  @override
  String get error_STOCK_CHANGED =>
      'Stock changed. Please check your order again.';

  @override
  String get error_QUOTE_NOT_PLACEABLE =>
      'Please fix the problems shown before placing the order.';

  @override
  String get error_QUOTE_ALREADY_PLACED => 'This order was already placed.';

  @override
  String get error_QUOTE_NOT_FOUND =>
      'Your checkout was not found. Please start again.';

  @override
  String get error_ADDRESS_NOT_FOUND => 'That address was not found.';

  @override
  String get error_CART_EMPTY => 'Your cart is empty.';

  @override
  String get error_PAYMENT_METHOD_UNAVAILABLE =>
      'That payment method is not available.';

  @override
  String get error_CANCEL_NOT_ALLOWED =>
      'This order can no longer be cancelled.';

  @override
  String get error_RETURN_NOT_ALLOWED => 'This order cannot be returned.';

  @override
  String get error_RETURN_WINDOW_CLOSED => 'The return period has ended.';

  @override
  String get error_TRANSITION_NOT_ALLOWED =>
      'This order has already changed. Please refresh.';

  @override
  String get error_IDEMPOTENCY_IN_PROGRESS =>
      'Your order is still being placed. Please wait.';

  @override
  String get error_OFFER_TAKEN => 'Another driver already took this delivery.';

  @override
  String get error_OFFER_EXPIRED => 'This offer has expired.';

  @override
  String get error_DRIVER_AT_CAPACITY =>
      'Finish a current delivery before taking another.';

  @override
  String get error_DELIVERY_CODE_INVALID => 'The delivery code is incorrect.';

  @override
  String get error_DELIVERY_CODE_LOCKED =>
      'Too many wrong codes. Call TolBazar support.';

  @override
  String get error_LOCATION_REQUIRED =>
      'Share your location before going online.';

  @override
  String get error_DRIVER_NOT_APPROVED => 'Your driver account is not active.';

  @override
  String get error_PLATFORM_DRIVER_ONLY => 'This is only for TolBazar drivers.';

  @override
  String get checkout_title => 'Checkout';

  @override
  String get checkout_deliverTo => 'Delivery address';

  @override
  String get checkout_noAddress => 'No address: I\'ll pick up';

  @override
  String get checkout_addAddress => 'Add a new address';

  @override
  String get checkout_howToReceive => 'How do you want to receive it?';

  @override
  String get checkout_free => 'Free';

  @override
  String checkout_eta(String min, String max) {
    return '$min–$max min';
  }

  @override
  String checkout_etaHours(String min, String max) {
    return '$min–$max hours';
  }

  @override
  String checkout_etaExact(String min) {
    return '$min min';
  }

  @override
  String checkout_etaHoursExact(String min) {
    return '$min hours';
  }

  @override
  String checkout_distance(String km) {
    return '$km km away';
  }

  @override
  String get checkout_method_vendor_delivery => 'Store delivery';

  @override
  String get checkout_method_platform_delivery => 'TolBazar delivery';

  @override
  String get checkout_method_pickup => 'Pick up at the store';

  @override
  String get checkout_reason_NOT_OFFERED => 'Not offered by this store';

  @override
  String get checkout_reason_NOT_YET_AVAILABLE => 'Coming soon';

  @override
  String get checkout_reason_ADDRESS_REQUIRED =>
      'Choose a delivery address first';

  @override
  String get checkout_reason_OUT_OF_RANGE =>
      'Outside this store\'s delivery area';

  @override
  String get checkout_reason_OUT_OF_AREA =>
      'TolBazar does not deliver to this area yet';

  @override
  String checkout_pickupAt(String address) {
    return 'Pick up at: $address';
  }

  @override
  String get checkout_issue_ITEM_UNAVAILABLE =>
      'An item is no longer available.';

  @override
  String get checkout_issue_ITEM_QUANTITY_LIMIT =>
      'An item is over the per-order limit.';

  @override
  String get checkout_issue_ITEM_INSUFFICIENT_STOCK =>
      'Not enough stock for an item.';

  @override
  String get checkout_issue_STORE_UNAVAILABLE =>
      'This store is not taking orders right now.';

  @override
  String get checkout_issue_NO_FULFILLMENT_METHOD =>
      'This store can\'t get the order to you yet.';

  @override
  String get checkout_issue_METHOD_UNAVAILABLE =>
      'Choose another way to receive this order.';

  @override
  String checkout_issue_BELOW_MIN_ORDER(String amount) {
    return 'Below this store\'s minimum order of $amount.';
  }

  @override
  String get checkout_issue_CURRENCY_MISMATCH =>
      'This order can\'t be priced right now.';

  @override
  String get checkout_issue_CART_EMPTY => 'Your cart is empty.';

  @override
  String get checkout_fixInCart => 'Change your cart';

  @override
  String get checkout_subtotal => 'Items';

  @override
  String get checkout_deliveryFee => 'Delivery';

  @override
  String get checkout_total => 'Total';

  @override
  String checkout_savings(String amount) {
    return 'You save $amount';
  }

  @override
  String get checkout_payment => 'Payment';

  @override
  String get checkout_cod => 'Cash when you receive it';

  @override
  String get checkout_codHint =>
      'Pay the store or courier in cash when you get your order. Online payment comes later.';

  @override
  String get checkout_note => 'Note for the stores (optional)';

  @override
  String get checkout_place => 'Place order';

  @override
  String get checkout_placing => 'Placing your order…';

  @override
  String get checkout_changed =>
      'Prices or stock changed. Please check your order again.';

  @override
  String get checkout_expired => 'Your checkout timed out, so we refreshed it.';

  @override
  String get address_label => 'Label (e.g. Home)';

  @override
  String get address_recipientName => 'Recipient name';

  @override
  String get address_recipientPhone => 'Recipient mobile number';

  @override
  String get address_province => 'Province';

  @override
  String get address_chooseProvince => 'Choose a province';

  @override
  String get address_landmark => 'Landmark and directions';

  @override
  String get address_landmarkHint => 'e.g. behind the blue mosque, second gate';

  @override
  String get address_addressLine => 'Street and house (optional)';

  @override
  String get address_location => 'Location';

  @override
  String get address_useLocation => 'Use my current location';

  @override
  String get address_locating => 'Finding your location…';

  @override
  String get address_locationSet => 'Location set';

  @override
  String get address_locationDenied =>
      'We couldn\'t get your location. Allow location access and try again.';

  @override
  String get address_locationRequired =>
      'Your location is needed so stores can deliver to you.';

  @override
  String get address_save => 'Save address';

  @override
  String get address_cancel => 'Cancel';

  @override
  String get orders_title => 'My orders';

  @override
  String get orders_empty => 'You have no orders yet.';

  @override
  String orders_number(String number) {
    return 'Order $number';
  }

  @override
  String orders_placedOn(String date) {
    return 'Placed $date';
  }

  @override
  String get orders_placedBanner => 'Thank you! Your order has been placed.';

  @override
  String get orders_placedHint =>
      'Each store confirms its part of the order. Pay in cash when you receive it.';

  @override
  String get orders_status_pending_payment => 'Awaiting payment';

  @override
  String get orders_status_in_progress => 'In progress';

  @override
  String get orders_status_partially_completed => 'Partly completed';

  @override
  String get orders_status_completed => 'Completed';

  @override
  String get orders_status_cancelled => 'Cancelled';

  @override
  String get orders_voStatus_pending_payment => 'Awaiting payment';

  @override
  String get orders_voStatus_placed => 'Waiting for the store';

  @override
  String get orders_voStatus_accepted => 'Accepted';

  @override
  String get orders_voStatus_rejected => 'Declined by the store';

  @override
  String get orders_voStatus_preparing => 'Being prepared';

  @override
  String get orders_voStatus_ready => 'Ready for delivery';

  @override
  String get orders_voStatus_ready_for_pickup => 'Ready for pickup';

  @override
  String get orders_voStatus_out_for_delivery => 'On the way';

  @override
  String get orders_voStatus_delivered => 'Delivered';

  @override
  String get orders_voStatus_picked_up => 'Picked up';

  @override
  String get orders_voStatus_completed => 'Completed';

  @override
  String get orders_voStatus_cancelled => 'Cancelled';

  @override
  String get orders_voStatus_return_requested => 'Return requested';

  @override
  String get orders_voStatus_returned => 'Returned';

  @override
  String get orders_voStatus_refunded => 'Refunded';

  @override
  String get orders_pickupCode => 'Pickup code';

  @override
  String get orders_pickupCodeHint => 'Show this code at the store.';

  @override
  String get orders_storePhone => 'Store phone';

  @override
  String get orders_note => 'Your note';

  @override
  String get orders_cancel => 'Cancel this part';

  @override
  String get orders_cancelReason => 'Why are you cancelling?';

  @override
  String get orders_confirmCancel => 'Cancel order';

  @override
  String get orders_keep => 'Keep it';

  @override
  String get orders_reason_changed_mind => 'I changed my mind';

  @override
  String get orders_reason_ordered_by_mistake => 'Ordered by mistake';

  @override
  String get orders_reason_found_cheaper => 'Found it cheaper';

  @override
  String get orders_reason_delivery_too_slow => 'Delivery is too slow';

  @override
  String get orders_reason_other => 'Other reason';

  @override
  String get orders_requestReturn => 'Request a return';

  @override
  String get orders_returnReason => 'What is wrong with the order?';

  @override
  String orders_returnBy(String date) {
    return 'You can ask for a return until $date';
  }

  @override
  String get orders_sendReturn => 'Send return request';

  @override
  String orders_refund(String amount) {
    return 'Refund $amount';
  }

  @override
  String get orders_refundStatus_requested => 'requested';

  @override
  String get orders_refundStatus_approved => 'approved';

  @override
  String get orders_refundStatus_processing => 'in progress';

  @override
  String get orders_refundStatus_completed => 'paid';

  @override
  String get orders_refundStatus_rejected => 'declined';

  @override
  String get orders_history => 'Progress';

  @override
  String get orders_more => 'Show more orders';

  @override
  String get orders_view => 'View order';

  @override
  String get tracking_title => 'Delivery';

  @override
  String get tracking_code => 'Delivery code';

  @override
  String get tracking_codeHint =>
      'Give this code to the courier only when you have your order in hand.';

  @override
  String tracking_courier(String name) {
    return '$name is bringing your order';
  }

  @override
  String get tracking_waiting => 'Looking for a courier';

  @override
  String get tracking_assigned => 'A courier is on the way to the store';

  @override
  String get tracking_onTheWay => 'Your order is on the way';

  @override
  String get tracking_delivered => 'Delivered';

  @override
  String get tracking_failed =>
      'The courier could not deliver. The store will contact you.';

  @override
  String get tracking_cancelled => 'Delivery cancelled';

  @override
  String tracking_position(String time) {
    return 'Courier position (updated $time)';
  }

  @override
  String get tracking_vehicle_bicycle => 'Bicycle';

  @override
  String get tracking_vehicle_motorcycle => 'Motorcycle';

  @override
  String get tracking_vehicle_car => 'Car';

  @override
  String get tracking_vehicle_van => 'Van';

  @override
  String get tracking_vehicle_rickshaw => 'Rickshaw';

  @override
  String get tracking_track => 'Track delivery';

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
