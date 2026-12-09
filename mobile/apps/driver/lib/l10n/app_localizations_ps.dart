// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Pushto Pashto (`ps`).
class AppLocalizationsPs extends AppLocalizations {
  AppLocalizationsPs([String locale = 'ps']) : super(locale);

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'ژبه';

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
  String get driver_appName => 'ټول بازار چلوونکی';

  @override
  String get driver_signInIntro =>
      'د ټول بازار او پلورنځیو د چلوونکو لپاره. په خپل ګرځنده شمېره ننوځئ.';

  @override
  String get driver_notApproved =>
      'دا شمېره لا تایید شوی چلوونکی نه دی. د ټول بازار په اپ کې غوښتنه وکړئ، یا خپل پلورنځي ته ووایاست چې تاسو ورزیات کړي.';

  @override
  String get driver_online => 'آنلاین';

  @override
  String get driver_offline => 'آفلاین';

  @override
  String get driver_onlineHint =>
      'څو چې آنلاین یاست، نږدې سپارنې درته وړاندې کېږي.';

  @override
  String get driver_offlineHint => 'د سپارنې وړاندیزونو لپاره آنلاین شئ.';

  @override
  String get driver_locationNeeded =>
      'آنلاین کېدو او سپارلو لپاره د ځای اجازه ورکړئ.';

  @override
  String get driver_suspended =>
      'ستاسو د چلوونکي حساب ځنډول شوی. له ټول بازار ملاتړ سره اړیکه ونیسئ.';

  @override
  String driver_storeDriverFor(String store) {
    return 'د $store چلوونکی';
  }

  @override
  String get driver_offersTitle => 'نوي وړاندیزونه';

  @override
  String get driver_noOffers =>
      'اوس وړاندیز نشته. ستاسو نږدې نوې دندې دلته ښکاري.';

  @override
  String get driver_jobsTitle => 'زما سپارنې';

  @override
  String get driver_noJobs => 'روانې سپارنې نشته.';

  @override
  String driver_earn(String amount) {
    return 'تاسو $amount ګټئ';
  }

  @override
  String driver_collect(String amount) {
    return '$amount نغدې ترلاسه کړئ';
  }

  @override
  String driver_trip(String km) {
    return 'سفر $km کیلومتره';
  }

  @override
  String driver_toPickup(String km) {
    return 'پلورنځی $km کیلومتره لرې';
  }

  @override
  String driver_secondsLeft(String seconds) {
    return '$seconds ثانیې پاتې';
  }

  @override
  String get driver_accept => 'منل';

  @override
  String get driver_decline => 'ردول';

  @override
  String get driver_accepted => 'سپارنه ستاسو شوه.';

  @override
  String get driver_earnings => 'عاید';

  @override
  String get driver_refresh => 'تازه کول';

  @override
  String driver_job_title(String number) {
    return 'سپارنه $number';
  }

  @override
  String get driver_job_pickup => 'له دې ځایه یې واخلئ';

  @override
  String get driver_job_dropoff => 'دې ته یې وسپارئ';

  @override
  String get driver_job_call => 'زنګ';

  @override
  String get driver_job_cash => 'د ترلاسه کولو نغدې پیسې';

  @override
  String get driver_job_earning => 'ستاسو عاید';

  @override
  String get driver_job_arrivedPickup => 'پلورنځي ته ورسېدم';

  @override
  String get driver_job_pickedUp => 'فرمایش مې واخیست';

  @override
  String get driver_job_arrivedDropoff => 'پېرودونکي ته ورسېدم';

  @override
  String get driver_job_code => 'د پېرودونکي د سپارنې کوډ';

  @override
  String get driver_job_codeHint =>
      'د فرمایش سپارلو پر مهال له پېرودونکي ۶ عددي کوډ وغواړئ.';

  @override
  String get driver_job_deliver => 'سپارنه تایید کړئ';

  @override
  String get driver_job_delivered => 'وسپارل شو. مننه!';

  @override
  String driver_job_wrongCode(String attempts) {
    return 'کوډ سم نه دی. پاتې هڅې: $attempts';
  }

  @override
  String get driver_job_fail => 'نشم سپارلای';

  @override
  String get driver_job_failTitle => 'فرمایش ولې ونه سپارل شو؟';

  @override
  String get driver_job_failNote => 'جزییات';

  @override
  String get driver_job_failConfirm => 'فرمایش پلورنځي ته بېرته یوسئ';

  @override
  String get driver_job_failed => 'فرمایش بېرته پلورنځي ته یوسئ.';

  @override
  String get driver_job_release => 'دا سپارنه بېرته ورکړئ';

  @override
  String get driver_job_released => 'سپارنه بېرته ورکړل شوه.';

  @override
  String get driver_job_map => 'د اخیستو او سپارلو نقشه';

  @override
  String get driver_status_pending => 'د پلورنځي په تمه';

  @override
  String get driver_status_offering => 'د چلوونکي په لټه کې';

  @override
  String get driver_status_assigned => 'پلورنځي ته ولاړ شئ';

  @override
  String get driver_status_picked_up => 'پېرودونکي ته په لاره';

  @override
  String get driver_status_delivered => 'وسپارل شو';

  @override
  String get driver_status_failed => 'ونه سپارل شو';

  @override
  String get driver_status_cancelled => 'لغوه شو';

  @override
  String get driver_failReason_customer_unreachable => 'پېرودونکی پیدا نشو';

  @override
  String get driver_failReason_customer_refused => 'پېرودونکي فرمایش ونه مانه';

  @override
  String get driver_failReason_address_not_found => 'پته ونه موندل شوه';

  @override
  String get driver_failReason_vehicle_problem => 'د موټر ستونزه';

  @override
  String get driver_failReason_other => 'بل لامل';

  @override
  String get driver_earningsPending => 'د ورکړې په تمه';

  @override
  String get driver_earningsHint =>
      'عاید د ټول بازار له خوا درکول کېږي. ترلاسه شوې نغدې پیسې ټول بازار ته سپارل کېږي.';

  @override
  String get driver_earningsNone => 'لا عاید نشته.';

  @override
  String driver_deliveries(String count) {
    return 'سپارنې: $count';
  }

  @override
  String get driver_cashCollected => 'ترلاسه شوې نغدې';
}
