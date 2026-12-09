// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Pushto Pashto (`ps`).
class AppLocalizationsPs extends AppLocalizations {
  AppLocalizationsPs([String locale = 'ps']) : super(locale);

  @override
  String get app_name => 'ټول بازار';

  @override
  String get app_tagline => 'د افغانستان ټول بازار، په یوه ځای کې';

  @override
  String get app_skipToContent => 'منځپانګې ته لاړ شئ';

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'ژبه';

  @override
  String get nav_home => 'کور';

  @override
  String get nav_categories => 'کټګورۍ';

  @override
  String get nav_cart => 'کراچۍ';

  @override
  String get nav_wishlist => 'خوښې';

  @override
  String get nav_account => 'حساب';

  @override
  String get nav_search => 'لټون';

  @override
  String get nav_orders => 'فرمایشونه';

  @override
  String get nav_auctions => 'لیلامونه';

  @override
  String get nav_stars => 'ستوري';

  @override
  String get nav_ratings => 'درجه بندۍ';

  @override
  String get common_seeAll => 'ټول وګورئ';

  @override
  String get common_retry => 'بیا هڅه وکړئ';

  @override
  String get common_loading => 'پورته کېږي…';

  @override
  String get common_back => 'شاته';

  @override
  String get common_close => 'بندول';

  @override
  String get common_previous => 'مخکنی';

  @override
  String get common_next => 'بل';

  @override
  String common_pageOf(String page, String pages) {
    return '$page پاڼه له $pages څخه';
  }

  @override
  String get common_demoImage => 'د بېلګې انځور';

  @override
  String get home_heroTitle => 'د افغانستان له ټولو هټیو څخه پېرود وکړئ';

  @override
  String get home_heroSubtitle =>
      'بیې پرتله کړئ، له نږدې هټۍ یې واخلئ یا یې کور ته راوغواړئ.';

  @override
  String get home_categories => 'د کټګورۍ له مخې پېرود';

  @override
  String get home_latest => 'نوي توکي';

  @override
  String get home_deals => 'تخفیفونه';

  @override
  String get search_placeholder => 'توکي او هټۍ ولټوئ';

  @override
  String get search_title => 'لټون';

  @override
  String search_resultsFor(String query) {
    return 'د «$query» پایلې';
  }

  @override
  String get search_noResults => 'ستاسو له لټون سره هېڅ توکی سمون نه خوري.';

  @override
  String get search_noResultsHint => 'املا وګورئ یا عمومي کلمه وکاروئ.';

  @override
  String get search_sort => 'ترتیب';

  @override
  String get search_sortRelevance => 'تر ټولو سم';

  @override
  String get search_sortPriceAsc => 'بیه: له ټیټې تر لوړې';

  @override
  String get search_sortPriceDesc => 'بیه: له لوړې تر ټیټې';

  @override
  String get search_sortNewest => 'تر ټولو نوي';

  @override
  String get search_inStockOnly => 'یوازې موجود توکي';

  @override
  String get search_allCategories => 'ټولې کټګورۍ';

  @override
  String get search_apply => 'پلي کړئ';

  @override
  String get product_addToCart => 'کراچۍ ته یې ور اچوئ';

  @override
  String get product_added => 'کراچۍ ته ورګډ شو';

  @override
  String get product_inStock => 'موجود دی';

  @override
  String get product_outOfStock => 'نشته';

  @override
  String get product_lowStock => 'یوازې څو دانې پاتې دي';

  @override
  String product_soldBy(String store) {
    return 'پلورونکی: $store';
  }

  @override
  String get product_condition_new => 'نوی';

  @override
  String get product_condition_used => 'کارول شوی';

  @override
  String get product_condition_refurbished => 'بیا جوړ شوی';

  @override
  String product_maxPerOrder(String max) {
    return 'په هر فرمایش کې تر $max پورې';
  }

  @override
  String product_saleEnds(String date) {
    return 'تخفیف په $date پای ته رسېږي';
  }

  @override
  String get product_description => 'تشریح';

  @override
  String get product_quantity => 'شمېر';

  @override
  String get product_save => 'خوښو ته یې زیات کړئ';

  @override
  String get product_saved => 'خوندي شو';

  @override
  String product_discount(String percent) {
    return '-$percent٪';
  }

  @override
  String get store_products => 'توکي';

  @override
  String store_minOrder(String amount) {
    return 'لږ تر لږه فرمایش $amount';
  }

  @override
  String get store_pickup => 'له هټۍ اخیستل';

  @override
  String get store_platformDelivery => 'د ټول بازار رسونه';

  @override
  String get store_vendorDelivery => 'د هټۍ رسونه';

  @override
  String store_prepTime(String minutes) {
    return 'شاوخوا په $minutes دقیقو کې چمتو کېږي';
  }

  @override
  String get store_noProducts => 'دا هټۍ لا توکي نه لري.';

  @override
  String get cart_title => 'کراچۍ';

  @override
  String get cart_empty => 'ستاسو کراچۍ تشه ده.';

  @override
  String get cart_emptyHint => 'بازار وګورئ او خوښ توکي ور زیات کړئ.';

  @override
  String get cart_startShopping => 'پېرود پیل کړئ';

  @override
  String get cart_subtotal => 'فرعي ټولګه';

  @override
  String get cart_total => 'ټولټال';

  @override
  String get cart_remove => 'لرې کول';

  @override
  String get cart_increase => 'شمېر زیات کړئ';

  @override
  String get cart_decrease => 'شمېر کم کړئ';

  @override
  String get cart_clear => 'کراچۍ تشه کړئ';

  @override
  String get cart_checkout => 'حساب ورکول';

  @override
  String cart_minOrderNotMet(String amount) {
    return 'د دې هټۍ لږ تر لږه فرمایش ته د رسېدو لپاره $amount نور زیات کړئ.';
  }

  @override
  String get cart_fixIssues =>
      'د حساب ورکولو مخکې ځینې توکي ستاسو پاملرنې ته اړتیا لري.';

  @override
  String get cart_issue_UNAVAILABLE => 'نور شتون نه لري';

  @override
  String cart_issue_INSUFFICIENT_STOCK(String available) {
    return 'یوازې $available پاتې دي';
  }

  @override
  String cart_issue_QUANTITY_LIMIT(String max) {
    return 'په هر فرمایش کې تر $max پورې';
  }

  @override
  String get wishlist_title => 'خوښې';

  @override
  String get wishlist_empty => 'تاسو لا څه نه دي خوندي کړي.';

  @override
  String get wishlist_unavailable => 'اوس شتون نه لري';

  @override
  String get wishlist_remove => 'له خوښو یې لرې کړئ';

  @override
  String get wishlist_signInPrompt =>
      'ننوځئ څو توکي خوندي کړئ او په ټولو وسیلو کې یې ووینئ.';

  @override
  String get auth_signIn => 'ننوتل';

  @override
  String get auth_signOut => 'وتل';

  @override
  String get auth_phone => 'د ګرځنده تلیفون شمېره';

  @override
  String get auth_phoneHint => 'افغان ګرځنده شمېره، لکه ۰۷۹۰ ۱۲۳ ۴۵۶';

  @override
  String get auth_sendCode => 'کوډ ولېږئ';

  @override
  String get auth_code => 'د تایید کوډ';

  @override
  String auth_codeSent(String phone) {
    return 'موږ $phone ته د SMS له لارې کوډ ولېږه.';
  }

