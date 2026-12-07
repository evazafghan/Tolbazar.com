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
}
