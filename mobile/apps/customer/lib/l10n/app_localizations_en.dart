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
  String get nav_auctions => 'Auctions';

  @override
  String get nav_stars => 'Stars';

  @override
  String get nav_ratings => 'Ratings';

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
  String get error_SELLER_PROFILE_REQUIRED => 'Create a seller profile first.';

  @override
  String get error_SELLER_SUSPENDED => 'Your seller account is suspended.';

  @override
  String get error_SELLER_COMMISSION_OWED =>
      'Pay the commission you owe at a TolBazar office before listing again.';

  @override
  String get error_AUCTION_IMAGE_REQUIRED => 'Add at least one photo.';

  @override
  String get error_AUCTION_DURATION_INVALID =>
      'That start time or duration is not allowed.';

  @override
  String get error_SELLER_AUCTION_LIMIT => 'You have too many open auctions.';

  @override
  String get error_AUCTION_STATUS_CONFLICT =>
      'This auction can no longer be changed.';

  @override
  String get error_AUCTION_HAS_BIDS =>
      'An auction with bids cannot be cancelled.';

  @override
  String get error_AUCTION_CLOSED => 'This auction is not taking bids.';

  @override
  String get error_SELF_BID => 'You cannot bid on your own auction.';

  @override
  String get error_BID_BELOW_MINIMUM =>
      'Someone bid first. Bid at least the new minimum.';

  @override
  String get error_BID_TOO_HIGH =>
      'That bid looks too high. Please check the amount.';

  @override
  String get error_ALREADY_HIGHEST_BIDDER =>
      'You already have the highest bid.';

  @override
  String get error_PHONE_NOT_VERIFIED => 'Verify your phone number first.';

  @override
  String get error_ACCOUNT_NOT_ACTIVE => 'Your account is not active.';

  @override
  String get error_AUCTION_PARTY_ONLY =>
      'Only the buyer or the seller can do this.';

  @override
  String get error_TRANSACTION_STATUS_CONFLICT =>
      'This sale has already moved on.';

  @override
  String get error_ALREADY_HANDED_OVER => 'The item was already handed over.';

  @override
  String get error_FULFILLMENT_NOT_OFFERED =>
      'This auction does not offer that handover.';

  @override
  String get error_PAYMENT_NOT_YET_DUE =>
      'The buyer still has time to collect it.';

  @override
  String get error_IMAGE_LIMIT_REACHED =>
      'You have added the most photos allowed.';

  @override
  String get error_IMAGE_TYPE_NOT_ALLOWED => 'Use a JPEG, PNG or WebP photo.';

  @override
  String get error_IMAGE_UNREADABLE =>
      'That photo could not be read. Try another one.';

  @override
  String get error_IMAGE_DIMENSIONS_INVALID =>
      'That photo is too small or too large.';

  @override
  String get error_STARS_INSUFFICIENT =>
      'You don\'t have enough Stars for this.';

  @override
  String get error_STARS_WALLET_FROZEN =>
      'Your Stars are on hold. Please contact support.';

  @override
  String get error_REWARD_NOT_FOUND => 'This reward is no longer available.';

  @override
  String get error_REWARD_OUT_OF_STOCK => 'This reward has run out.';

  @override
  String get error_COUPON_NOT_FOUND => 'This coupon can\'t be found.';

  @override
  String get error_COUPON_USED => 'This coupon has already been used.';

  @override
  String get error_COUPON_EXPIRED => 'This coupon has expired.';

  @override
  String get error_COUPON_MIN_ORDER =>
      'Your order is below this coupon\'s minimum.';

  @override
  String get error_RATING_NOT_ELIGIBLE =>
      'You can rate this only after the order is completed (or delivered, for the courier).';

  @override
  String get error_RATING_WINDOW_CLOSED =>
      'The time to rate this order has passed.';

  @override
  String get error_RATING_EXISTS =>
      'You have already rated this. You can change your rating instead.';

  @override
  String get error_RATING_NOT_EDITABLE =>
      'This rating can no longer be changed.';

  @override
  String get error_RATING_OWN_STORE => 'You cannot rate a store you work for.';

  @override
  String get error_RATING_COMMENT_CONTACT =>
      'Please remove phone numbers, links and e-mail addresses.';

  @override
  String get error_RATING_CATEGORY_UNKNOWN =>
      'One of the rating topics is not valid.';

  @override
  String get error_RATING_REPORTED => 'You have already reported this rating.';

  @override
  String get error_OFFER_ENQUIRY_ONLY =>
      'This item is sold by enquiry: contact the store.';

  @override
  String get error_AUCTION_DETAILS_REQUIRED =>
      'Add the details this category needs (for example the year of a vehicle or the area of a property).';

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
  String get checkout_issue_COUPON_NOT_FOUND => 'This coupon can\'t be found.';

  @override
  String get checkout_issue_COUPON_USED => 'This coupon has already been used.';

  @override
  String get checkout_issue_COUPON_EXPIRED => 'This coupon has expired.';

  @override
  String get checkout_issue_COUPON_CURRENCY =>
      'This coupon can\'t be used for this order.';

  @override
  String checkout_issue_COUPON_MIN_ORDER(String amount) {
    return 'Add more items to use this coupon (minimum $amount).';
  }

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
  String get checkout_coupon => 'Stars coupon';

  @override
  String get checkout_noCoupon => 'No coupon';

  @override
  String checkout_couponOption(String name, String amount) {
    return '$name · $amount off';
  }

  @override
  String get checkout_starsDiscount => 'Stars coupon';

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
  String get auctions_title => 'Auctions';

  @override
  String get auctions_subtitle =>
      'Bid on items sold by people across Afghanistan';

  @override
  String get auctions_tabs_live => 'Live';

  @override
  String get auctions_tabs_scheduled => 'Starting soon';

  @override
  String get auctions_tabs_ended => 'Ended';

  @override
  String get auctions_sort_label => 'Sort';

  @override
  String get auctions_sort_ending_soon => 'Ending soon';

  @override
  String get auctions_sort_newest => 'Newest';

  @override
  String get auctions_sort_price_asc => 'Price: low to high';

  @override
  String get auctions_sort_price_desc => 'Price: high to low';

  @override
  String get auctions_sort_most_bids => 'Most bids';

  @override
  String get auctions_empty => 'No auctions here yet.';

  @override
  String get auctions_status_draft => 'Draft';

  @override
  String get auctions_status_pending_review => 'In review';

  @override
  String get auctions_status_scheduled => 'Starting soon';

  @override
  String get auctions_status_live => 'Live';

  @override
  String get auctions_status_won => 'Sold';

  @override
  String get auctions_status_unsold => 'Not sold';

  @override
  String get auctions_status_cancelled => 'Cancelled';

  @override
  String get auctions_status_rejected => 'Rejected';

  @override
  String get auctions_currentBid => 'Current bid';

  @override
  String get auctions_startingPrice => 'Starting price';

  @override
  String auctions_endsIn(String time) {
    return 'Ends in $time';
  }

  @override
  String auctions_startsIn(String time) {
    return 'Starts in $time';
  }

  @override
  String auctions_endedOn(String date) {
    return 'Ended $date';
  }

  @override
  String auctions_endsAt(String date) {
    return 'Ends $date';
  }

  @override
  String auctions_time_days(String days, String hours) {
    return '$days d $hours h';
  }

  @override
  String auctions_time_hours(String hours, String minutes) {
    return '$hours h $minutes min';
  }

  @override
  String auctions_time_minutes(String minutes, String seconds) {
    return '$minutes min $seconds s';
  }

  @override
  String get auctions_endingNow => 'Ending now';

  @override
  String get auctions_reserveNotMet => 'Reserve price not met yet';

  @override
  String get auctions_reserveMet => 'Reserve price met';

  @override
  String get auctions_seller => 'Seller';

  @override
  String auctions_memberSince(String date) {
    return 'Member since $date';
  }

  @override
  String get auctions_location => 'Location';

  @override
  String get auctions_handover => 'Handover';

  @override
  String get auctions_pickup => 'Pickup from the seller';

  @override
  String get auctions_sellerDelivery => 'The seller delivers';

  @override
  String get auctions_cashOnly =>
      'Pay the seller in cash when you receive the item.';

  @override
  String auctions_antiSnipe(String minutes, String extension) {
    return 'A bid in the last $minutes minutes extends the auction by $extension minutes.';
  }

  @override
  String get auctions_extended => 'Extended by late bids';

  @override
  String get auctions_history => 'Bid history';

  @override
  String get auctions_noBids => 'No bids yet. Be the first!';

  @override
  String auctions_bidderN(String n) {
    return 'Bidder $n';
  }

  @override
  String get auctions_you => 'You';

  @override
  String get auctions_yourBid => 'Your bid (AFN)';

  @override
  String auctions_minimumBid(String amount) {
    return 'Minimum bid: $amount';
  }

  @override
  String get auctions_placeBid => 'Place bid';

  @override
  String get auctions_bidPlaced =>
      'Your bid is in. You are the highest bidder.';

  @override
  String get auctions_leading => 'You are the highest bidder';

  @override
  String get auctions_signInToBid => 'Sign in to bid';

  @override
  String get auctions_yourAuction => 'This is your auction.';

  @override
  String get auctions_watch => 'Watch';

  @override
  String get auctions_watching => 'Watching';

  @override
  String get auctions_notStarted => 'Bidding opens when the auction starts.';

  @override
  String get auctions_closed => 'Bidding has ended.';

  @override
  String get auctions_wonByYou => 'You won this auction.';

  @override
  String get auctions_seeDeal => 'See how to collect it';

  @override
  String get auctions_my_title => 'My auctions';

  @override
  String get auctions_my_tabs_bids => 'My bids';

  @override
  String get auctions_my_tabs_watching => 'Watching';

  @override
  String get auctions_my_tabs_won => 'Won';

  @override
  String get auctions_my_tabs_sold => 'Sold';

  @override
  String get auctions_my_tabs_selling => 'Selling';

  @override
  String get auctions_my_empty_bids => 'You have not bid on anything yet.';

  @override
  String get auctions_my_empty_watching => 'You are not watching any auction.';

  @override
  String get auctions_my_empty_won => 'Auctions you win appear here.';

  @override
  String get auctions_my_empty_sold => 'Items you sell appear here.';

  @override
  String get auctions_my_empty_selling => 'You are not selling anything yet.';

  @override
  String auctions_my_highestBid(String amount) {
    return 'Your highest bid: $amount';
  }

  @override
  String get auctions_my_outbid => 'Outbid';

  @override
  String get auctions_tx_status_awaiting_fulfillment => 'Waiting for handover';

  @override
  String get auctions_tx_status_completed => 'Completed';

  @override
  String get auctions_tx_status_payment_failed => 'Buyer did not come';

  @override
  String get auctions_tx_status_disputed => 'Problem reported';

  @override
  String get auctions_tx_status_refunded => 'Settled for the buyer';

  @override
  String auctions_tx_payCash(String amount) {
    return 'Pay $amount in cash at handover.';
  }

  @override
  String auctions_tx_receiveCash(String amount) {
    return 'Receive $amount in cash at handover.';
  }

  @override
  String auctions_tx_payBy(String date) {
    return 'Arrange the handover by $date.';
  }

  @override
  String get auctions_tx_buyer => 'Buyer';

  @override
  String get auctions_tx_handedOver => 'I handed it over';

  @override
  String get auctions_tx_handedOverHow => 'How did you hand it over?';

  @override
  String auctions_tx_handedOverOn(String date) {
    return 'Handed over $date';
  }

  @override
  String auctions_tx_completedOn(String date) {
    return 'Completed $date';
  }

  @override
  String auctions_tx_autoComplete(String days) {
    return 'If there is no problem, the sale completes $days days after handover.';
  }

  @override
  String get auctions_tx_confirm => 'I received the item';

  @override
  String get auctions_tx_noShow => 'The buyer did not come';

  @override
  String get auctions_tx_dispute => 'Report a problem';

  @override
  String get auctions_tx_disputeReason => 'What is wrong?';

  @override
  String get auctions_tx_disputeDescription => 'Describe the problem';

  @override
  String get auctions_tx_send => 'Send';

  @override
  String get auctions_tx_keep => 'Back';

  @override
  String get auctions_tx_reason_not_received => 'I did not receive it';

  @override
  String get auctions_tx_reason_not_as_described => 'Not as described';

  @override
  String get auctions_tx_reason_damaged => 'It is damaged';

  @override
  String get auctions_tx_reason_other => 'Something else';

  @override
  String get auctions_tx_disputeOpen =>
      'A TolBazar moderator is looking at your report.';

  @override
  String auctions_tx_resolution(String text) {
    return 'Decision: $text';
  }

  @override
  String auctions_tx_commission(String amount) {
    return 'TolBazar commission: $amount';
  }

  @override
  String get auctions_tx_commissionHint =>
      'Pay the commission at a TolBazar office after the sale completes.';

  @override
  String get auctions_sell_title => 'Sell by auction';

  @override
  String get auctions_sell_cta => 'Sell an item';

  @override
  String get auctions_sell_profileTitle => 'Your seller profile';

  @override
  String get auctions_sell_profileHint =>
      'Buyers see this name. Your phone number is only shared with the winning buyer.';

  @override
  String get auctions_sell_displayName => 'Name shown to buyers';

  @override
  String get auctions_sell_province => 'Province';

  @override
  String get auctions_sell_bio => 'About you (optional)';

  @override
  String get auctions_sell_saveProfile => 'Save profile';

  @override
  String get auctions_sell_newAuction => 'New auction';

  @override
  String get auctions_sell_itemTitle => 'Item title';

  @override
  String get auctions_sell_description => 'Description';

  @override
  String get auctions_sell_condition => 'Condition';

  @override
  String get auctions_sell_category => 'Category';

  @override
  String get auctions_sell_startingPrice => 'Starting price (AFN)';

  @override
  String get auctions_sell_reservePrice => 'Reserve price (AFN, optional)';

  @override
  String get auctions_sell_reserveHint =>
      'The item is only sold if bidding reaches this price. Bidders do not see it.';

  @override
  String get auctions_sell_increment => 'Minimum raise (AFN)';

  @override
  String get auctions_sell_duration => 'Duration';

  @override
  String get auctions_sell_startsAt =>
      'Start time (optional, otherwise right after review)';

  @override
  String get auctions_sell_handover => 'Handover options';

  @override
  String get auctions_sell_saveDraft => 'Save draft';

  @override
  String get auctions_sell_photos => 'Photos';

  @override
  String auctions_sell_photosHint(String max) {
    return 'Add up to $max photos. The first one is shown in lists.';
  }

  @override
  String get auctions_sell_addPhoto => 'Add photo';

  @override
  String get auctions_sell_removePhoto => 'Remove photo';

  @override
  String get auctions_sell_submit => 'Send for review';

  @override
  String get auctions_sell_submitHint =>
      'A TolBazar moderator checks the auction before it goes live.';

  @override
  String get auctions_sell_cancel => 'Cancel auction';

  @override
  String get auctions_sell_draftSaved =>
      'Draft saved. Add photos, then send it for review.';

  @override
  String get auctions_sell_inReview =>
      'Sent for review. We will publish it after a moderator checks it.';

  @override
  String auctions_sell_rejected(String reason) {
    return 'Not approved: $reason';
  }

  @override
  String get auctions_sell_viewPublic => 'View the public page';

  @override
  String get auctions_sell_languageHint =>
      'Write in the language you are using; buyers in other languages see it as written.';

  @override
  String get stars_title => 'TolBazar Stars';

  @override
  String get stars_subtitle =>
      'Earn Stars when your orders are completed and swap them for coupons. Stars are reward points, not product ratings.';

  @override
  String get stars_available => 'Available Stars';

  @override
  String stars_starsCount(String n) {
    return '$n Stars';
  }

  @override
  String stars_pending(String n) {
    return '$n more on the way';
  }

  @override
  String get stars_pendingHint =>
      'Stars from recent orders become usable after a few days.';

  @override
  String stars_expiring(String n, String date) {
    return '$n Stars expire on $date';
  }

  @override
  String get stars_frozen => 'Your Stars are on hold. Please contact support.';

  @override
  String get stars_earned => 'Earned';

  @override
  String get stars_redeemed => 'Used';

  @override
  String get stars_expired => 'Expired';

  @override
  String get stars_rewards => 'Rewards';

  @override
  String get stars_rewardsEmpty => 'No rewards yet. Check back soon.';

  @override
  String stars_worth(String amount) {
    return '$amount off your order';
  }

  @override
  String stars_minOrder(String amount) {
    return 'On orders of $amount or more';
  }

  @override
  String stars_validDays(String n) {
    return 'Valid for $n days after you redeem it';
  }

  @override
  String get stars_redeem => 'Redeem';

  @override
  String get stars_redeeming => 'Redeeming…';

  @override
  String stars_needMore(String n) {
    return '$n more Stars needed';
  }

  @override
  String get stars_outOfStock => 'All gone';

  @override
  String get stars_redeemed_ok =>
      'Done! Your coupon is ready. Choose it at checkout.';

  @override
  String get stars_coupons => 'My coupons';

  @override
  String get stars_couponsEmpty => 'No coupons yet. Redeem Stars for one.';

  @override
  String get stars_couponStatus_issued => 'Ready to use';

  @override
  String get stars_couponStatus_used => 'Used';

  @override
  String get stars_couponStatus_expired => 'Expired';

  @override
  String stars_useBy(String date) {
    return 'Use by $date';
  }

  @override
  String stars_usedOn(String date) {
    return 'Used on $date';
  }

  @override
  String get stars_history => 'History';

  @override
  String get stars_historyEmpty =>
      'No Stars yet. You earn them when an order is completed.';

  @override
  String get stars_more => 'Show more';

  @override
  String get stars_type_earn => 'Earned from an order';

  @override
  String get stars_type_redeem => 'Swapped for a coupon';

  @override
  String get stars_type_expire => 'Expired';

  @override
  String get stars_type_admin_award => 'Added by TolBazar';

  @override
  String get stars_type_admin_deduction => 'Removed by TolBazar';

  @override
  String get stars_type_refund_reversal => 'Order refunded';

  @override
  String get stars_type_promo_bonus => 'Campaign bonus';

  @override
  String stars_usableFrom(String date) {
    return 'Usable from $date';
  }

  @override
  String get stars_cancelled => 'Cancelled';

  @override
  String get stars_code => 'Coupon code';

  @override
  String get ratings_title => 'Your ratings';

  @override
  String get ratings_subtitle =>
      'Tell others how the store and the courier did. Ratings are feedback, not Stars.';

  @override
  String get ratings_toRate => 'Waiting for your rating';

  @override
  String get ratings_toRateEmpty =>
      'Nothing to rate right now. You can rate a store when your order is completed, and the courier once it is delivered.';

  @override
  String get ratings_yours => 'Ratings you gave';

  @override
  String get ratings_yoursEmpty => 'You have not rated anything yet.';

  @override
  String ratings_rateStore(String store) {
    return 'Rate $store';
  }

  @override
  String ratings_rateDriver(String name) {
    return 'Rate your courier $name';
  }

  @override
  String get ratings_rateDriverNoName => 'Rate your courier';

  @override
  String ratings_order(String number) {
    return 'Order $number';
  }

  @override
  String ratings_rateBy(String date) {
    return 'Rate by $date';
  }

  @override
  String get ratings_overall => 'Your rating';

  @override
  String ratings_outOf(String n) {
    return '$n out of 5';
  }

  @override
  String get ratings_choose => 'Choose 1 to 5';

  @override
  String get ratings_details => 'More detail (optional)';

  @override
  String get ratings_topic_quality => 'Quality';

  @override
  String get ratings_topic_communication => 'Communication';

  @override
  String get ratings_topic_packaging => 'Packaging';

  @override
  String get ratings_topic_preparation => 'Preparation time';

  @override
  String get ratings_topic_speed => 'Speed';

  @override
  String get ratings_topic_behavior => 'Behaviour';

  @override
  String get ratings_topic_handling => 'Care of the goods';

  @override
  String get ratings_comment => 'Comment (optional)';

  @override
  String get ratings_commentHint => 'Do not include phone numbers or links.';

  @override
  String get ratings_submit => 'Send rating';

  @override
  String get ratings_saving => 'Sending…';

  @override
  String get ratings_saved => 'Thank you for your rating.';

  @override
  String get ratings_edit => 'Change';

  @override
  String get ratings_save => 'Save changes';

  @override
  String get ratings_cancel => 'Cancel';

  @override
  String ratings_editableUntil(String date) {
    return 'You can change it until $date.';
  }

  @override
  String get ratings_status_published => 'Published';

  @override
  String get ratings_status_pending_moderation => 'Being checked by TolBazar';

  @override
  String get ratings_status_hidden => 'Hidden by TolBazar';

  @override
  String get ratings_status_removed => 'Removed by TolBazar';

  @override
  String get ratings_storeReply => 'Reply from the store';

  @override
  String get ratings_subjectStore => 'Store';

  @override
  String get ratings_subjectDriver => 'Courier';

  @override
  String ratings_summary(String average) {
    return '$average out of 5';
  }

  @override
  String ratings_count(String n) {
    return '$n ratings';
  }

  @override
  String get ratings_none => 'No ratings yet.';

  @override
  String get ratings_section => 'Customer ratings';

  @override
  String get ratings_customer => 'Customer';

  @override
  String get ratings_edited => 'edited';

  @override
  String get ratings_more => 'Show more';

  @override
  String get ratings_report => 'Report';

  @override
  String get ratings_reportTitle => 'Why are you reporting this rating?';

  @override
  String get ratings_reported => 'Thank you. TolBazar will check it.';

  @override
  String get ratings_reason_spam => 'Spam or advertising';

  @override
  String get ratings_reason_abusive => 'Rude or abusive';

  @override
  String get ratings_reason_personal_info => 'Shares personal details';

  @override
  String get ratings_reason_fake => 'Not a real customer';

  @override
  String get ratings_reason_other => 'Something else';

  @override
  String get vertical_title_real_estate => 'Property details';

  @override
  String get vertical_title_vehicles => 'Vehicle details';

  @override
  String get vertical_title_handicrafts => 'Handicraft details';

  @override
  String get vertical_purpose => 'For';

  @override
  String get vertical_purposeValue_sale => 'Sale';

  @override
  String get vertical_purposeValue_rent => 'Rent';

  @override
  String get vertical_propertyType => 'Type';

  @override
  String get vertical_propertyTypeValue_house => 'House';

  @override
  String get vertical_propertyTypeValue_apartment => 'Apartment';

  @override
  String get vertical_propertyTypeValue_land => 'Land';

  @override
  String get vertical_propertyTypeValue_shop => 'Shop';

  @override
  String get vertical_propertyTypeValue_office => 'Office';

  @override
  String get vertical_propertyTypeValue_other => 'Other';

  @override
  String get vertical_area => 'Area';

  @override
  String vertical_areaValue(String area) {
    return '$area m²';
  }

  @override
  String get vertical_rooms => 'Rooms';

  @override
  String get vertical_floor => 'Floor';

  @override
  String get vertical_deed => 'Title deed';

  @override
  String get vertical_deedValue_sharia => 'Sharia deed (qabala)';

  @override
  String get vertical_deedValue_customary => 'Customary deed';

  @override
  String get vertical_deedValue_other => 'Other deed';

  @override
  String get vertical_noDeed => 'No deed';

  @override
  String get vertical_features => 'Features';

  @override
  String get vertical_feature_water => 'Water';

  @override
  String get vertical_feature_electricity => 'Electricity';

  @override
  String get vertical_feature_solar => 'Solar power';

  @override
  String get vertical_feature_generator => 'Generator';

  @override
  String get vertical_feature_well => 'Well';

  @override
  String get vertical_feature_parking => 'Parking';

  @override
  String get vertical_feature_garden => 'Garden';

  @override
  String get vertical_feature_furnished => 'Furnished';

  @override
  String get vertical_feature_heating => 'Heating';

  @override
  String get vertical_feature_basement => 'Basement';

  @override
  String get vertical_feature_balcony => 'Balcony';

  @override
  String get vertical_feature_security => 'Guard / security';

  @override
  String get vertical_make => 'Make';

  @override
  String get vertical_model => 'Model';

  @override
  String get vertical_year => 'Year';

  @override
  String get vertical_mileage => 'Mileage';

  @override
  String vertical_mileageValue(String km) {
    return '$km km';
  }

  @override
  String get vertical_fuel => 'Fuel';

  @override
  String get vertical_fuelValue_petrol => 'Petrol';

  @override
  String get vertical_fuelValue_diesel => 'Diesel';

  @override
  String get vertical_fuelValue_hybrid => 'Hybrid';

  @override
  String get vertical_fuelValue_electric => 'Electric';

  @override
  String get vertical_fuelValue_lpg => 'LPG';

  @override
  String get vertical_fuelValue_cng => 'CNG';

  @override
  String get vertical_transmission => 'Gearbox';

  @override
  String get vertical_transmissionValue_manual => 'Manual';

  @override
  String get vertical_transmissionValue_automatic => 'Automatic';

  @override
  String get vertical_plate => 'Plate province';

  @override
  String get vertical_customs => 'Customs cleared';

  @override
  String get vertical_yes => 'Yes';

  @override
  String get vertical_no => 'No';

  @override
  String get vertical_origin => 'Made in';

  @override
  String get vertical_artisan => 'Artisan';

  @override
  String get vertical_materials => 'Materials';

  @override
  String get vertical_technique => 'Technique';

  @override
  String get vertical_handmade => 'Made by hand';

  @override
  String get vertical_enquiry => 'Sold by enquiry: contact the store to buy.';

  @override
  String get vertical_contact => 'Show the store phone number';

  @override
  String get vertical_contactLoading => 'Loading…';

  @override
  String vertical_call(String store) {
    return 'Call $store';
  }

  @override
  String get vertical_noPhone => 'This store has no phone number listed.';

  @override
  String get vertical_filters => 'Filters';

  @override
  String get vertical_yearMin => 'Year from';

  @override
  String get vertical_yearMax => 'Year to';

  @override
  String get vertical_roomsMin => 'Rooms (at least)';

  @override
  String get vertical_areaMin => 'Area from (m²)';

  @override
  String get vertical_any => 'Any';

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

  @override
  String auctions_bids(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText bids',
      one: '$countText bid',
    );
    return '$_temp0';
  }

  @override
  String auctions_liveCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText live auctions',
      one: '$countText live auction',
    );
    return '$_temp0';
  }

  @override
  String auctions_salesCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText completed sales',
      one: '$countText completed sale',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_hours(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText hours',
      one: '$countText hour',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_days(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText days',
      one: '$countText day',
    );
    return '$_temp0';
  }
}