  @override
  String get auth_verify => 'تایید او ننوتل';

  @override
  String get auth_changePhone => 'شمېره بدله کړئ';

  @override
  String auth_resendIn(String seconds) {
    return 'په $seconds ثانیو کې بیا کوډ ولېږئ';
  }

  @override
  String get auth_resend => 'کوډ بیا ولېږئ';

  @override
  String auth_signedInAs(String phone) {
    return 'د $phone په توګه ننوتلي یاست';
  }

  @override
  String get error_title => 'یوه ستونزه رامنځته شوه';

  @override
  String get error_generic => 'مهرباني وکړئ لږ وروسته بیا هڅه وکړئ.';

  @override
  String get error_notFound => 'دا پاڼه ونه موندل شوه.';

  @override
  String get error_offline => 'تاسو آفلاین یاست. هغه څه ښیو چې لرو یې.';

  @override
  String get error_OFFER_UNAVAILABLE => 'دا توکی نور شتون نه لري.';

  @override
  String get error_INSUFFICIENT_STOCK => 'د دې شمېر لپاره کافي موجودي نشته.';

  @override
  String get error_QUANTITY_LIMIT =>
      'دا شمېر په هر فرمایش کې له حد څخه زیات دی.';

  @override
  String get error_CART_FULL => 'ستاسو کراچۍ ډکه ده.';

  @override
  String get error_WISHLIST_FULL => 'ستاسو د خوښو لېست ډک دی.';

  @override
  String get error_OTP_INVALID => 'دا کوډ سم نه دی.';

  @override
  String get error_OTP_EXPIRED => 'د دې کوډ وخت پای ته رسېدلی. نوی کوډ وغواړئ.';

  @override
  String get error_VALIDATION_FAILED => 'مهرباني وکړئ داخل شوي معلومات وګورئ.';

  @override
  String get error_OTP_ATTEMPTS_EXCEEDED => 'ډېر ناسم کوډونه. نوی کوډ وغواړئ.';

  @override
  String get error_OTP_LIMIT_REACHED =>
      'ډېر کوډونه غوښتل شوي. وروسته بیا هڅه وکړئ.';

  @override
  String get error_OTP_RESEND_TOO_SOON =>
      'مهرباني وکړئ د بل کوډ غوښتلو مخکې لږ انتظار وکړئ.';

  @override
  String get error_RATE_LIMITED => 'ډېرې هڅې. لږ انتظار وکړئ او بیا هڅه وکړئ.';

  @override
  String get error_QUOTE_EXPIRED =>
      'ستاسو د پیرود وخت پای ته ورسېد. مهرباني وکړئ بیا یې وګورئ.';

  @override
  String get error_PRICE_CHANGED =>
      'یوه بیه بدله شوې. مهرباني وکړئ خپل فرمایش بیا وګورئ.';

  @override
  String get error_STOCK_CHANGED =>
      'موجودي بدله شوې. مهرباني وکړئ خپل فرمایش بیا وګورئ.';

  @override
  String get error_QUOTE_NOT_PLACEABLE =>
      'مهرباني وکړئ د فرمایش تر ورکولو مخکې ښودل شوې ستونزې حل کړئ.';

  @override
  String get error_QUOTE_ALREADY_PLACED => 'دا فرمایش مخکې ثبت شوی.';

  @override
  String get error_QUOTE_NOT_FOUND =>
      'ستاسو پیرود ونه موندل شو. مهرباني وکړئ بیا پیل کړئ.';

  @override
  String get error_ADDRESS_NOT_FOUND => 'دا پته ونه موندل شوه.';

  @override
  String get error_CART_EMPTY => 'ستاسو ټوکرۍ تشه ده.';

  @override
  String get error_PAYMENT_METHOD_UNAVAILABLE => 'د تادیې دا لاره شتون نه لري.';

  @override
  String get error_CANCEL_NOT_ALLOWED => 'دا فرمایش نور نشي لغوه کېدای.';

  @override
  String get error_RETURN_NOT_ALLOWED => 'دا فرمایش بېرته نشي ورکول کېدای.';

  @override
  String get error_RETURN_WINDOW_CLOSED => 'د بېرته ورکولو موده پای ته رسېدلې.';

  @override
  String get error_TRANSITION_NOT_ALLOWED =>
      'دا فرمایش مخکې بدل شوی. مهرباني وکړئ پاڼه تازه کړئ.';

  @override
  String get error_IDEMPOTENCY_IN_PROGRESS =>
      'ستاسو فرمایش لا ثبتېږي. مهرباني وکړئ انتظار وکړئ.';

  @override
  String get error_OFFER_TAKEN => 'دا سپارنه بل چلوونکي واخیسته.';

  @override
  String get error_OFFER_EXPIRED => 'د دې وړاندیز وخت تېر شو.';

  @override
  String get error_DRIVER_AT_CAPACITY =>
      'بله سپارنه اخیستو مخکې روانه سپارنه بشپړه کړئ.';

  @override
  String get error_DELIVERY_CODE_INVALID => 'د سپارنې کوډ سم نه دی.';

  @override
  String get error_DELIVERY_CODE_LOCKED =>
      'ډېر ناسم کوډونه. د ټول بازار ملاتړ ته زنګ ووهئ.';

  @override
  String get error_LOCATION_REQUIRED => 'آنلاین کېدو مخکې خپل ځای شریک کړئ.';

  @override
  String get error_DRIVER_NOT_APPROVED => 'ستاسو د چلوونکي حساب فعال نه دی.';

  @override
  String get error_PLATFORM_DRIVER_ONLY =>
      'دا یوازې د ټول بازار چلوونکو لپاره دی.';

  @override
  String get error_SELLER_PROFILE_REQUIRED =>
      'لومړی د پلورونکي پروفایل جوړ کړئ.';

  @override
  String get error_SELLER_SUSPENDED => 'ستاسو د پلورونکي حساب ځنډول شوی دی.';

  @override
  String get error_SELLER_COMMISSION_OWED =>
      'د نوي لیلام له اچولو مخکې پاتې کمیشن د ټول بازار په دفتر کې ورکړئ.';

  @override
  String get error_AUCTION_IMAGE_REQUIRED => 'لږ تر لږه یو انځور ورزیات کړئ.';

  @override
  String get error_AUCTION_DURATION_INVALID =>
      'د پیل دا وخت یا موده نه منل کېږي.';

  @override
  String get error_SELLER_AUCTION_LIMIT => 'ستاسو ډېر خلاص لیلامونه دي.';

  @override
  String get error_AUCTION_STATUS_CONFLICT => 'دا لیلام نور نه شي بدلېدای.';

  @override
  String get error_AUCTION_HAS_BIDS =>
      'هغه لیلام چې داو پرې شوی وي نه لغوه کېږي.';

  @override
  String get error_AUCTION_CLOSED => 'دا لیلام داو نه مني.';

  @override
  String get error_SELF_BID => 'په خپل لیلام داو نه شئ وهلای.';

  @override
  String get error_BID_BELOW_MINIMUM =>
      'بل چا مخکې داو ووهه. لږ تر لږه نوی حد داو ووهئ.';

  @override
  String get error_BID_TOO_HIGH =>
      'دا داو ډېر لوړ ښکاري. مهرباني وکړئ اندازه یې وګورئ.';

  @override
  String get error_ALREADY_HIGHEST_BIDDER => 'تاسو دمخه تر ټولو لوړ داو لرئ.';

