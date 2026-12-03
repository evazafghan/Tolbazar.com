// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Persian (`fa`).
class AppLocalizationsFa extends AppLocalizations {
  AppLocalizationsFa([String locale = 'fa']) : super(locale);

  @override
  String get app_name => 'ټول بازار';

  @override
  String get app_tagline => 'همه بازار افغانستان، در یک جا';

  @override
  String get app_skipToContent => 'رفتن به محتوا';

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'زبان';

  @override
  String get nav_home => 'خانه';

  @override
  String get nav_categories => 'دسته‌ها';

  @override
  String get nav_cart => 'سبد خرید';

  @override
  String get nav_wishlist => 'علاقه‌مندی‌ها';

  @override
  String get nav_account => 'حساب';

  @override
  String get nav_search => 'جستجو';

  @override
  String get common_seeAll => 'دیدن همه';

  @override
  String get common_retry => 'دوباره تلاش کنید';

  @override
  String get common_loading => 'در حال بارگذاری…';

  @override
  String get common_back => 'برگشت';

  @override
  String get common_close => 'بستن';

  @override
  String get common_previous => 'قبلی';

  @override
  String get common_next => 'بعدی';

  @override
  String common_pageOf(String page, String pages) {
    return 'صفحه $page از $pages';
  }

  @override
  String get common_demoImage => 'تصویر نمونه';

  @override
  String get home_heroTitle => 'از فروشگاه‌های سراسر افغانستان خرید کنید';

  @override
  String get home_heroSubtitle =>
      'قیمت‌ها را مقایسه کنید، از نزدیک تحویل بگیرید یا به خانه بفرستید.';

  @override
  String get home_categories => 'خرید بر اساس دسته';

  @override
  String get home_latest => 'تازه‌ها';

  @override
  String get home_deals => 'تخفیف‌ها';

  @override
  String get search_placeholder => 'جستجوی محصولات و فروشگاه‌ها';

  @override
  String get search_title => 'جستجو';

  @override
  String search_resultsFor(String query) {
    return 'نتایج «$query»';
  }

  @override
  String get search_noResults => 'هیچ محصولی با جستجوی شما مطابقت ندارد.';

  @override
  String get search_noResultsHint =>
      'املا را بررسی کنید یا کلمهٔ عمومی‌تری امتحان کنید.';

  @override
  String get search_sort => 'ترتیب';

  @override
  String get search_sortRelevance => 'مرتبط‌ترین';

  @override
  String get search_sortPriceAsc => 'قیمت: کم به زیاد';

  @override
  String get search_sortPriceDesc => 'قیمت: زیاد به کم';

  @override
  String get search_sortNewest => 'جدیدترین';

  @override
  String get search_inStockOnly => 'فقط موجود';

  @override
  String get search_allCategories => 'همه دسته‌ها';

  @override
  String get search_apply => 'اعمال';

  @override
  String get product_addToCart => 'افزودن به سبد';

  @override
  String get product_added => 'به سبد اضافه شد';

  @override
  String get product_inStock => 'موجود';

  @override
  String get product_outOfStock => 'ناموجود';

  @override
  String get product_lowStock => 'فقط چند عدد باقی مانده';

  @override
  String product_soldBy(String store) {
    return 'فروشنده: $store';
  }

  @override
  String get product_condition_new => 'نو';

  @override
  String get product_condition_used => 'دست دوم';

  @override
  String get product_condition_refurbished => 'بازسازی‌شده';

  @override
  String product_maxPerOrder(String max) {
    return 'حداکثر $max در هر سفارش';
  }

  @override
  String product_saleEnds(String date) {
    return 'تخفیف تا $date';
  }

  @override
  String get product_description => 'توضیحات';

  @override
  String get product_quantity => 'تعداد';

  @override
  String get product_save => 'افزودن به علاقه‌مندی‌ها';

  @override
  String get product_saved => 'ذخیره شد';

  @override
  String product_discount(String percent) {
    return '-$percent٪';
  }

  @override
  String get store_products => 'محصولات';

  @override
  String store_minOrder(String amount) {
    return 'حداقل سفارش $amount';
  }

  @override
  String get store_pickup => 'تحویل از فروشگاه';

  @override
  String get store_platformDelivery => 'ارسال ټول بازار';

  @override
  String get store_vendorDelivery => 'ارسال فروشگاه';

  @override
  String store_prepTime(String minutes) {
    return 'آماده در حدود $minutes دقیقه';
  }

  @override
  String get store_noProducts => 'این فروشگاه هنوز محصولی ندارد.';

  @override
  String get cart_title => 'سبد خرید';

  @override
  String get cart_empty => 'سبد خرید شما خالی است.';

  @override
  String get cart_emptyHint =>
      'در بازار بگردید و چیزی را که دوست دارید اضافه کنید.';

  @override
  String get cart_startShopping => 'شروع خرید';

  @override
  String get cart_subtotal => 'جمع جزء';

