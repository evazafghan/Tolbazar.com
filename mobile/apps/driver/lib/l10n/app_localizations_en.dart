// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'Language';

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
  String get driver_appName => 'TolBazar Driver';

  @override
  String get driver_signInIntro =>
      'For TolBazar drivers and store drivers. Sign in with your mobile number.';

  @override
  String get driver_notApproved =>
      'This number is not an approved driver yet. Apply to drive in the TolBazar app, or ask your store to add you.';

  @override
  String get driver_online => 'Online';

  @override
  String get driver_offline => 'Offline';

  @override
  String get driver_onlineHint =>
      'You get delivery offers near you while online.';

  @override
  String get driver_offlineHint => 'Go online to receive delivery offers.';

  @override
  String get driver_locationNeeded =>
      'Allow location access to go online and deliver.';

  @override
  String get driver_suspended =>
      'Your driver account is suspended. Contact TolBazar support.';

  @override
  String driver_storeDriverFor(String store) {
    return 'Driver for $store';
  }

  @override
  String get driver_offersTitle => 'New offers';

  @override
  String get driver_noOffers =>
      'No offers right now. New jobs near you appear here.';

  @override
  String get driver_jobsTitle => 'My deliveries';

  @override
  String get driver_noJobs => 'No active deliveries.';

  @override
  String driver_earn(String amount) {
    return 'You earn $amount';
  }

  @override
  String driver_collect(String amount) {
    return 'Collect $amount in cash';
  }

  @override
  String driver_trip(String km) {
    return 'Trip $km km';
  }

  @override
  String driver_toPickup(String km) {
    return 'Store $km km away';
  }

  @override
  String driver_secondsLeft(String seconds) {
    return '$seconds s left';
  }

  @override
  String get driver_accept => 'Accept';

  @override
  String get driver_decline => 'Decline';

  @override
  String get driver_accepted => 'The delivery is yours.';

  @override
  String get driver_earnings => 'Earnings';

  @override
  String get driver_refresh => 'Refresh';

  @override
  String driver_job_title(String number) {
    return 'Delivery $number';
  }

  @override
  String get driver_job_pickup => 'Pick up at';

  @override
  String get driver_job_dropoff => 'Deliver to';

  @override
  String get driver_job_call => 'Call';

  @override
  String get driver_job_cash => 'Cash to collect';

  @override
  String get driver_job_earning => 'Your earning';

  @override
  String get driver_job_arrivedPickup => 'I\'m at the store';

  @override
  String get driver_job_pickedUp => 'I have the order';

  @override
  String get driver_job_arrivedDropoff => 'I\'m at the customer';

  @override
  String get driver_job_code => 'Customer\'s delivery code';

  @override
  String get driver_job_codeHint =>
      'Ask the customer for the 6-digit code when you hand over the order.';

  @override
  String get driver_job_deliver => 'Confirm delivery';

  @override
  String get driver_job_delivered => 'Delivered. Thank you!';

  @override
  String driver_job_wrongCode(String attempts) {
    return 'Wrong code. Tries left: $attempts';
  }

  @override
  String get driver_job_fail => 'Can\'t deliver';

  @override
  String get driver_job_failTitle => 'Why could the order not be delivered?';

  @override
  String get driver_job_failNote => 'Details';

  @override
  String get driver_job_failConfirm => 'Return the order to the store';

  @override
  String get driver_job_failed => 'Take the order back to the store.';

  @override
  String get driver_job_release => 'Hand back this delivery';

  @override
  String get driver_job_released => 'The delivery was handed back.';

  @override
  String get driver_job_map => 'Map of the pickup and drop-off';

  @override
  String get driver_status_pending => 'Waiting for the store';

  @override
  String get driver_status_offering => 'Looking for a driver';

  @override
  String get driver_status_assigned => 'Go to the store';

  @override
  String get driver_status_picked_up => 'On the way to the customer';

  @override
  String get driver_status_delivered => 'Delivered';

  @override
  String get driver_status_failed => 'Not delivered';

  @override
  String get driver_status_cancelled => 'Cancelled';

  @override
  String get driver_failReason_customer_unreachable => 'Customer not reachable';

  @override
  String get driver_failReason_customer_refused => 'Customer refused the order';

  @override
  String get driver_failReason_address_not_found => 'Address not found';

  @override
  String get driver_failReason_vehicle_problem => 'Vehicle problem';

  @override
  String get driver_failReason_other => 'Other reason';

  @override
  String get driver_earningsPending => 'Waiting for payout';

  @override
  String get driver_earningsHint =>
      'Earnings are paid out by TolBazar. Cash you collect is handed over to TolBazar.';

  @override
  String get driver_earningsNone => 'No earnings yet.';

  @override
  String driver_deliveries(String count) {
    return 'Deliveries: $count';
  }

  @override
  String get driver_cashCollected => 'Cash collected';
}