  @override
  String get error_PHONE_NOT_VERIFIED => 'لومړی خپل د تلیفون شمېره تایید کړئ.';

  @override
  String get error_ACCOUNT_NOT_ACTIVE => 'ستاسو حساب فعال نه دی.';

  @override
  String get error_AUCTION_PARTY_ONLY =>
      'دا کار یوازې پېرودونکی یا پلورونکی کولای شي.';

  @override
  String get error_TRANSACTION_STATUS_CONFLICT => 'دا پلور دمخه پرمخ تللی.';

  @override
  String get error_ALREADY_HANDED_OVER => 'توکی دمخه سپارل شوی.';

  @override
  String get error_FULFILLMENT_NOT_OFFERED =>
      'دا لیلام د سپارلو دا لاره نه لري.';

  @override
  String get error_PAYMENT_NOT_YET_DUE =>
      'پېرودونکی لا هم د ترلاسه کولو وخت لري.';

  @override
  String get error_IMAGE_LIMIT_REACHED =>
      'تاسو د اجازې تر حده انځورونه ورزیات کړي.';

  @override
  String get error_IMAGE_TYPE_NOT_ALLOWED => 'JPEG، PNG یا WebP انځور وکاروئ.';

  @override
  String get error_IMAGE_UNREADABLE => 'دا انځور ونه لوستل شو. بل یو هڅه وکړئ.';

  @override
  String get error_IMAGE_DIMENSIONS_INVALID =>
      'دا انځور ډېر کوچنی یا ډېر لوی دی.';

  @override
  String get error_STARS_INSUFFICIENT => 'تاسو د دې لپاره کافي ستوري نه لرئ.';

  @override
  String get error_STARS_WALLET_FROZEN =>
      'ستاسو ستوري درول شوي دي. مهرباني وکړئ له ملاتړ سره اړیکه ونیسئ.';

  @override
  String get error_REWARD_NOT_FOUND => 'دا انعام نور شتون نه لري.';

  @override
  String get error_REWARD_OUT_OF_STOCK => 'دا انعام خلاص شوی دی.';

  @override
  String get error_COUPON_NOT_FOUND => 'دا کوپون ونه موندل شو.';

  @override
  String get error_COUPON_USED => 'دا کوپون مخکې کارول شوی دی.';

  @override
  String get error_COUPON_EXPIRED => 'د دې کوپون موده تېره شوې ده.';

  @override
  String get error_COUPON_MIN_ORDER =>
      'ستاسو فرمایش د دې کوپون له لږترلږه اندازې کم دی.';

  @override
  String get error_RATING_NOT_ELIGIBLE =>
      'تاسو دا یوازې د فرمایش له بشپړېدو وروسته (یا د رسوونکي لپاره د سپارلو وروسته) درجه بندي کولی شئ.';

  @override
  String get error_RATING_WINDOW_CLOSED =>
      'د دې فرمایش د درجه بندۍ وخت تېر شوی.';

  @override
  String get error_RATING_EXISTS =>
      'تاسو دا مخکې درجه بندي کړی. کولی شئ خپله درجه بندي بدله کړئ.';

  @override
  String get error_RATING_NOT_EDITABLE => 'دا درجه بندي نور نه بدلېږي.';

  @override
  String get error_RATING_OWN_STORE =>
      'تاسو هغه پلورنځی نشئ درجه بندي کولی چې پکې کار کوئ.';

  @override
  String get error_RATING_COMMENT_CONTACT =>
      'مهرباني وکړئ د تلیفون شمېرې، لینکونه او برېښنالیکونه لرې کړئ.';

  @override
  String get error_RATING_CATEGORY_UNKNOWN =>
      'د درجه بندۍ یوه موضوع سمه نه ده.';

  @override
  String get error_RATING_REPORTED => 'تاسو دا درجه بندي مخکې راپور کړې.';

  @override
  String get error_OFFER_ENQUIRY_ONLY =>
      'دا توکی د اړیکې له لارې پلورل کېږي: له پلورنځي سره اړیکه ونیسئ.';

  @override
  String get error_AUCTION_DETAILS_REQUIRED =>
      'هغه جزئیات ورزیات کړئ چې دا کټګوري یې غواړي (لکه د موټر د جوړېدو کال یا د ملکیت مساحت).';

  @override
  String get checkout_title => 'د پیرود بشپړول';

  @override
  String get checkout_deliverTo => 'د رسولو پته';

  @override
  String get checkout_noAddress => 'پته نشته: زه به یې پخپله راوړم';

  @override
  String get checkout_addAddress => 'نوې پته ورزیاته کړئ';

  @override
  String get checkout_howToReceive => 'څنګه یې ترلاسه کول غواړئ؟';

  @override
  String get checkout_free => 'وړیا';

  @override
  String checkout_eta(String min, String max) {
    return '$min–$max دقیقې';
  }

  @override
  String checkout_etaHours(String min, String max) {
    return '$min–$max ساعته';
  }

  @override
  String checkout_etaExact(String min) {
    return '$min دقیقې';
  }

  @override
  String checkout_etaHoursExact(String min) {
    return '$min ساعته';
  }

  @override
  String checkout_distance(String km) {
    return '$km کیلومتره لرې';
  }

  @override
  String get checkout_method_vendor_delivery => 'د هټۍ له خوا رسول';

  @override
  String get checkout_method_platform_delivery => 'د ټول بازار رسول';

  @override
  String get checkout_method_pickup => 'له هټۍ څخه یې پخپله راوړل';

  @override
  String get checkout_reason_NOT_OFFERED => 'دا هټۍ دا خدمت نه ورکوي';

  @override
  String get checkout_reason_NOT_YET_AVAILABLE => 'ډېر ژر';

  @override
  String get checkout_reason_ADDRESS_REQUIRED => 'لومړی د رسولو پته وټاکئ';

  @override
  String get checkout_reason_OUT_OF_RANGE =>
      'ستاسو پته د دې هټۍ د رسولو له سیمې بهر ده';

  @override
  String get checkout_reason_OUT_OF_AREA =>
      'ټول بازار لا تر اوسه دې سیمې ته نه رسوي';

  @override
  String checkout_pickupAt(String address) {
    return 'له دې ځایه یې واخلئ: $address';
  }

  @override
  String get checkout_issue_ITEM_UNAVAILABLE => 'یو توکی نور شتون نه لري.';

  @override
  String get checkout_issue_ITEM_QUANTITY_LIMIT =>
      'د یو توکي شمېر له حد څخه ډېر دی.';

  @override
  String get checkout_issue_ITEM_INSUFFICIENT_STOCK =>
      'د یو توکي کافي موجودي نشته.';

  @override
  String get checkout_issue_STORE_UNAVAILABLE => 'دا هټۍ اوس فرمایش نه مني.';

  @override
  String get checkout_issue_NO_FULFILLMENT_METHOD =>
      'دا هټۍ لا تر اوسه فرمایش تاسو ته نشي رسولی.';

  @override
  String get checkout_issue_METHOD_UNAVAILABLE =>
      'د ترلاسه کولو بله لاره وټاکئ.';

  @override
  String checkout_issue_BELOW_MIN_ORDER(String amount) {
    return 'د دې هټۍ له لږ تر لږه فرمایش ($amount) څخه کم دی.';
  }