  @override
  String get cart_total => 'مجموع';

  @override
  String get cart_remove => 'حذف';

  @override
  String get cart_increase => 'افزایش تعداد';

  @override
  String get cart_decrease => 'کاهش تعداد';

  @override
  String get cart_clear => 'خالی کردن سبد';

  @override
  String get cart_checkout => 'تسویه حساب';

  @override
  String get cart_checkoutSoon =>
      'تسویه حساب به‌زودی فعال می‌شود. سبد شما ذخیره است.';

  @override
  String cart_minOrderNotMet(String amount) {
    return 'برای رسیدن به حداقل سفارش این فروشگاه $amount دیگر اضافه کنید.';
  }

  @override
  String get cart_fixIssues =>
      'پیش از تسویه، برخی اقلام نیاز به توجه شما دارند.';

  @override
  String get cart_issue_UNAVAILABLE => 'دیگر موجود نیست';

  @override
  String cart_issue_INSUFFICIENT_STOCK(String available) {
    return 'فقط $available عدد باقی مانده';
  }

  @override
  String cart_issue_QUANTITY_LIMIT(String max) {
    return 'حداکثر $max در هر سفارش';
  }

  @override
  String get wishlist_title => 'علاقه‌مندی‌ها';

  @override
  String get wishlist_empty => 'هنوز چیزی ذخیره نکرده‌اید.';

  @override
  String get wishlist_unavailable => 'فعلاً موجود نیست';

  @override
  String get wishlist_remove => 'حذف از علاقه‌مندی‌ها';

  @override
  String get wishlist_signInPrompt =>
      'وارد شوید تا محصولات را ذخیره کنید و در همه دستگاه‌ها ببینید.';

  @override
  String get auth_signIn => 'ورود';

  @override
  String get auth_signOut => 'خروج';

  @override
  String get auth_phone => 'شماره موبایل';

  @override
  String get auth_phoneHint => 'شماره موبایل افغانستان، مثلاً ۰۷۹۰ ۱۲۳ ۴۵۶';

  @override
  String get auth_sendCode => 'ارسال کد';

  @override
  String get auth_code => 'کد تأیید';

  @override
  String auth_codeSent(String phone) {
    return 'کد را با پیامک به $phone فرستادیم.';
  }

  @override
  String get auth_verify => 'تأیید و ورود';

  @override
  String get auth_changePhone => 'تغییر شماره';

  @override
  String auth_resendIn(String seconds) {
    return 'ارسال دوباره تا $seconds ثانیه دیگر';
  }

  @override
  String get auth_resend => 'ارسال دوبارهٔ کد';

  @override
  String auth_signedInAs(String phone) {
    return 'وارد شده با $phone';
  }

  @override
  String get error_title => 'مشکلی پیش آمد';

  @override
  String get error_generic => 'لطفاً کمی بعد دوباره تلاش کنید.';

  @override
  String get error_notFound => 'این صفحه پیدا نشد.';

  @override
  String get error_offline => 'شما آفلاین هستید. آنچه داریم را نشان می‌دهیم.';

  @override
  String get error_OFFER_UNAVAILABLE => 'این محصول دیگر موجود نیست.';

  @override
  String get error_INSUFFICIENT_STOCK => 'موجودی برای این تعداد کافی نیست.';

  @override
  String get error_QUANTITY_LIMIT => 'این تعداد از حد مجاز هر سفارش بیشتر است.';

  @override
  String get error_CART_FULL => 'سبد خرید شما پر است.';

  @override
  String get error_WISHLIST_FULL => 'فهرست علاقه‌مندی‌های شما پر است.';

  @override
  String get error_OTP_INVALID => 'این کد درست نیست.';

  @override
  String get error_OTP_EXPIRED => 'این کد منقضی شده است. کد جدید بخواهید.';

  @override
  String get error_VALIDATION_FAILED => 'لطفاً اطلاعات واردشده را بررسی کنید.';

  @override
  String get error_OTP_ATTEMPTS_EXCEEDED =>
      'کدهای نادرست زیادی وارد شد. کد جدید بخواهید.';

  @override
  String get error_OTP_LIMIT_REACHED =>
      'کدهای زیادی درخواست شده است. بعداً دوباره تلاش کنید.';

  @override
  String get error_OTP_RESEND_TOO_SOON =>
      'لطفاً پیش از درخواست کد دیگر کمی صبر کنید.';

  @override
  String get error_RATE_LIMITED =>
      'تلاش‌های زیاد. لطفاً کمی صبر کنید و دوباره تلاش کنید.';

  @override
  String search_results(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText محصول',
      one: '$countText محصول',
    );
    return '$_temp0';
  }

  @override
  String product_offers(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText فروشگاه این را می‌فروشند',
      one: '$countText فروشگاه این را می‌فروشد',
    );
    return '$_temp0';
  }

  @override
  String cart_items(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText قلم',
      one: '$countText قلم',
    );
    return '$_temp0';
  }
}
