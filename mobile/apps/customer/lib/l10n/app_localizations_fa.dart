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
  String get nav_orders => 'سفارش‌ها';

  @override
  String get nav_auctions => 'مزایده‌ها';

  @override
  String get nav_stars => 'ستاره‌ها';

  @override
  String get nav_ratings => 'امتیازها';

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
  String get error_QUOTE_EXPIRED =>
      'وقت تکمیل خرید تمام شد. لطفاً دوباره ببینید.';

  @override
  String get error_PRICE_CHANGED =>
      'یک قیمت تغییر کرده است. لطفاً سفارش خود را دوباره ببینید.';

  @override
  String get error_STOCK_CHANGED =>
      'موجودی تغییر کرده است. لطفاً سفارش خود را دوباره ببینید.';

  @override
  String get error_QUOTE_NOT_PLACEABLE =>
      'لطفاً پیش از ثبت سفارش، مشکلات نشان‌داده‌شده را حل کنید.';

  @override
  String get error_QUOTE_ALREADY_PLACED => 'این سفارش قبلاً ثبت شده است.';

  @override
  String get error_QUOTE_NOT_FOUND =>
      'خرید شما پیدا نشد. لطفاً دوباره شروع کنید.';

  @override
  String get error_ADDRESS_NOT_FOUND => 'این آدرس پیدا نشد.';

  @override
  String get error_CART_EMPTY => 'سبد شما خالی است.';

  @override
  String get error_PAYMENT_METHOD_UNAVAILABLE => 'این روش پرداخت موجود نیست.';

  @override
  String get error_CANCEL_NOT_ALLOWED => 'این سفارش دیگر قابل لغو نیست.';

  @override
  String get error_RETURN_NOT_ALLOWED => 'این سفارش قابل بازگشت نیست.';

  @override
  String get error_RETURN_WINDOW_CLOSED => 'مهلت بازگشت تمام شده است.';

  @override
  String get error_TRANSITION_NOT_ALLOWED =>
      'این سفارش قبلاً تغییر کرده است. لطفاً صفحه را تازه کنید.';

  @override
  String get error_IDEMPOTENCY_IN_PROGRESS =>
      'سفارش شما هنوز در حال ثبت است. لطفاً صبر کنید.';

  @override
  String get error_OFFER_TAKEN => 'این تحویل را راننده دیگری گرفته است.';

  @override
  String get error_OFFER_EXPIRED => 'مهلت این پیشنهاد گذشته است.';

  @override
  String get error_DRIVER_AT_CAPACITY =>
      'پیش از گرفتن تحویل دیگر، تحویل فعلی را تمام کنید.';

  @override
  String get error_DELIVERY_CODE_INVALID => 'کد تحویل نادرست است.';

  @override
  String get error_DELIVERY_CODE_LOCKED =>
      'کدهای نادرست زیاد وارد شد. با پشتیبانی تول بازار تماس بگیرید.';

  @override
  String get error_LOCATION_REQUIRED =>
      'پیش از آنلاین شدن، موقعیت خود را به اشتراک بگذارید.';

  @override
  String get error_DRIVER_NOT_APPROVED => 'حساب راننده‌گی شما فعال نیست.';

  @override
  String get error_PLATFORM_DRIVER_ONLY =>
      'این بخش فقط برای راننده‌های تول بازار است.';

  @override
  String get error_SELLER_PROFILE_REQUIRED => 'ابتدا پروفایل فروشنده بسازید.';

  @override
  String get error_SELLER_SUSPENDED => 'حساب فروشندهٔ شما تعلیق شده است.';

  @override
  String get error_SELLER_COMMISSION_OWED =>
      'پیش از مزایدهٔ جدید، کمیشن باقی‌مانده را در دفتر تول‌بازار بپردازید.';

  @override
  String get error_AUCTION_IMAGE_REQUIRED => 'دست‌کم یک عکس اضافه کنید.';

  @override
  String get error_AUCTION_DURATION_INVALID =>
      'این زمان شروع یا مدت مجاز نیست.';

  @override
  String get error_SELLER_AUCTION_LIMIT => 'مزایده‌های باز شما بیش از حد است.';

  @override
  String get error_AUCTION_STATUS_CONFLICT =>
      'این مزایده دیگر قابل تغییر نیست.';

  @override
  String get error_AUCTION_HAS_BIDS => 'مزایده‌ای که پیشنهاد دارد لغو نمی‌شود.';

  @override
  String get error_AUCTION_CLOSED => 'این مزایده پیشنهاد نمی‌پذیرد.';

  @override
  String get error_SELF_BID => 'روی مزایدهٔ خودتان نمی‌توانید پیشنهاد بدهید.';

  @override
  String get error_BID_BELOW_MINIMUM =>
      'کسی زودتر پیشنهاد داد. دست‌کم حداقل جدید را پیشنهاد دهید.';

  @override
  String get error_BID_TOO_HIGH =>
      'این پیشنهاد خیلی زیاد به نظر می‌رسد. مبلغ را بررسی کنید.';

  @override
  String get error_ALREADY_HIGHEST_BIDDER =>
      'شما هم‌اکنون بالاترین پیشنهاد را دارید.';

  @override
  String get error_PHONE_NOT_VERIFIED => 'ابتدا شمارهٔ تلفن خود را تأیید کنید.';

  @override
  String get error_ACCOUNT_NOT_ACTIVE => 'حساب شما فعال نیست.';

  @override
  String get error_AUCTION_PARTY_ONLY =>
      'این کار را فقط خریدار یا فروشنده می‌تواند انجام دهد.';

  @override
  String get error_TRANSACTION_STATUS_CONFLICT =>
      'این فروش قبلاً مرحلهٔ بعد رفته است.';

  @override
  String get error_ALREADY_HANDED_OVER => 'کالا قبلاً تحویل داده شده است.';

  @override
  String get error_FULFILLMENT_NOT_OFFERED =>
      'این مزایده این روش تحویل را ندارد.';

  @override
  String get error_PAYMENT_NOT_YET_DUE => 'خریدار هنوز برای دریافت فرصت دارد.';

  @override
  String get error_IMAGE_LIMIT_REACHED => 'حداکثر عکس مجاز را اضافه کرده‌اید.';

  @override
  String get error_IMAGE_TYPE_NOT_ALLOWED =>
      'از عکس JPEG، PNG یا WebP استفاده کنید.';

  @override
  String get error_IMAGE_UNREADABLE =>
      'این عکس خوانده نشد. عکس دیگری امتحان کنید.';

  @override
  String get error_IMAGE_DIMENSIONS_INVALID =>
      'این عکس خیلی کوچک یا خیلی بزرگ است.';

  @override
  String get error_STARS_INSUFFICIENT => 'ستاره‌های کافی برای این کار ندارید.';

  @override
  String get error_STARS_WALLET_FROZEN =>
      'ستاره‌های شما متوقف شده‌اند. لطفاً با پشتیبانی تماس بگیرید.';

  @override
  String get error_REWARD_NOT_FOUND => 'این جایزه دیگر در دسترس نیست.';

  @override
  String get error_REWARD_OUT_OF_STOCK => 'این جایزه تمام شده است.';

  @override
  String get error_COUPON_NOT_FOUND => 'این کوپن پیدا نشد.';

  @override
  String get error_COUPON_USED => 'این کوپن قبلاً استفاده شده است.';

  @override
  String get error_COUPON_EXPIRED => 'مدت این کوپن تمام شده است.';

  @override
  String get error_COUPON_MIN_ORDER => 'سفارش شما کمتر از حداقل این کوپن است.';

  @override
  String get error_RATING_NOT_ELIGIBLE =>
      'شما فقط پس از تکمیل سفارش (یا برای پیک، پس از تحویل) می‌توانید امتیاز دهید.';

  @override
  String get error_RATING_WINDOW_CLOSED =>
      'زمان امتیازدهی به این سفارش گذشته است.';

  @override
  String get error_RATING_EXISTS =>
      'شما قبلاً امتیاز داده‌اید. می‌توانید امتیاز خود را تغییر دهید.';

  @override
  String get error_RATING_NOT_EDITABLE => 'این امتیاز دیگر قابل تغییر نیست.';

  @override
  String get error_RATING_OWN_STORE =>
      'شما نمی‌توانید به فروشگاهی که در آن کار می‌کنید امتیاز دهید.';

  @override
  String get error_RATING_COMMENT_CONTACT =>
      'لطفاً شماره تلفن، لینک و ایمیل را حذف کنید.';

  @override
  String get error_RATING_CATEGORY_UNKNOWN =>
      'یکی از موضوعات امتیاز معتبر نیست.';

  @override
  String get error_RATING_REPORTED => 'شما قبلاً این امتیاز را گزارش داده‌اید.';

  @override
  String get error_OFFER_ENQUIRY_ONLY =>
      'این کالا از راه تماس فروخته می‌شود: با فروشگاه تماس بگیرید.';

  @override
  String get error_AUCTION_DETAILS_REQUIRED =>
      'جزئیاتی را که این دسته‌بندی لازم دارد اضافه کنید (مثلاً سال ساخت موتر یا مساحت ملک).';

  @override
  String get checkout_title => 'تکمیل خرید';

  @override
  String get checkout_deliverTo => 'آدرس تحویل';

  @override
  String get checkout_noAddress => 'بدون آدرس: خودم تحویل می‌گیرم';

  @override
  String get checkout_addAddress => 'افزودن آدرس جدید';

  @override
  String get checkout_howToReceive => 'چگونه می‌خواهید تحویل بگیرید؟';

  @override
  String get checkout_free => 'رایگان';

  @override
  String checkout_eta(String min, String max) {
    return '$min–$max دقیقه';
  }

  @override
  String checkout_etaHours(String min, String max) {
    return '$min–$max ساعت';
  }

  @override
  String checkout_etaExact(String min) {
    return '$min دقیقه';
  }

  @override
  String checkout_etaHoursExact(String min) {
    return '$min ساعت';
  }

  @override
  String checkout_distance(String km) {
    return '$km کیلومتر فاصله';
  }

  @override
  String get checkout_method_vendor_delivery => 'تحویل توسط فروشگاه';

  @override
  String get checkout_method_platform_delivery => 'تحویل ټول بازار';

  @override
  String get checkout_method_pickup => 'دریافت از فروشگاه';

  @override
  String get checkout_reason_NOT_OFFERED => 'این فروشگاه این خدمت را ندارد';

  @override
  String get checkout_reason_NOT_YET_AVAILABLE => 'به‌زودی';

  @override
  String get checkout_reason_ADDRESS_REQUIRED =>
      'اول آدرس تحویل را انتخاب کنید';

  @override
  String get checkout_reason_OUT_OF_RANGE =>
      'آدرس شما بیرون از ساحهٔ تحویل این فروشگاه است';

  @override
  String get checkout_reason_OUT_OF_AREA =>
      'ټول بازار هنوز به این ساحه تحویل نمی‌دهد';

  @override
  String checkout_pickupAt(String address) {
    return 'محل دریافت: $address';
  }

  @override
  String get checkout_issue_ITEM_UNAVAILABLE => 'یک کالا دیگر موجود نیست.';

  @override
  String get checkout_issue_ITEM_QUANTITY_LIMIT =>
      'تعداد یک کالا بیشتر از حد مجاز است.';

  @override
  String get checkout_issue_ITEM_INSUFFICIENT_STOCK =>
      'موجودی یک کالا کافی نیست.';

  @override
  String get checkout_issue_STORE_UNAVAILABLE =>
      'این فروشگاه فعلاً سفارش نمی‌پذیرد.';

  @override
  String get checkout_issue_NO_FULFILLMENT_METHOD =>
      'این فروشگاه هنوز نمی‌تواند سفارش را به شما برساند.';

  @override
  String get checkout_issue_METHOD_UNAVAILABLE =>
      'روش دیگری برای دریافت انتخاب کنید.';

  @override
  String checkout_issue_BELOW_MIN_ORDER(String amount) {
    return 'کمتر از حداقل سفارش این فروشگاه ($amount) است.';
  }

  @override
  String get checkout_issue_CURRENCY_MISMATCH =>
      'قیمت این سفارش فعلاً قابل محاسبه نیست.';

  @override
  String get checkout_issue_CART_EMPTY => 'سبد شما خالی است.';

  @override
  String get checkout_issue_COUPON_NOT_FOUND => 'این کوپن پیدا نشد.';

  @override
  String get checkout_issue_COUPON_USED => 'این کوپن قبلاً استفاده شده است.';

  @override
  String get checkout_issue_COUPON_EXPIRED => 'مدت این کوپن تمام شده است.';

  @override
  String get checkout_issue_COUPON_CURRENCY =>
      'این کوپن برای این سفارش قابل استفاده نیست.';

  @override
  String checkout_issue_COUPON_MIN_ORDER(String amount) {
    return 'برای استفاده از این کوپن کالای بیشتری اضافه کنید (حداقل $amount).';
  }

  @override
  String get checkout_fixInCart => 'تغییر سبد';

  @override
  String get checkout_subtotal => 'کالاها';

  @override
  String get checkout_deliveryFee => 'تحویل';

  @override
  String get checkout_total => 'مجموع';

  @override
  String checkout_savings(String amount) {
    return '$amount صرفه‌جویی می‌کنید';
  }

  @override
  String get checkout_payment => 'پرداخت';

  @override
  String get checkout_cod => 'پول نقد هنگام دریافت';

  @override
  String get checkout_codHint =>
      'هنگام دریافت سفارش، پول را نقد به فروشگاه یا رساننده بپردازید. پرداخت آنلاین بعداً می‌آید.';

  @override
  String get checkout_note => 'یادداشت برای فروشگاه‌ها (اختیاری)';

  @override
  String get checkout_place => 'ثبت سفارش';

  @override
  String get checkout_placing => 'سفارش شما ثبت می‌شود…';

  @override
  String get checkout_changed =>
      'قیمت یا موجودی تغییر کرده است. لطفاً سفارش خود را دوباره ببینید.';

  @override
  String get checkout_expired => 'وقت تکمیل خرید تمام شد، پس آن را تازه کردیم.';

  @override
  String get checkout_coupon => 'کوپن ستاره';

  @override
  String get checkout_noCoupon => 'بدون کوپن';

  @override
  String checkout_couponOption(String name, String amount) {
    return '$name · $amount تخفیف';
  }

  @override
  String get checkout_starsDiscount => 'کوپن ستاره';

  @override
  String get address_label => 'نام (مثلاً خانه)';

  @override
  String get address_recipientName => 'نام گیرنده';

  @override
  String get address_recipientPhone => 'شمارهٔ موبایل گیرنده';

  @override
  String get address_province => 'ولایت';

  @override
  String get address_chooseProvince => 'ولایت را انتخاب کنید';

  @override
  String get address_landmark => 'نشانی و راهنمایی';

  @override
  String get address_landmarkHint => 'مثلاً پشت مسجد آبی، دروازهٔ دوم';

  @override
  String get address_addressLine => 'سرک و خانه (اختیاری)';

  @override
  String get address_location => 'موقعیت';

  @override
  String get address_useLocation => 'از موقعیت فعلی من استفاده شود';

  @override
  String get address_locating => 'در حال یافتن موقعیت شما…';

  @override
  String get address_locationSet => 'موقعیت تعیین شد';

  @override
  String get address_locationDenied =>
      'موقعیت شما پیدا نشد. اجازهٔ موقعیت را بدهید و دوباره امتحان کنید.';

  @override
  String get address_locationRequired =>
      'موقعیت شما لازم است تا فروشگاه‌ها بتوانند کالا را برسانند.';

  @override
  String get address_save => 'ذخیرهٔ آدرس';

  @override
  String get address_cancel => 'لغو';

  @override
  String get orders_title => 'سفارش‌های من';

  @override
  String get orders_empty => 'هنوز سفارشی ندارید.';

  @override
  String orders_number(String number) {
    return 'سفارش $number';
  }

  @override
  String orders_placedOn(String date) {
    return 'ثبت شده: $date';
  }

  @override
  String get orders_placedBanner => 'تشکر! سفارش شما ثبت شد.';

  @override
  String get orders_placedHint =>
      'هر فروشگاه بخش خود از سفارش را تأیید می‌کند. هنگام دریافت پول نقد بپردازید.';

  @override
  String get orders_status_pending_payment => 'در انتظار پرداخت';

  @override
  String get orders_status_in_progress => 'در جریان';

  @override
  String get orders_status_partially_completed => 'بخشی تکمیل شده';

  @override
  String get orders_status_completed => 'تکمیل شد';

  @override
  String get orders_status_cancelled => 'لغو شد';

  @override
  String get orders_voStatus_pending_payment => 'در انتظار پرداخت';

  @override
  String get orders_voStatus_placed => 'در انتظار فروشگاه';

  @override
  String get orders_voStatus_accepted => 'پذیرفته شد';

  @override
  String get orders_voStatus_rejected => 'فروشگاه رد کرد';

  @override
  String get orders_voStatus_preparing => 'در حال آماده‌سازی';

  @override
  String get orders_voStatus_ready => 'آمادهٔ تحویل';

  @override
  String get orders_voStatus_ready_for_pickup => 'آمادهٔ دریافت';

  @override
  String get orders_voStatus_out_for_delivery => 'در راه';

  @override
  String get orders_voStatus_delivered => 'تحویل شد';

  @override
  String get orders_voStatus_picked_up => 'دریافت شد';

  @override
  String get orders_voStatus_completed => 'تکمیل شد';

  @override
  String get orders_voStatus_cancelled => 'لغو شد';

  @override
  String get orders_voStatus_return_requested => 'درخواست بازگشت';

  @override
  String get orders_voStatus_returned => 'بازگردانده شد';

  @override
  String get orders_voStatus_refunded => 'پول بازپرداخت شد';

  @override
  String get orders_pickupCode => 'کد دریافت';

  @override
  String get orders_pickupCodeHint => 'این کد را به فروشگاه نشان دهید.';

  @override
  String get orders_storePhone => 'تلفن فروشگاه';

  @override
  String get orders_note => 'یادداشت شما';

  @override
  String get orders_cancel => 'لغو این بخش';

  @override
  String get orders_cancelReason => 'چرا لغو می‌کنید؟';

  @override
  String get orders_confirmCancel => 'لغو سفارش';

  @override
  String get orders_keep => 'نگه دارید';

  @override
  String get orders_reason_changed_mind => 'نظرم عوض شد';

  @override
  String get orders_reason_ordered_by_mistake => 'اشتباهی سفارش دادم';

  @override
  String get orders_reason_found_cheaper => 'ارزان‌تر پیدا کردم';

  @override
  String get orders_reason_delivery_too_slow => 'تحویل خیلی کند است';

  @override
  String get orders_reason_other => 'دلیل دیگر';

  @override
  String get orders_requestReturn => 'درخواست بازگشت';

  @override
  String get orders_returnReason => 'سفارش چه مشکلی دارد؟';

  @override
  String orders_returnBy(String date) {
    return 'تا $date می‌توانید درخواست بازگشت کنید';
  }

  @override
  String get orders_sendReturn => 'ارسال درخواست';

  @override
  String orders_refund(String amount) {
    return 'بازپرداخت $amount';
  }

  @override
  String get orders_refundStatus_requested => 'درخواست شده';

  @override
  String get orders_refundStatus_approved => 'تأیید شده';

  @override
  String get orders_refundStatus_processing => 'در جریان';

  @override
  String get orders_refundStatus_completed => 'پرداخت شد';

  @override
  String get orders_refundStatus_rejected => 'رد شد';

  @override
  String get orders_history => 'روند';

  @override
  String get orders_more => 'سفارش‌های بیشتر';

  @override
  String get orders_view => 'دیدن سفارش';

  @override
  String get tracking_title => 'تحویل';

  @override
  String get tracking_code => 'کد تحویل';

  @override
  String get tracking_codeHint =>
      'این کد را فقط وقتی سفارش را در دست دارید به پیک بدهید.';

  @override
  String tracking_courier(String name) {
    return '$name سفارش شما را می‌آورد';
  }

  @override
  String get tracking_waiting => 'در جستجوی پیک';

  @override
  String get tracking_assigned => 'پیک در راه فروشگاه است';

  @override
  String get tracking_onTheWay => 'سفارش شما در راه است';

  @override
  String get tracking_delivered => 'تحویل شد';

  @override
  String get tracking_failed =>
      'پیک نتوانست تحویل دهد. فروشگاه با شما تماس می‌گیرد.';

  @override
  String get tracking_cancelled => 'تحویل لغو شد';

  @override
  String tracking_position(String time) {
    return 'موقعیت پیک (به‌روز $time)';
  }

  @override
  String get tracking_vehicle_bicycle => 'بایسکل';

  @override
  String get tracking_vehicle_motorcycle => 'موتورسیکلت';

  @override
  String get tracking_vehicle_car => 'موتر';

  @override
  String get tracking_vehicle_van => 'ون';

  @override
  String get tracking_vehicle_rickshaw => 'رکشا';

  @override
  String get tracking_track => 'پیگیری تحویل';

  @override
  String get auctions_title => 'مزایده‌ها';

  @override
  String get auctions_subtitle =>
      'روی کالاهایی که مردم سراسر افغانستان می‌فروشند پیشنهاد بدهید';

  @override
  String get auctions_tabs_live => 'جاری';

  @override
  String get auctions_tabs_scheduled => 'به‌زودی';

  @override
  String get auctions_tabs_ended => 'پایان‌یافته';

  @override
  String get auctions_sort_label => 'ترتیب';

  @override
  String get auctions_sort_ending_soon => 'به‌زودی تمام می‌شود';

  @override
  String get auctions_sort_newest => 'جدیدترین';

  @override
  String get auctions_sort_price_asc => 'قیمت: کم به زیاد';

  @override
  String get auctions_sort_price_desc => 'قیمت: زیاد به کم';

  @override
  String get auctions_sort_most_bids => 'بیشترین پیشنهاد';

  @override
  String get auctions_empty => 'هنوز مزایده‌ای اینجا نیست.';

  @override
  String get auctions_status_draft => 'پیش‌نویس';

  @override
  String get auctions_status_pending_review => 'در حال بررسی';

  @override
  String get auctions_status_scheduled => 'به‌زودی';

  @override
  String get auctions_status_live => 'جاری';

  @override
  String get auctions_status_won => 'فروخته شد';

  @override
  String get auctions_status_unsold => 'فروخته نشد';

  @override
  String get auctions_status_cancelled => 'لغو شد';

  @override
  String get auctions_status_rejected => 'رد شد';

  @override
  String get auctions_currentBid => 'پیشنهاد فعلی';

  @override
  String get auctions_startingPrice => 'قیمت شروع';

  @override
  String auctions_endsIn(String time) {
    return '$time دیگر تمام می‌شود';
  }

  @override
  String auctions_startsIn(String time) {
    return '$time دیگر شروع می‌شود';
  }

  @override
  String auctions_endedOn(String date) {
    return 'پایان: $date';
  }

  @override
  String auctions_endsAt(String date) {
    return 'پایان: $date';
  }

  @override
  String auctions_time_days(String days, String hours) {
    return '$days روز $hours ساعت';
  }

  @override
  String auctions_time_hours(String hours, String minutes) {
    return '$hours ساعت $minutes دقیقه';
  }

  @override
  String auctions_time_minutes(String minutes, String seconds) {
    return '$minutes دقیقه $seconds ثانیه';
  }

  @override
  String get auctions_endingNow => 'همین حالا تمام می‌شود';

  @override
  String get auctions_reserveNotMet => 'قیمت ذخیره هنوز نرسیده';

  @override
  String get auctions_reserveMet => 'قیمت ذخیره رسید';

  @override
  String get auctions_seller => 'فروشنده';

  @override
  String auctions_memberSince(String date) {
    return 'عضو از $date';
  }

  @override
  String get auctions_location => 'موقعیت';

  @override
  String get auctions_handover => 'تحویل';

  @override
  String get auctions_pickup => 'دریافت از فروشنده';

  @override
  String get auctions_sellerDelivery => 'فروشنده تحویل می‌دهد';

  @override
  String get auctions_cashOnly =>
      'وقتی کالا را دریافت کردید، پول نقد را به فروشنده بپردازید.';

  @override
  String auctions_antiSnipe(String minutes, String extension) {
    return 'پیشنهاد در $minutes دقیقهٔ آخر، مزایده را $extension دقیقه تمدید می‌کند.';
  }

  @override
  String get auctions_extended => 'به‌خاطر پیشنهادهای آخر تمدید شد';

  @override
  String get auctions_history => 'تاریخچهٔ پیشنهادها';

  @override
  String get auctions_noBids => 'هنوز پیشنهادی نیست. اولین نفر باشید!';

  @override
  String auctions_bidderN(String n) {
    return 'پیشنهاددهنده $n';
  }

  @override
  String get auctions_you => 'شما';

  @override
  String get auctions_yourBid => 'پیشنهاد شما (افغانی)';

  @override
  String auctions_minimumBid(String amount) {
    return 'حداقل پیشنهاد: $amount';
  }

  @override
  String get auctions_placeBid => 'ثبت پیشنهاد';

  @override
  String get auctions_bidPlaced =>
      'پیشنهاد شما ثبت شد. شما بالاترین پیشنهاد را دارید.';

  @override
  String get auctions_leading => 'شما بالاترین پیشنهاد را دارید';

  @override
  String get auctions_signInToBid => 'برای پیشنهاد وارد شوید';

  @override
  String get auctions_yourAuction => 'این مزایدهٔ شماست.';

  @override
  String get auctions_watch => 'دنبال کردن';

  @override
  String get auctions_watching => 'دنبال می‌کنید';

  @override
  String get auctions_notStarted => 'پیشنهاد با شروع مزایده باز می‌شود.';

  @override
  String get auctions_closed => 'پیشنهاددهی تمام شده است.';

  @override
  String get auctions_wonByYou => 'شما برندهٔ این مزایده شدید.';

  @override
  String get auctions_seeDeal => 'ببینید چگونه آن را دریافت کنید';

  @override
  String get auctions_my_title => 'مزایده‌های من';

  @override
  String get auctions_my_tabs_bids => 'پیشنهادهای من';

  @override
  String get auctions_my_tabs_watching => 'دنبال‌شده';

  @override
  String get auctions_my_tabs_won => 'برده‌شده';

  @override
  String get auctions_my_tabs_sold => 'فروخته‌شده';

  @override
  String get auctions_my_tabs_selling => 'در حال فروش';

  @override
  String get auctions_my_empty_bids => 'هنوز روی چیزی پیشنهاد نداده‌اید.';

  @override
  String get auctions_my_empty_watching => 'هیچ مزایده‌ای را دنبال نمی‌کنید.';

  @override
  String get auctions_my_empty_won =>
      'مزایده‌هایی که می‌برید اینجا نمایش داده می‌شوند.';

  @override
  String get auctions_my_empty_sold =>
      'کالاهایی که می‌فروشید اینجا نمایش داده می‌شوند.';

  @override
  String get auctions_my_empty_selling => 'هنوز چیزی نمی‌فروشید.';

  @override
  String auctions_my_highestBid(String amount) {
    return 'بالاترین پیشنهاد شما: $amount';
  }

  @override
  String get auctions_my_outbid => 'پیشنهاد بالاتری ثبت شد';

  @override
  String get auctions_tx_status_awaiting_fulfillment => 'در انتظار تحویل';

  @override
  String get auctions_tx_status_completed => 'تکمیل شد';

  @override
  String get auctions_tx_status_payment_failed => 'خریدار نیامد';

  @override
  String get auctions_tx_status_disputed => 'مشکل گزارش شده';

  @override
  String get auctions_tx_status_refunded => 'به نفع خریدار حل شد';

  @override
  String auctions_tx_payCash(String amount) {
    return 'هنگام تحویل $amount را نقد بپردازید.';
  }

  @override
  String auctions_tx_receiveCash(String amount) {
    return 'هنگام تحویل $amount را نقد دریافت کنید.';
  }

  @override
  String auctions_tx_payBy(String date) {
    return 'تحویل را تا $date هماهنگ کنید.';
  }

  @override
  String get auctions_tx_buyer => 'خریدار';

  @override
  String get auctions_tx_handedOver => 'تحویل دادم';

  @override
  String get auctions_tx_handedOverHow => 'چگونه تحویل دادید؟';

  @override
  String auctions_tx_handedOverOn(String date) {
    return 'تحویل‌شده: $date';
  }

  @override
  String auctions_tx_completedOn(String date) {
    return 'تکمیل‌شده: $date';
  }

  @override
  String auctions_tx_autoComplete(String days) {
    return 'اگر مشکلی نباشد، فروش $days روز پس از تحویل تکمیل می‌شود.';
  }

  @override
  String get auctions_tx_confirm => 'کالا را دریافت کردم';

  @override
  String get auctions_tx_noShow => 'خریدار نیامد';

  @override
  String get auctions_tx_dispute => 'گزارش مشکل';

  @override
  String get auctions_tx_disputeReason => 'مشکل چیست؟';

  @override
  String get auctions_tx_disputeDescription => 'مشکل را شرح دهید';

  @override
  String get auctions_tx_send => 'ارسال';

  @override
  String get auctions_tx_keep => 'بازگشت';

  @override
  String get auctions_tx_reason_not_received => 'دریافت نکردم';

  @override
  String get auctions_tx_reason_not_as_described => 'مطابق توضیحات نیست';

  @override
  String get auctions_tx_reason_damaged => 'آسیب دیده است';

  @override
  String get auctions_tx_reason_other => 'چیز دیگر';

  @override
  String get auctions_tx_disputeOpen =>
      'یک ناظر تول‌بازار گزارش شما را بررسی می‌کند.';

  @override
  String auctions_tx_resolution(String text) {
    return 'تصمیم: $text';
  }

  @override
  String auctions_tx_commission(String amount) {
    return 'کمیشن تول‌بازار: $amount';
  }

  @override
  String get auctions_tx_commissionHint =>
      'پس از تکمیل فروش، کمیشن را در دفتر تول‌بازار بپردازید.';

  @override
  String get auctions_sell_title => 'فروش با مزایده';

  @override
  String get auctions_sell_cta => 'یک کالا بفروشید';

  @override
  String get auctions_sell_profileTitle => 'پروفایل فروشندهٔ شما';

  @override
  String get auctions_sell_profileHint =>
      'خریداران این نام را می‌بینند. شمارهٔ تلفن شما فقط به خریدار برنده نشان داده می‌شود.';

  @override
  String get auctions_sell_displayName => 'نامی که خریداران می‌بینند';

  @override
  String get auctions_sell_province => 'ولایت';

  @override
  String get auctions_sell_bio => 'دربارهٔ شما (اختیاری)';

  @override
  String get auctions_sell_saveProfile => 'ذخیرهٔ پروفایل';

  @override
  String get auctions_sell_newAuction => 'مزایدهٔ جدید';

  @override
  String get auctions_sell_itemTitle => 'عنوان کالا';

  @override
  String get auctions_sell_description => 'توضیحات';

  @override
  String get auctions_sell_condition => 'وضعیت';

  @override
  String get auctions_sell_category => 'دسته‌بندی';

  @override
  String get auctions_sell_startingPrice => 'قیمت شروع (افغانی)';

  @override
  String get auctions_sell_reservePrice => 'قیمت ذخیره (افغانی، اختیاری)';

  @override
  String get auctions_sell_reserveHint =>
      'کالا فقط وقتی فروخته می‌شود که پیشنهادها به این قیمت برسند. پیشنهاددهندگان آن را نمی‌بینند.';

  @override
  String get auctions_sell_increment => 'حداقل افزایش (افغانی)';

  @override
  String get auctions_sell_duration => 'مدت';

  @override
  String get auctions_sell_startsAt =>
      'زمان شروع (اختیاری، وگرنه بلافاصله پس از بررسی)';

  @override
  String get auctions_sell_handover => 'روش‌های تحویل';

  @override
  String get auctions_sell_saveDraft => 'ذخیرهٔ پیش‌نویس';

  @override
  String get auctions_sell_photos => 'عکس‌ها';

  @override
  String auctions_sell_photosHint(String max) {
    return 'تا $max عکس اضافه کنید. اولین عکس در فهرست‌ها نمایش داده می‌شود.';
  }

  @override
  String get auctions_sell_addPhoto => 'افزودن عکس';

  @override
  String get auctions_sell_removePhoto => 'حذف عکس';

  @override
  String get auctions_sell_submit => 'ارسال برای بررسی';

  @override
  String get auctions_sell_submitHint =>
      'یک ناظر تول‌بازار مزایده را پیش از انتشار بررسی می‌کند.';

  @override
  String get auctions_sell_cancel => 'لغو مزایده';

  @override
  String get auctions_sell_draftSaved =>
      'پیش‌نویس ذخیره شد. عکس اضافه کنید، سپس برای بررسی بفرستید.';

  @override
  String get auctions_sell_inReview =>
      'برای بررسی ارسال شد. پس از بررسی منتشر می‌شود.';

  @override
  String auctions_sell_rejected(String reason) {
    return 'تأیید نشد: $reason';
  }

  @override
  String get auctions_sell_viewPublic => 'دیدن صفحهٔ عمومی';

  @override
  String get auctions_sell_languageHint =>
      'به زبانی که استفاده می‌کنید بنویسید؛ دیگر خریداران آن را همان‌طور می‌بینند.';

  @override
  String get stars_title => 'ستاره‌های تول بازار';

  @override
  String get stars_subtitle =>
      'وقتی سفارش‌تان تکمیل شود ستاره بگیرید و آن را با کوپن عوض کنید. ستاره‌ها امتیاز جایزه‌اند، نه نمرهٔ کالا.';

  @override
  String get stars_available => 'ستاره‌های موجود';

  @override
  String stars_starsCount(String n) {
    return '$n ستاره';
  }

  @override
  String stars_pending(String n) {
    return '$n ستارهٔ دیگر در راه است';
  }

  @override
  String get stars_pendingHint =>
      'ستاره‌های سفارش‌های اخیر پس از چند روز قابل استفاده می‌شوند.';

  @override
  String stars_expiring(String n, String date) {
    return '$n ستاره در $date منقضی می‌شود';
  }

  @override
  String get stars_frozen =>
      'ستاره‌های شما متوقف شده‌اند. لطفاً با پشتیبانی تماس بگیرید.';

  @override
  String get stars_earned => 'به دست آمده';

  @override
  String get stars_redeemed => 'استفاده شده';

  @override
  String get stars_expired => 'منقضی شده';

  @override
  String get stars_rewards => 'جایزه‌ها';

  @override
  String get stars_rewardsEmpty => 'هنوز جایزه‌ای نیست. بعداً سر بزنید.';

  @override
  String stars_worth(String amount) {
    return '$amount تخفیف روی سفارش';
  }

  @override
  String stars_minOrder(String amount) {
    return 'برای سفارش‌های $amount یا بیشتر';
  }

  @override
  String stars_validDays(String n) {
    return 'پس از تبدیل، $n روز اعتبار دارد';
  }

  @override
  String get stars_redeem => 'تبدیل کنید';

  @override
  String get stars_redeeming => 'در حال تبدیل…';

  @override
  String stars_needMore(String n) {
    return '$n ستارهٔ دیگر لازم است';
  }

  @override
  String get stars_outOfStock => 'تمام شد';

  @override
  String get stars_redeemed_ok =>
      'انجام شد! کوپن شما آماده است. هنگام پرداخت آن را انتخاب کنید.';

  @override
  String get stars_coupons => 'کوپن‌های من';

  @override
  String get stars_couponsEmpty =>
      'هنوز کوپنی ندارید. ستاره‌ها را با کوپن عوض کنید.';

  @override
  String get stars_couponStatus_issued => 'آمادهٔ استفاده';

  @override
  String get stars_couponStatus_used => 'استفاده شده';

  @override
  String get stars_couponStatus_expired => 'منقضی شده';

  @override
  String stars_useBy(String date) {
    return 'تا $date استفاده کنید';
  }

  @override
  String stars_usedOn(String date) {
    return 'در $date استفاده شد';
  }

  @override
  String get stars_history => 'تاریخچه';

  @override
  String get stars_historyEmpty =>
      'هنوز ستاره‌ای ندارید. وقتی سفارشی تکمیل شود ستاره می‌گیرید.';

  @override
  String get stars_more => 'بیشتر';

  @override
  String get stars_type_earn => 'از یک سفارش';

  @override
  String get stars_type_redeem => 'با کوپن عوض شد';

  @override
  String get stars_type_expire => 'منقضی شد';

  @override
  String get stars_type_admin_award => 'افزوده توسط تول بازار';

  @override
  String get stars_type_admin_deduction => 'کسر شده توسط تول بازار';

  @override
  String get stars_type_refund_reversal => 'سفارش بازپرداخت شد';

  @override
  String get stars_type_promo_bonus => 'جایزهٔ کمپاین';

  @override
  String stars_usableFrom(String date) {
    return 'قابل استفاده از $date';
  }

  @override
  String get stars_cancelled => 'لغو شد';

  @override
  String get stars_code => 'کد کوپن';

  @override
  String get ratings_title => 'امتیازهای شما';

  @override
  String get ratings_subtitle =>
      'به دیگران بگویید فروشگاه و پیک چطور کار کردند. امتیاز نظر است، ستاره (جایزه) نیست.';

  @override
  String get ratings_toRate => 'در انتظار امتیاز شما';

  @override
  String get ratings_toRateEmpty =>
      'فعلاً چیزی برای امتیازدهی نیست. پس از تکمیل سفارش می‌توانید به فروشگاه، و پس از تحویل به پیک امتیاز دهید.';

  @override
  String get ratings_yours => 'امتیازهایی که داده‌اید';

  @override
  String get ratings_yoursEmpty => 'هنوز به چیزی امتیاز نداده‌اید.';

  @override
  String ratings_rateStore(String store) {
    return 'به $store امتیاز دهید';
  }

  @override
  String ratings_rateDriver(String name) {
    return 'به پیک خود $name امتیاز دهید';
  }

  @override
  String get ratings_rateDriverNoName => 'به پیک خود امتیاز دهید';

  @override
  String ratings_order(String number) {
    return 'سفارش $number';
  }

  @override
  String ratings_rateBy(String date) {
    return 'تا $date امتیاز دهید';
  }

  @override
  String get ratings_overall => 'امتیاز شما';

  @override
  String ratings_outOf(String n) {
    return '$n از ۵';
  }

  @override
  String get ratings_choose => 'از ۱ تا ۵ انتخاب کنید';

  @override
  String get ratings_details => 'جزئیات بیشتر (اختیاری)';

  @override
  String get ratings_topic_quality => 'کیفیت';

  @override
  String get ratings_topic_communication => 'ارتباط';

  @override
  String get ratings_topic_packaging => 'بسته‌بندی';

  @override
  String get ratings_topic_preparation => 'زمان آماده‌سازی';

  @override
  String get ratings_topic_speed => 'سرعت';

  @override
  String get ratings_topic_behavior => 'رفتار';

  @override
  String get ratings_topic_handling => 'نگهداری اجناس';

  @override
  String get ratings_comment => 'نظر (اختیاری)';

  @override
  String get ratings_commentHint => 'شماره تلفن یا لینک ننویسید.';

  @override
  String get ratings_submit => 'ارسال امتیاز';

  @override
  String get ratings_saving => 'در حال ارسال…';

  @override
  String get ratings_saved => 'از امتیاز شما سپاسگزاریم.';

  @override
  String get ratings_edit => 'تغییر';

  @override
  String get ratings_save => 'ذخیره تغییرات';

  @override
  String get ratings_cancel => 'لغو';

  @override
  String ratings_editableUntil(String date) {
    return 'تا $date می‌توانید آن را تغییر دهید.';
  }

  @override
  String get ratings_status_published => 'منتشر شده';

  @override
  String get ratings_status_pending_moderation => 'در حال بررسی توسط تول‌بازار';

  @override
  String get ratings_status_hidden => 'پنهان‌شده توسط تول‌بازار';

  @override
  String get ratings_status_removed => 'حذف‌شده توسط تول‌بازار';

  @override
  String get ratings_storeReply => 'پاسخ فروشگاه';

  @override
  String get ratings_subjectStore => 'فروشگاه';

  @override
  String get ratings_subjectDriver => 'پیک';

  @override
  String ratings_summary(String average) {
    return '$average از ۵';
  }

  @override
  String ratings_count(String n) {
    return '$n امتیاز';
  }

  @override
  String get ratings_none => 'هنوز امتیازی نیست.';

  @override
  String get ratings_section => 'امتیاز مشتریان';

  @override
  String get ratings_customer => 'مشتری';

  @override
  String get ratings_edited => 'ویرایش‌شده';

  @override
  String get ratings_more => 'نمایش بیشتر';

  @override
  String get ratings_report => 'گزارش';

  @override
  String get ratings_reportTitle => 'چرا این امتیاز را گزارش می‌دهید؟';

  @override
  String get ratings_reported => 'سپاس. تول‌بازار آن را بررسی می‌کند.';

  @override
  String get ratings_reason_spam => 'هرزنامه یا تبلیغ';

  @override
  String get ratings_reason_abusive => 'بی‌ادبانه یا توهین‌آمیز';

  @override
  String get ratings_reason_personal_info => 'اطلاعات شخصی دارد';

  @override
  String get ratings_reason_fake => 'مشتری واقعی نیست';

  @override
  String get ratings_reason_other => 'دلیل دیگر';

  @override
  String get vertical_title_real_estate => 'جزئیات ملک';

  @override
  String get vertical_title_vehicles => 'جزئیات موتر';

  @override
  String get vertical_title_handicrafts => 'جزئیات صنایع دستی';

  @override
  String get vertical_purpose => 'برای';

  @override
  String get vertical_purposeValue_sale => 'فروش';

  @override
  String get vertical_purposeValue_rent => 'کرایه';

  @override
  String get vertical_propertyType => 'نوع';

  @override
  String get vertical_propertyTypeValue_house => 'خانه';

  @override
  String get vertical_propertyTypeValue_apartment => 'آپارتمان';

  @override
  String get vertical_propertyTypeValue_land => 'زمین';

  @override
  String get vertical_propertyTypeValue_shop => 'دکان';

  @override
  String get vertical_propertyTypeValue_office => 'دفتر';

  @override
  String get vertical_propertyTypeValue_other => 'سایر';

  @override
  String get vertical_area => 'مساحت';

  @override
  String vertical_areaValue(String area) {
    return '$area متر مربع';
  }

  @override
  String get vertical_rooms => 'اتاق‌ها';

  @override
  String get vertical_floor => 'منزل';

  @override
  String get vertical_deed => 'قباله';

  @override
  String get vertical_deedValue_sharia => 'قباله شرعی';

  @override
  String get vertical_deedValue_customary => 'قباله عرفی';

  @override
  String get vertical_deedValue_other => 'سند دیگر';

  @override
  String get vertical_noDeed => 'بدون قباله';

  @override
  String get vertical_features => 'امکانات';

  @override
  String get vertical_feature_water => 'آب';

  @override
  String get vertical_feature_electricity => 'برق';

  @override
  String get vertical_feature_solar => 'برق آفتابی';

  @override
  String get vertical_feature_generator => 'جنراتور';

  @override
  String get vertical_feature_well => 'چاه';

  @override
  String get vertical_feature_parking => 'پارکینگ';

  @override
  String get vertical_feature_garden => 'باغچه';

  @override
  String get vertical_feature_furnished => 'مبله';

  @override
  String get vertical_feature_heating => 'گرمایش';

  @override
  String get vertical_feature_basement => 'تهکاوی';

  @override
  String get vertical_feature_balcony => 'بالکن';

  @override
  String get vertical_feature_security => 'محافظ / امنیت';

  @override
  String get vertical_make => 'کمپنی سازنده';

  @override
  String get vertical_model => 'مدل';

  @override
  String get vertical_year => 'سال ساخت';

  @override
  String get vertical_mileage => 'کیلومتر کارکرد';

  @override
  String vertical_mileageValue(String km) {
    return '$km کیلومتر';
  }

  @override
  String get vertical_fuel => 'سوخت';

  @override
  String get vertical_fuelValue_petrol => 'پطرول';

  @override
  String get vertical_fuelValue_diesel => 'دیزل';

  @override
  String get vertical_fuelValue_hybrid => 'هایبرید';

  @override
  String get vertical_fuelValue_electric => 'برقی';

  @override
  String get vertical_fuelValue_lpg => 'گاز مایع';

  @override
  String get vertical_fuelValue_cng => 'گاز طبیعی';

  @override
  String get vertical_transmission => 'گیربکس';

  @override
  String get vertical_transmissionValue_manual => 'دستی';

  @override
  String get vertical_transmissionValue_automatic => 'اتومات';

  @override
  String get vertical_plate => 'نمبر پلیت ولایت';

  @override
  String get vertical_customs => 'گمرک شده';

  @override
  String get vertical_yes => 'بلی';

  @override
  String get vertical_no => 'نخیر';

  @override
  String get vertical_origin => 'ساخت';

  @override
  String get vertical_artisan => 'صنعتگر';

  @override
  String get vertical_materials => 'مواد';

  @override
  String get vertical_technique => 'روش ساخت';

  @override
  String get vertical_handmade => 'دست‌ساز';

  @override
  String get vertical_enquiry =>
      'از راه تماس فروخته می‌شود: برای خرید با فروشگاه تماس بگیرید.';

  @override
  String get vertical_contact => 'نمایش شماره تلفن فروشگاه';

  @override
  String get vertical_contactLoading => 'در حال بارگذاری…';

  @override
  String vertical_call(String store) {
    return 'تماس با $store';
  }

  @override
  String get vertical_noPhone => 'این فروشگاه شماره تلفن ثبت نکرده است.';

  @override
  String get vertical_filters => 'فلترها';

  @override
  String get vertical_yearMin => 'سال از';

  @override
  String get vertical_yearMax => 'سال تا';

  @override
  String get vertical_roomsMin => 'اتاق (دست‌کم)';

  @override
  String get vertical_areaMin => 'مساحت از (متر مربع)';

  @override
  String get vertical_any => 'همه';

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

  @override
  String auctions_bids(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText پیشنهاد',
      one: '$countText پیشنهاد',
    );
    return '$_temp0';
  }

  @override
  String auctions_liveCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText مزایدهٔ جاری',
      one: '$countText مزایدهٔ جاری',
    );
    return '$_temp0';
  }

  @override
  String auctions_salesCount(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText فروش تکمیل‌شده',
      one: '$countText فروش تکمیل‌شده',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_hours(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText ساعت',
      one: '$countText ساعت',
    );
    return '$_temp0';
  }

  @override
  String auctions_sell_days(int count, String countText) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$countText روز',
      one: '$countText روز',
    );
    return '$_temp0';
  }
}