  @override
  String get checkout_issue_CURRENCY_MISMATCH =>
      'د دې فرمایش بیه اوس نشي ټاکل کېدای.';

  @override
  String get checkout_issue_CART_EMPTY => 'ستاسو ټوکرۍ تشه ده.';

  @override
  String get checkout_issue_COUPON_NOT_FOUND => 'دا کوپون ونه موندل شو.';

  @override
  String get checkout_issue_COUPON_USED => 'دا کوپون مخکې کارول شوی دی.';

  @override
  String get checkout_issue_COUPON_EXPIRED => 'د دې کوپون موده تېره شوې ده.';

  @override
  String get checkout_issue_COUPON_CURRENCY =>
      'دا کوپون په دې فرمایش کې نه کارول کېږي.';

  @override
  String checkout_issue_COUPON_MIN_ORDER(String amount) {
    return 'د دې کوپون د کارولو لپاره نور توکي ورزیات کړئ (لږترلږه $amount).';
  }

  @override
  String get checkout_fixInCart => 'ټوکرۍ بدله کړئ';

  @override
  String get checkout_subtotal => 'توکي';

  @override
  String get checkout_deliveryFee => 'رسول';

  @override
  String get checkout_total => 'ټولټال';

  @override
  String checkout_savings(String amount) {
    return 'تاسو $amount سپموئ';
  }

  @override
  String get checkout_payment => 'تادیه';

  @override
  String get checkout_cod => 'د ترلاسه کولو پر وخت نغدې پیسې';

  @override
  String get checkout_codHint =>
      'کله چې فرمایش ترلاسه کړئ، هټۍ یا رسوونکي ته نغدې پیسې ورکړئ. آنلاین تادیه وروسته راځي.';

  @override
  String get checkout_note => 'هټیو ته یادښت (اختیاري)';

  @override
  String get checkout_place => 'فرمایش ورکړئ';

  @override
  String get checkout_placing => 'ستاسو فرمایش ثبتېږي…';

  @override
  String get checkout_changed =>
      'بیې یا موجودي بدله شوې. مهرباني وکړئ خپل فرمایش بیا وګورئ.';

  @override
  String get checkout_expired =>
      'ستاسو د پیرود وخت پای ته ورسېد، نو موږ یې تازه کړ.';

  @override
  String get checkout_coupon => 'د ستورو کوپون';

  @override
  String get checkout_noCoupon => 'بې کوپونه';

  @override
  String checkout_couponOption(String name, String amount) {
    return '$name · $amount کمښت';
  }

  @override
  String get checkout_starsDiscount => 'د ستورو کوپون';

  @override
  String get address_label => 'نوم (لکه کور)';

  @override
  String get address_recipientName => 'د ترلاسه کوونکي نوم';

  @override
  String get address_recipientPhone => 'د ترلاسه کوونکي ګرځنده شمېره';

  @override
  String get address_province => 'ولایت';

  @override
  String get address_chooseProvince => 'ولایت وټاکئ';

  @override
  String get address_landmark => 'نښه او لارښوونه';

  @override
  String get address_landmarkHint => 'لکه د شین جومات شاته، دویمه دروازه';

  @override
  String get address_addressLine => 'کوڅه او کور (اختیاري)';

  @override
  String get address_location => 'موقعیت';

  @override
  String get address_useLocation => 'زما اوسنی موقعیت وکاروئ';

  @override
  String get address_locating => 'ستاسو موقعیت لټول کېږي…';

  @override
  String get address_locationSet => 'موقعیت وټاکل شو';

  @override
  String get address_locationDenied =>
      'ستاسو موقعیت مو ونه موند. د موقعیت اجازه ورکړئ او بیا هڅه وکړئ.';

  @override
  String get address_locationRequired =>
      'ستاسو موقعیت ته اړتیا ده څو هټۍ تاسو ته توکي ورسوي.';

  @override
  String get address_save => 'پته خوندي کړئ';

  @override
  String get address_cancel => 'لغوه';

  @override
  String get orders_title => 'زما فرمایشونه';

  @override
  String get orders_empty => 'تاسو لا تر اوسه فرمایش نه دی ورکړی.';

  @override
  String orders_number(String number) {
    return 'فرمایش $number';
  }

  @override
  String orders_placedOn(String date) {
    return 'ورکړل شوی: $date';
  }

  @override
  String get orders_placedBanner => 'مننه! ستاسو فرمایش ثبت شو.';

  @override
  String get orders_placedHint =>
      'هره هټۍ د فرمایش خپله برخه تاییدوي. د ترلاسه کولو پر وخت نغدې پیسې ورکړئ.';

  @override
  String get orders_status_pending_payment => 'د تادیې په تمه';

  @override
  String get orders_status_in_progress => 'روان دی';

  @override
  String get orders_status_partially_completed => 'یوه برخه بشپړه شوې';

  @override
  String get orders_status_completed => 'بشپړ شو';

  @override
  String get orders_status_cancelled => 'لغوه شو';

  @override
  String get orders_voStatus_pending_payment => 'د تادیې په تمه';

  @override
  String get orders_voStatus_placed => 'د هټۍ په تمه';

  @override
  String get orders_voStatus_accepted => 'ومنل شو';

  @override
  String get orders_voStatus_rejected => 'هټۍ رد کړ';

  @override
  String get orders_voStatus_preparing => 'چمتو کېږي';

  @override
  String get orders_voStatus_ready => 'د رسولو لپاره چمتو';

  @override
  String get orders_voStatus_ready_for_pickup => 'د راوړلو لپاره چمتو';

  @override
  String get orders_voStatus_out_for_delivery => 'په لاره کې';

  @override
  String get orders_voStatus_delivered => 'ورسېد';

  @override
  String get orders_voStatus_picked_up => 'راوړل شو';

  @override
  String get orders_voStatus_completed => 'بشپړ شو';

  @override
  String get orders_voStatus_cancelled => 'لغوه شو';

  @override
  String get orders_voStatus_return_requested => 'د بېرته ورکولو غوښتنه';

  @override
  String get orders_voStatus_returned => 'بېرته ورکړل شو';

  @override
  String get orders_voStatus_refunded => 'پیسې بېرته ورکړل شوې';

  @override
  String get orders_pickupCode => 'د راوړلو کوډ';

  @override
  String get orders_pickupCodeHint => 'دا کوډ هټۍ ته وښایئ.';

  @override
  String get orders_storePhone => 'د هټۍ تلیفون';

  @override
  String get orders_note => 'ستاسو یادښت';

  @override
  String get orders_cancel => 'دا برخه لغوه کړئ';

  @override
  String get orders_cancelReason => 'ولې یې لغوه کوئ؟';

  @override
  String get orders_confirmCancel => 'فرمایش لغوه کړئ';

  @override
  String get orders_keep => 'پرېږدئ یې';

  @override
  String get orders_reason_changed_mind => 'نظر مې بدل شو';

  @override
  String get orders_reason_ordered_by_mistake => 'په تېروتنه مې فرمایش ورکړ';

  @override
  String get orders_reason_found_cheaper => 'ارزانه مې پیدا کړ';

  @override
  String get orders_reason_delivery_too_slow => 'رسول ډېر ورو دي';

  @override
  String get orders_reason_other => 'بل لامل';

  @override
  String get orders_requestReturn => 'د بېرته ورکولو غوښتنه';

  @override
  String get orders_returnReason => 'په فرمایش کې څه ستونزه ده؟';

