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
  String get cart_checkoutSoon => 'حساب ورکول ژر پیلېږي. ستاسو کراچۍ خوندي ده.';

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
