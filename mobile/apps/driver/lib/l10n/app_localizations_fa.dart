// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Persian (`fa`).
class AppLocalizationsFa extends AppLocalizations {
  AppLocalizationsFa([String locale = 'fa']) : super(locale);

  @override
  String get lang_ps => 'پښتو';

  @override
  String get lang_fa => 'دری';

  @override
  String get lang_en => 'English';

  @override
  String get lang_label => 'زبان';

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
  String get driver_appName => 'راننده تول بازار';

  @override
  String get driver_signInIntro =>
      'برای راننده‌های تول بازار و فروشگاه‌ها. با شماره موبایل خود وارد شوید.';

  @override
  String get driver_notApproved =>
      'این شماره هنوز راننده تأییدشده نیست. در اپ تول بازار درخواست دهید، یا از فروشگاه خود بخواهید شما را اضافه کند.';

  @override
  String get driver_online => 'آنلاین';

  @override
  String get driver_offline => 'آفلاین';

  @override
  String get driver_onlineHint =>
      'تا زمانی که آنلاین هستید، تحویل‌های نزدیک به شما پیشنهاد می‌شود.';

  @override
  String get driver_offlineHint => 'برای دریافت پیشنهاد تحویل آنلاین شوید.';

  @override
  String get driver_locationNeeded =>
      'برای آنلاین شدن و تحویل، اجازه دسترسی به موقعیت را بدهید.';

  @override
  String get driver_suspended =>
      'حساب راننده‌گی شما معلق شده است. با پشتیبانی تول بازار تماس بگیرید.';

  @override
  String driver_storeDriverFor(String store) {
    return 'راننده $store';
  }

  @override
  String get driver_offersTitle => 'پیشنهادهای جدید';

  @override
  String get driver_noOffers =>
      'فعلاً پیشنهادی نیست. کارهای جدید نزدیک شما اینجا نشان داده می‌شود.';

  @override
  String get driver_jobsTitle => 'تحویل‌های من';

  @override
  String get driver_noJobs => 'تحویل فعالی ندارید.';

  @override
  String driver_earn(String amount) {
    return 'درآمد شما $amount';
  }

  @override
  String driver_collect(String amount) {
    return '$amount نقد دریافت کنید';
  }

  @override
  String driver_trip(String km) {
    return 'مسیر $km کیلومتر';
  }

  @override
  String driver_toPickup(String km) {
    return 'فروشگاه $km کیلومتر دورتر';
  }

  @override
  String driver_secondsLeft(String seconds) {
    return '$seconds ثانیه مانده';
  }

  @override
  String get driver_accept => 'پذیرفتن';

  @override
  String get driver_decline => 'رد کردن';

  @override
  String get driver_accepted => 'این تحویل به شما سپرده شد.';

  @override
  String get driver_earnings => 'درآمد';

  @override
  String get driver_refresh => 'تازه‌سازی';

  @override
  String driver_job_title(String number) {
    return 'تحویل $number';
  }

  @override
  String get driver_job_pickup => 'دریافت از';

  @override
  String get driver_job_dropoff => 'تحویل به';

  @override
  String get driver_job_call => 'تماس';

  @override
  String get driver_job_cash => 'مبلغ نقد برای دریافت';

  @override
  String get driver_job_earning => 'درآمد شما';

  @override
  String get driver_job_arrivedPickup => 'به فروشگاه رسیدم';

  @override
  String get driver_job_pickedUp => 'سفارش را گرفتم';

  @override
  String get driver_job_arrivedDropoff => 'به مشتری رسیدم';

  @override
  String get driver_job_code => 'کد تحویل مشتری';

  @override
  String get driver_job_codeHint =>
      'هنگام تحویل سفارش، کد ۶ رقمی را از مشتری بخواهید.';

  @override
  String get driver_job_deliver => 'تأیید تحویل';

  @override
  String get driver_job_delivered => 'تحویل شد. سپاس!';

  @override
  String driver_job_wrongCode(String attempts) {
    return 'کد نادرست است. تلاش‌های باقی‌مانده: $attempts';
  }

  @override
  String get driver_job_fail => 'نمی‌توانم تحویل دهم';

  @override
  String get driver_job_failTitle => 'چرا سفارش تحویل نشد؟';

  @override
  String get driver_job_failNote => 'جزئیات';

  @override
  String get driver_job_failConfirm => 'سفارش را به فروشگاه برگردانید';

  @override
  String get driver_job_failed => 'سفارش را به فروشگاه برگردانید.';

  @override
  String get driver_job_release => 'این تحویل را پس بدهید';

  @override
  String get driver_job_released => 'تحویل پس داده شد.';

  @override
  String get driver_job_map => 'نقشه محل دریافت و تحویل';

  @override
  String get driver_status_pending => 'در انتظار فروشگاه';

  @override
  String get driver_status_offering => 'در جستجوی راننده';

  @override
  String get driver_status_assigned => 'به فروشگاه بروید';

  @override
  String get driver_status_picked_up => 'در راه مشتری';

  @override
  String get driver_status_delivered => 'تحویل شد';

  @override
  String get driver_status_failed => 'تحویل نشد';

  @override
  String get driver_status_cancelled => 'لغو شد';

  @override
  String get driver_failReason_customer_unreachable => 'مشتری در دسترس نبود';

  @override
  String get driver_failReason_customer_refused => 'مشتری سفارش را نپذیرفت';

  @override
  String get driver_failReason_address_not_found => 'آدرس پیدا نشد';

  @override
  String get driver_failReason_vehicle_problem => 'مشکل وسیله نقلیه';

  @override
  String get driver_failReason_other => 'دلیل دیگر';

  @override
  String get driver_earningsPending => 'در انتظار پرداخت';

  @override
  String get driver_earningsHint =>
      'درآمد توسط تول بازار پرداخت می‌شود. پول نقد دریافتی به تول بازار تحویل داده می‌شود.';

  @override
  String get driver_earningsNone => 'هنوز درآمدی ندارید.';

  @override
  String driver_deliveries(String count) {
    return 'تحویل‌ها: $count';
  }

  @override
  String get driver_cashCollected => 'نقد دریافت‌شده';
}