  @override
  String orders_returnBy(String date) {
    return 'تر $date پورې د بېرته ورکولو غوښتنه کولی شئ';
  }

  @override
  String get orders_sendReturn => 'غوښتنه ولېږئ';

  @override
  String orders_refund(String amount) {
    return 'د $amount بېرته ورکول';
  }

  @override
  String get orders_refundStatus_requested => 'غوښتل شوی';

  @override
  String get orders_refundStatus_approved => 'منل شوی';

  @override
  String get orders_refundStatus_processing => 'روان دی';

  @override
  String get orders_refundStatus_completed => 'ورکړل شو';

  @override
  String get orders_refundStatus_rejected => 'رد شو';

  @override
  String get orders_history => 'پرمختګ';

  @override
  String get orders_more => 'نور فرمایشونه';

  @override
  String get orders_view => 'فرمایش وګورئ';

  @override
  String get tracking_title => 'سپارنه';

  @override
  String get tracking_code => 'د سپارنې کوډ';

  @override
  String get tracking_codeHint =>
      'دا کوډ یوازې هغه وخت چلوونکي ته ورکړئ چې فرمایش مو ترلاسه کړ.';

  @override
  String tracking_courier(String name) {
    return '$name ستاسو فرمایش راوړي';
  }

  @override
  String get tracking_waiting => 'د چلوونکي په لټه کې';

  @override
  String get tracking_assigned => 'چلوونکی پلورنځي ته روان دی';

  @override
  String get tracking_onTheWay => 'ستاسو فرمایش په لاره دی';

  @override
  String get tracking_delivered => 'وسپارل شو';

  @override
  String get tracking_failed =>
      'چلوونکی ونه توانېد چې وسپاري. پلورنځی به درسره اړیکه ونیسي.';

  @override
  String get tracking_cancelled => 'سپارنه لغوه شوه';

  @override
  String tracking_position(String time) {
    return 'د چلوونکي ځای (تازه $time)';
  }

  @override
  String get tracking_vehicle_bicycle => 'بایسکل';

  @override
  String get tracking_vehicle_motorcycle => 'موټرسایکل';

  @override
  String get tracking_vehicle_car => 'موټر';

  @override
  String get tracking_vehicle_van => 'وین';

  @override
  String get tracking_vehicle_rickshaw => 'رکشا';

  @override
  String get tracking_track => 'سپارنه وڅارئ';

  @override
  String get auctions_title => 'لیلامونه';

  @override
  String get auctions_subtitle =>
      'د افغانستان د خلکو په پلورل شویو توکو داو ووهئ';

  @override
  String get auctions_tabs_live => 'روان';

  @override
  String get auctions_tabs_scheduled => 'ژر پیلېږي';

  @override
  String get auctions_tabs_ended => 'پای ته رسېدلي';

  @override
  String get auctions_sort_label => 'ترتیب';

  @override
  String get auctions_sort_ending_soon => 'ژر پای ته رسېږي';

  @override
  String get auctions_sort_newest => 'تر ټولو نوي';

  @override
  String get auctions_sort_price_asc => 'بیه: له ټیټې تر لوړې';

  @override
  String get auctions_sort_price_desc => 'بیه: له لوړې تر ټیټې';

  @override
  String get auctions_sort_most_bids => 'ډېر داوونه';

  @override
  String get auctions_empty => 'دلته لا کوم لیلام نشته.';

  @override
  String get auctions_status_draft => 'مسوده';

  @override
  String get auctions_status_pending_review => 'د کتنې په حال کې';

  @override
  String get auctions_status_scheduled => 'ژر پیلېږي';

  @override
  String get auctions_status_live => 'روان';

  @override
  String get auctions_status_won => 'پلورل شوی';

  @override
  String get auctions_status_unsold => 'نه دی پلورل شوی';

  @override
  String get auctions_status_cancelled => 'لغوه شوی';

  @override
  String get auctions_status_rejected => 'رد شوی';

  @override
  String get auctions_currentBid => 'اوسنی داو';

  @override
  String get auctions_startingPrice => 'پیل بیه';

  @override
  String auctions_endsIn(String time) {
    return 'په $time کې پای ته رسېږي';
  }

  @override
  String auctions_startsIn(String time) {
    return 'په $time کې پیلېږي';
  }

  @override
  String auctions_endedOn(String date) {
    return 'پای: $date';
  }

  @override
  String auctions_endsAt(String date) {
    return 'پای: $date';
  }

  @override
  String auctions_time_days(String days, String hours) {
    return '$days ورځې $hours ساعته';
  }

  @override
  String auctions_time_hours(String hours, String minutes) {
    return '$hours ساعته $minutes دقیقې';
  }

  @override
  String auctions_time_minutes(String minutes, String seconds) {
    return '$minutes دقیقې $seconds ثانیې';
  }

  @override
  String get auctions_endingNow => 'همدا اوس پای ته رسېږي';

  @override
  String get auctions_reserveNotMet => 'لږ تر لږه بیه لا نه ده پوره شوې';

  @override
  String get auctions_reserveMet => 'لږ تر لږه بیه پوره شوه';

  @override
  String get auctions_seller => 'پلورونکی';

  @override
  String auctions_memberSince(String date) {
    return 'له $date راهیسې غړی';
  }

  @override
  String get auctions_location => 'ځای';

  @override
  String get auctions_handover => 'سپارل';

  @override
  String get auctions_pickup => 'له پلورونکي څخه اخیستل';

  @override
  String get auctions_sellerDelivery => 'پلورونکی یې رسوي';

  @override
  String get auctions_cashOnly =>
      'کله چې توکی ترلاسه کړئ، پلورونکي ته نغدې پیسې ورکړئ.';

  @override
  String auctions_antiSnipe(String minutes, String extension) {
    return 'په وروستیو $minutes دقیقو کې داو لیلام $extension دقیقې اوږدوي.';
  }

  @override
  String get auctions_extended => 'د وروستیو داوونو له امله اوږد شو';

  @override
  String get auctions_history => 'د داوونو تاریخچه';

  @override
  String get auctions_noBids => 'لا کوم داو نشته. لومړی شئ!';

  @override
  String auctions_bidderN(String n) {
    return 'داو وهونکی $n';
  }

  @override
  String get auctions_you => 'تاسو';

  @override
  String get auctions_yourBid => 'ستاسو داو (افغانۍ)';

  @override
  String auctions_minimumBid(String amount) {
    return 'لږ تر لږه داو: $amount';
  }

  @override
  String get auctions_placeBid => 'داو ووهئ';

  @override
  String get auctions_bidPlaced =>
      'ستاسو داو ثبت شو. تاسو تر ټولو لوړ داو لرئ.';

  @override
  String get auctions_leading => 'تاسو تر ټولو لوړ داو لرئ';

  @override
  String get auctions_signInToBid => 'د داو لپاره ننوځئ';

  @override
  String get auctions_yourAuction => 'دا ستاسو لیلام دی.';

  @override
  String get auctions_watch => 'څارل';

  @override
  String get auctions_watching => 'څارل کېږي';

  @override
  String get auctions_notStarted => 'داو هغه وخت پیلېږي چې لیلام پیل شي.';

  @override
  String get auctions_closed => 'داو پای ته رسېدلی.';

  @override
  String get auctions_wonByYou => 'تاسو دا لیلام وګټه.';

  @override
  String get auctions_seeDeal => 'وګورئ چې څنګه یې ترلاسه کړئ';

  @override
  String get auctions_my_title => 'زما لیلامونه';

  @override
  String get auctions_my_tabs_bids => 'زما داوونه';

  @override
  String get auctions_my_tabs_watching => 'څارل کېږي';

  @override
  String get auctions_my_tabs_won => 'ګټل شوي';

  @override
  String get auctions_my_tabs_sold => 'پلورل شوي';

  @override
  String get auctions_my_tabs_selling => 'پلورل کېږي';

  @override
  String get auctions_my_empty_bids => 'تاسو لا په هېڅ شي داو نه دی وهلی.';

  @override
  String get auctions_my_empty_watching => 'تاسو هېڅ لیلام نه څارئ.';

  @override
  String get auctions_my_empty_won => 'هغه لیلامونه چې ګټئ یې دلته ښکاري.';

  @override
  String get auctions_my_empty_sold => 'هغه توکي چې پلورئ یې دلته ښکاري.';

  @override
  String get auctions_my_empty_selling => 'تاسو لا څه نه پلورئ.';

  @override
  String auctions_my_highestBid(String amount) {
    return 'ستاسو تر ټولو لوړ داو: $amount';
  }

  @override
  String get auctions_my_outbid => 'بل لوړ داو وواهه';

  @override
  String get auctions_tx_status_awaiting_fulfillment => 'د سپارلو په تمه';

  @override
  String get auctions_tx_status_completed => 'بشپړ شو';

  @override
  String get auctions_tx_status_payment_failed => 'پېرودونکی رانغی';

  @override
  String get auctions_tx_status_disputed => 'ستونزه راپور شوې';

  @override
  String get auctions_tx_status_refunded => 'د پېرودونکي په ګټه پرېکړه شوه';

  @override
  String auctions_tx_payCash(String amount) {
    return 'د سپارلو پر مهال $amount نغدې ورکړئ.';
  }

  @override
  String auctions_tx_receiveCash(String amount) {
    return 'د سپارلو پر مهال $amount نغدې ترلاسه کړئ.';
  }

  @override
  String auctions_tx_payBy(String date) {
    return 'سپارل تر $date پورې برابر کړئ.';
  }

  @override
  String get auctions_tx_buyer => 'پېرودونکی';

  @override
  String get auctions_tx_handedOver => 'ما وسپاره';

  @override
  String get auctions_tx_handedOverHow => 'څنګه مو وسپاره؟';

  @override
  String auctions_tx_handedOverOn(String date) {
    return 'سپارل شوی: $date';
  }

  @override
  String auctions_tx_completedOn(String date) {
    return 'بشپړ شو: $date';
  }

  @override
  String auctions_tx_autoComplete(String days) {
    return 'که ستونزه نه وي، پلور له سپارلو $days ورځې وروسته بشپړېږي.';
  }

  @override
  String get auctions_tx_confirm => 'توکی مې ترلاسه کړ';

  @override
  String get auctions_tx_noShow => 'پېرودونکی رانغی';

  @override
  String get auctions_tx_dispute => 'ستونزه راپور کړئ';

  @override
  String get auctions_tx_disputeReason => 'څه ستونزه ده؟';

  @override
  String get auctions_tx_disputeDescription => 'ستونزه تشریح کړئ';

  @override
  String get auctions_tx_send => 'ولېږئ';

  @override
  String get auctions_tx_keep => 'شاته';

  @override
  String get auctions_tx_reason_not_received => 'ما ترلاسه نه کړ';

  @override
  String get auctions_tx_reason_not_as_described =>
      'لکه څنګه چې ویل شوي وو، نه دی';

  @override
  String get auctions_tx_reason_damaged => 'زیانمن شوی';

  @override
  String get auctions_tx_reason_other => 'بل څه';

  @override
  String get auctions_tx_disputeOpen =>
      'د ټول بازار یو څارونکی ستاسو راپور ګوري.';

  @override
  String auctions_tx_resolution(String text) {
    return 'پرېکړه: $text';
  }

  @override
  String auctions_tx_commission(String amount) {
    return 'د ټول بازار کمیشن: $amount';
  }

  @override
  String get auctions_tx_commissionHint =>
      'له پلور وروسته کمیشن د ټول بازار په دفتر کې ورکړئ.';

  @override
  String get auctions_sell_title => 'په لیلام پلورل';

  @override
  String get auctions_sell_cta => 'یو توکی وپلورئ';

  @override
  String get auctions_sell_profileTitle => 'ستاسو د پلورونکي پروفایل';

  @override
  String get auctions_sell_profileHint =>
      'پېرودونکي دا نوم ویني. ستاسو د تلیفون شمېره یوازې ګټونکي پېرودونکي ته ښودل کېږي.';

  @override
  String get auctions_sell_displayName => 'هغه نوم چې پېرودونکي یې ویني';

  @override
  String get auctions_sell_province => 'ولایت';

  @override
  String get auctions_sell_bio => 'ستاسو په اړه (اختیاري)';

  @override
  String get auctions_sell_saveProfile => 'پروفایل خوندي کړئ';

  @override
  String get auctions_sell_newAuction => 'نوی لیلام';

  @override
  String get auctions_sell_itemTitle => 'د توکي سرلیک';

  @override
  String get auctions_sell_description => 'تشریح';

  @override
  String get auctions_sell_condition => 'حالت';

  @override
  String get auctions_sell_category => 'کټګوري';

  @override
  String get auctions_sell_startingPrice => 'پیل بیه (افغانۍ)';

  @override
  String get auctions_sell_reservePrice => 'لږ تر لږه بیه (افغانۍ، اختیاري)';

  @override
  String get auctions_sell_reserveHint =>
      'توکی یوازې هغه وخت پلورل کېږي چې داو دې بیې ته ورسېږي. داو وهونکي یې نه ویني.';

  @override
  String get auctions_sell_increment => 'لږ تر لږه زیاتوالی (افغانۍ)';

  @override
  String get auctions_sell_duration => 'موده';

  @override
  String get auctions_sell_startsAt =>
      'د پیل وخت (اختیاري، که نه له کتنې سمدستي وروسته)';

  @override
  String get auctions_sell_handover => 'د سپارلو لارې';

  @override
  String get auctions_sell_saveDraft => 'مسوده خوندي کړئ';

  @override
  String get auctions_sell_photos => 'انځورونه';

  @override
  String auctions_sell_photosHint(String max) {
    return 'تر $max پورې انځورونه ورزیات کړئ. لومړی یې په لېستونو کې ښودل کېږي.';
  }

  @override
  String get auctions_sell_addPhoto => 'انځور ورزیات کړئ';

  @override
  String get auctions_sell_removePhoto => 'انځور لرې کړئ';

  @override
  String get auctions_sell_submit => 'د کتنې لپاره ولېږئ';

  @override
  String get auctions_sell_submitHint =>
      'د ټول بازار یو څارونکی لیلام له خپرېدو مخکې ګوري.';

  @override
  String get auctions_sell_cancel => 'لیلام لغوه کړئ';

  @override
  String get auctions_sell_draftSaved =>
      'مسوده خوندي شوه. انځورونه ورزیات کړئ، بیا یې د کتنې لپاره ولېږئ.';

  @override
  String get auctions_sell_inReview =>
      'د کتنې لپاره ولېږل شو. له کتنې وروسته به خپور شي.';

  @override
  String auctions_sell_rejected(String reason) {
    return 'ونه منل شو: $reason';
  }

  @override
  String get auctions_sell_viewPublic => 'عامه پاڼه وګورئ';

  @override
  String get auctions_sell_languageHint =>
      'په هغه ژبه ولیکئ چې کاروئ یې؛ نور پېرودونکي یې همداسې ویني.';

  @override
  String get stars_title => 'د ټول بازار ستوري';

  @override
  String get stars_subtitle =>
      'کله چې مو فرمایش بشپړ شي ستوري ترلاسه کړئ او په کوپونونو یې بدل کړئ. ستوري د انعام نمرې دي، د توکو درجه‌بندي نه ده.';

  @override
  String get stars_available => 'شته ستوري';

  @override
  String stars_starsCount(String n) {
    return '$n ستوري';
  }

  @override
  String stars_pending(String n) {
    return '$n نور په لاره کې دي';
  }

  @override
  String get stars_pendingHint =>
      'د وروستیو فرمایشونو ستوري له څو ورځو وروسته د کارولو وړ کېږي.';

  @override
  String stars_expiring(String n, String date) {
    return '$n ستوري په $date پای ته رسېږي';
  }

  @override
  String get stars_frozen =>
      'ستاسو ستوري درول شوي دي. مهرباني وکړئ له ملاتړ سره اړیکه ونیسئ.';

  @override
  String get stars_earned => 'ګټل شوي';

  @override
  String get stars_redeemed => 'کارول شوي';

  @override
  String get stars_expired => 'پای ته رسېدلي';

  @override
  String get stars_rewards => 'انعامونه';

  @override
  String get stars_rewardsEmpty => 'تر اوسه انعام نشته. وروسته بیا وګورئ.';

  @override
  String stars_worth(String amount) {
    return 'په فرمایش $amount کمښت';
  }

  @override
  String stars_minOrder(String amount) {
    return 'د $amount یا ډېر فرمایش لپاره';
  }

  @override
  String stars_validDays(String n) {
    return 'له بدلولو وروسته $n ورځې اعتبار لري';
  }

  @override
  String get stars_redeem => 'بدل یې کړئ';

  @override
  String get stars_redeeming => 'بدلېږي…';

  @override
  String stars_needMore(String n) {
    return '$n نور ستوري پکار دي';
  }

  @override
  String get stars_outOfStock => 'خلاص شو';

  @override
  String get stars_redeemed_ok =>
      'وشول! ستاسو کوپون چمتو دی. د پېرلو پر مهال یې وټاکئ.';

  @override
  String get stars_coupons => 'زما کوپونونه';

  @override
  String get stars_couponsEmpty =>
      'تر اوسه کوپون نشته. ستوري په کوپون بدل کړئ.';

  @override
  String get stars_couponStatus_issued => 'د کارولو لپاره چمتو';

  @override
  String get stars_couponStatus_used => 'کارول شوی';

  @override
  String get stars_couponStatus_expired => 'پای ته رسېدلی';

  @override
  String stars_useBy(String date) {
    return 'تر $date پورې یې وکاروئ';
  }

  @override
  String stars_usedOn(String date) {
    return 'په $date وکارول شو';
  }

  @override
  String get stars_history => 'تاریخچه';

  @override
  String get stars_historyEmpty =>
      'تر اوسه ستوري نه لرئ. کله چې فرمایش بشپړ شي، ستوري ترلاسه کوئ.';

  @override
  String get stars_more => 'نور وښایاست';

  @override
  String get stars_type_earn => 'له فرمایش څخه ګټل شوي';

  @override
  String get stars_type_redeem => 'په کوپون بدل شول';

  @override
  String get stars_type_expire => 'پای ته ورسېدل';

  @override
  String get stars_type_admin_award => 'د ټول بازار له خوا ورزیات شول';

  @override
  String get stars_type_admin_deduction => 'د ټول بازار له خوا کم شول';

  @override
  String get stars_type_refund_reversal => 'فرمایش بېرته ورکړل شو';

  @override
  String get stars_type_promo_bonus => 'د کمپاین بونس';

  @override
  String stars_usableFrom(String date) {
    return 'له $date څخه د کارولو وړ';
  }

  @override
  String get stars_cancelled => 'لغوه شو';

  @override
  String get stars_code => 'د کوپون کوډ';

  @override
  String get ratings_title => 'ستاسو درجه بندۍ';

  @override
  String get ratings_subtitle =>
      'نورو ته ووایاست چې پلورنځي او رسوونکي څنګه کار وکړ. درجه بندي نظر دی، ستوري نه دي.';

  @override
  String get ratings_toRate => 'ستاسو درجه بندۍ ته انتظار';

  @override
  String get ratings_toRateEmpty =>
      'اوس د درجه بندۍ لپاره څه نشته. پلورنځی هغه وخت درجه بندي کولی شئ چې فرمایش مو بشپړ شي، او رسوونکی وروسته له دې چې وسپارل شي.';

  @override
  String get ratings_yours => 'هغه درجه بندۍ چې تاسو ورکړې';

  @override
  String get ratings_yoursEmpty => 'تاسو تر اوسه هیڅ درجه بندي نه ده کړې.';

  @override
  String ratings_rateStore(String store) {
    return '$store درجه بندي کړئ';
  }

  @override
  String ratings_rateDriver(String name) {
    return 'خپل رسوونکی $name درجه بندي کړئ';
  }

  @override
  String get ratings_rateDriverNoName => 'خپل رسوونکی درجه بندي کړئ';

  @override
  String ratings_order(String number) {
    return 'فرمایش $number';
  }

  @override
  String ratings_rateBy(String date) {
    return 'تر $date پورې درجه بندي کړئ';
  }

  @override
  String get ratings_overall => 'ستاسو درجه';

  @override
  String ratings_outOf(String n) {
    return 'له ۵ څخه $n';
  }

  @override
  String get ratings_choose => 'له ۱ تر ۵ یو وټاکئ';

  @override
  String get ratings_details => 'نور جزئیات (اختیاري)';

  @override
  String get ratings_topic_quality => 'کیفیت';

  @override
  String get ratings_topic_communication => 'اړیکه';

  @override
  String get ratings_topic_packaging => 'بسته بندي';

  @override
  String get ratings_topic_preparation => 'د چمتو کولو وخت';

  @override
  String get ratings_topic_speed => 'چټکتیا';

  @override
  String get ratings_topic_behavior => 'چلند';

  @override
  String get ratings_topic_handling => 'د توکو ساتنه';

  @override
  String get ratings_comment => 'نظر (اختیاري)';

  @override
  String get ratings_commentHint => 'د تلیفون شمېرې یا لینکونه مه لیکئ.';

  @override
  String get ratings_submit => 'درجه بندي ولېږئ';

  @override
  String get ratings_saving => 'لېږل کېږي…';

  @override
  String get ratings_saved => 'د درجه بندۍ مننه.';

  @override
  String get ratings_edit => 'بدلول';

  @override
  String get ratings_save => 'بدلونونه خوندي کړئ';

  @override
  String get ratings_cancel => 'لغوه';

  @override
  String ratings_editableUntil(String date) {
    return 'تر $date پورې یې بدلولی شئ.';
  }

  @override
  String get ratings_status_published => 'خپره شوې';

  @override
  String get ratings_status_pending_moderation => 'ټول بازار یې ګوري';

  @override
  String get ratings_status_hidden => 'ټول بازار پټه کړې';

  @override
  String get ratings_status_removed => 'ټول بازار لرې کړې';

  @override
  String get ratings_storeReply => 'د پلورنځي ځواب';

  @override
  String get ratings_subjectStore => 'پلورنځی';

  @override
  String get ratings_subjectDriver => 'رسوونکی';

  @override
  String ratings_summary(String average) {
    return 'له ۵ څخه $average';
  }

  @override
  String ratings_count(String n) {
    return '$n درجه بندۍ';
  }

  @override
  String get ratings_none => 'تر اوسه درجه بندي نشته.';

  @override
  String get ratings_section => 'د پېرودونکو درجه بندۍ';

  @override
  String get ratings_customer => 'پېرودونکی';

  @override
  String get ratings_edited => 'بدل شوی';

  @override
  String get ratings_more => 'نور وښایاست';

  @override
  String get ratings_report => 'راپور';

  @override
  String get ratings_reportTitle => 'ولې دا درجه بندي راپوروئ؟';

  @override
  String get ratings_reported => 'مننه. ټول بازار به یې وګوري.';

  @override
  String get ratings_reason_spam => 'سپام یا اعلان';

  @override
  String get ratings_reason_abusive => 'بې ادبه یا ناوړه';

  @override
  String get ratings_reason_personal_info => 'شخصي معلومات لري';

  @override
  String get ratings_reason_fake => 'ریښتینی پېرودونکی نه دی';

  @override
  String get ratings_reason_other => 'بل څه';

  @override
  String get vertical_title_real_estate => 'د ملکیت جزئیات';

  @override
  String get vertical_title_vehicles => 'د موټر جزئیات';

  @override
  String get vertical_title_handicrafts => 'د لاسي صنایعو جزئیات';

  @override
  String get vertical_purpose => 'د';

  @override
  String get vertical_purposeValue_sale => 'پلور';

  @override
  String get vertical_purposeValue_rent => 'کرایې';

  @override
  String get vertical_propertyType => 'ډول';

  @override
  String get vertical_propertyTypeValue_house => 'کور';

  @override
  String get vertical_propertyTypeValue_apartment => 'اپارتمان';

  @override
  String get vertical_propertyTypeValue_land => 'ځمکه';

  @override
  String get vertical_propertyTypeValue_shop => 'دوکان';

  @override
  String get vertical_propertyTypeValue_office => 'دفتر';

  @override
  String get vertical_propertyTypeValue_other => 'نور';

  @override
  String get vertical_area => 'مساحت';

  @override
  String vertical_areaValue(String area) {
    return '$area متر مربع';
  }

  @override
  String get vertical_rooms => 'کوټې';

  @override
  String get vertical_floor => 'پوړ';

  @override
  String get vertical_deed => 'قباله';

  @override
  String get vertical_deedValue_sharia => 'شرعي قباله';

  @override
  String get vertical_deedValue_customary => 'عرفي قباله';

  @override
  String get vertical_deedValue_other => 'بل سند';

  @override
  String get vertical_noDeed => 'قباله نه لري';

  @override
  String get vertical_features => 'اسانتیاوې';

  @override
  String get vertical_feature_water => 'اوبه';

  @override
  String get vertical_feature_electricity => 'برېښنا';

  @override
  String get vertical_feature_solar => 'لمریزه برېښنا';

  @override
  String get vertical_feature_generator => 'جنراتور';

  @override
  String get vertical_feature_well => 'څاه';

  @override
  String get vertical_feature_parking => 'پارکینګ';

  @override
  String get vertical_feature_garden => 'باغچه';

  @override
  String get vertical_feature_furnished => 'فرنیچر لري';

  @override
  String get vertical_feature_heating => 'تودوخه';

  @override
  String get vertical_feature_basement => 'تهکوی';

  @override
  String get vertical_feature_balcony => 'بالکون';

  @override
  String get vertical_feature_security => 'ساتونکی / امنیت';

  @override
  String get vertical_make => 'جوړونکې کمپنۍ';

  @override
  String get vertical_model => 'ماډل';

  @override
  String get vertical_year => 'د جوړېدو کال';

  @override
  String get vertical_mileage => 'کیلومتر تګ';

  @override
  String vertical_mileageValue(String km) {
    return '$km کیلومتره';
  }

  @override
  String get vertical_fuel => 'تېل';

  @override
  String get vertical_fuelValue_petrol => 'پطرول';

  @override
  String get vertical_fuelValue_diesel => 'ډیزل';

  @override
  String get vertical_fuelValue_hybrid => 'هایبرېډ';

  @override
  String get vertical_fuelValue_electric => 'برېښنایي';

  @override
  String get vertical_fuelValue_lpg => 'مایع ګاز';

  @override
  String get vertical_fuelValue_cng => 'طبیعي ګاز';

  @override
  String get vertical_transmission => 'ګیربکس';

  @override
  String get vertical_transmissionValue_manual => 'لاسي';

  @override
  String get vertical_transmissionValue_automatic => 'اتومات';

  @override
  String get vertical_plate => 'د نمبر پلېټ ولایت';

  @override
  String get vertical_customs => 'ګمرک شوی';

  @override
  String get vertical_yes => 'هو';

  @override
  String get vertical_no => 'نه';

  @override
  String get vertical_origin => 'جوړ شوی په';

  @override
  String get vertical_artisan => 'صنعتګر';

  @override
  String get vertical_materials => 'مواد';

  @override
  String get vertical_technique => 'د جوړولو لاره';

  @override
  String get vertical_handmade => 'لاسي جوړ';

  @override
  String get vertical_enquiry =>
      'د اړیکې له لارې پلورل کېږي: د اخیستلو لپاره له پلورنځي سره اړیکه ونیسئ.';

  @override
  String get vertical_contact => 'د پلورنځي د تلیفون شمېره وښایاست';

  @override
  String get vertical_contactLoading => 'بارېږي…';

  @override
  String vertical_call(String store) {
    return '$store ته زنګ ووهئ';
  }

  @override
  String get vertical_noPhone => 'دې پلورنځي د تلیفون شمېره نه ده ورکړې.';

  @override
  String get vertical_filters => 'فلټرونه';

  @override
  String get vertical_yearMin => 'کال له';

  @override
  String get vertical_yearMax => 'کال تر';

  @override
  String get vertical_roomsMin => 'کوټې (لږ تر لږه)';

  @override
  String get vertical_areaMin => 'مساحت له (متر مربع)';

  @override
  String get vertical_any => 'ټول';

  @override
  String search_results(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText توکي',
      one: '$countText توکی',
    );
    return '$_temp0';
  }

  @override
  String product_offers(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText هټۍ یې پلوري',
      one: '$countText هټۍ یې پلوري',
    );
    return '$_temp0';
  }

  @override
  String cart_items(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText توکي',
      one: '$countText توکی',
    );
    return '$_temp0';
  }

  @override
  String auctions_bids(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText داوونه',
      one: '$countText داو',
    );
    return '$_temp0';
  }

  @override
  String auctions_liveCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText روان لیلامونه',
      one: '$countText روان لیلام',
    );
    return '$_temp0';
  }

  @override
  String auctions_salesCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText بشپړ پلورونه',
      one: '$countText بشپړ پلور',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_hours(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText ساعته',
      one: '$countText ساعت',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_days(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText ورځې',
      one: '$countText ورځ',
    );
    return '$_temp0';
  }
}
