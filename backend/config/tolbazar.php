<?php

/*
 * TolBazar platform settings that are infrastructure-level (not business rules).
 * Business rules (commission, Stars, delivery fees) live in database rule tables,
 * never here (CLAUDE.md rule 5).
 */
return [

    'locales' => [
        // Accept-Language tag => Laravel locale
        'supported' => ['ps-AF' => 'ps', 'fa-AF' => 'fa', 'en' => 'en'],
        'default' => 'ps-AF',
    ],

    // Calendar days in reports and admin date filters (times are stored UTC).
    'display_timezone' => 'Asia/Kabul',

    'admin' => [
        // Longest date range a sales report may cover (ADMIN_DASHBOARD.md §3).
        'report_max_days' => 366,
    ],

    'problem_base_uri' => env('PROBLEM_BASE_URI', 'https://api.tolbazar.com/problems/'),

    'phone' => [
        // Afghan mobile numbers only: +93 7X XXX XXXX
        'country_code' => '93',
        'national_pattern' => '/^7\d{8}$/',
    ],

    'sms' => [
        // log  : writes the message to the "sms" log channel. Development only.
        // array: keeps messages in memory. Automated tests only.
        // Both are refused when APP_ENV=production.
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    'otp' => [
        'length' => 6,
        'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 300),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'max_per_phone_per_hour' => (int) env('OTP_MAX_PER_PHONE_PER_HOUR', 5),
        'max_per_ip_per_hour' => (int) env('OTP_MAX_PER_IP_PER_HOUR', 20),
        'max_verify_per_ip_per_hour' => (int) env('OTP_MAX_VERIFY_PER_IP_PER_HOUR', 60),
    ],

    'two_factor' => [
        'challenge_ttl_seconds' => 300,
        'max_attempts' => 5,
        'max_password_attempts_per_hour' => 10,
    ],

    /*
     * Client apps. Each app gets a fixed token ability and lifetime.
     * "login" = the ways a user may sign in to that app:
     *   otp      → phone + SMS code
     *   password → password, then a second factor:
     *              "totp" (authenticator app, mandatory) or "totp_or_sms" (TOTP if enrolled, else SMS code)
     * Modules can add further rules per app through Identity\Contracts\AppLoginGuard
     * (e.g. Vendor: business owners/managers must use password + second factor).
     */
    'apps' => [
        'customer' => ['ability' => 'customer:*', 'login' => ['otp'], 'ttl_minutes' => 60 * 24 * 60],
        'web_customer' => ['ability' => 'customer:*', 'login' => ['otp'], 'ttl_minutes' => 60 * 24 * 30],
        // Driver app: approved platform drivers and active vendor drivers (Delivery\Services\DriverLoginGuard).
        'driver' => ['ability' => 'driver:*', 'login' => ['otp'], 'ttl_minutes' => 60 * 24 * 60],
        'vendor' => ['ability' => 'vendor:*', 'login' => ['otp', 'password'], 'second_factor' => 'totp_or_sms', 'ttl_minutes' => 60 * 24 * 30],
        'web_vendor' => ['ability' => 'vendor:*', 'login' => ['otp', 'password'], 'second_factor' => 'totp_or_sms', 'ttl_minutes' => 60 * 24 * 7],
        'web_admin' => ['ability' => 'admin:*', 'login' => ['password'], 'second_factor' => 'totp', 'ttl_minutes' => 60 * 12, 'requires_role_prefix' => 'admin_'],
    ],

    'device_session_touch_seconds' => 300,

    'outbox' => [
        'batch_size' => 100,
        'max_attempts' => 10,
    ],

    // Public images (Shared\Media\ImageProcessor). Sizes are the longest side in pixels.
    'media' => [
        'max_kb' => (int) env('MEDIA_MAX_KB', 8192),
        'max_pixels' => 40_000_000,
        'min_side' => 300,
        'sizes' => ['sm' => 320, 'md' => 800, 'lg' => 1600],
        'quality' => ['webp' => 80, 'avif' => 55],
    ],

    'catalog' => [
        'max_images_per_product' => 10,
        'max_variants_per_product' => 100,
    ],

    'inventory' => [
        // Default hold for a stock reservation; checkout (Phase 7) may pass its own TTL.
        'reservation_ttl_minutes' => (int) env('STOCK_RESERVATION_TTL', 15),
    ],

    // Idempotency-Key replay window (money, bid and redemption endpoints).
    'idempotency' => [
        'retention_hours' => 24,
    ],

    // Checkout and orders (Phase 7). Operational timings only: prices, fees and commission
    // always come from the database.
    // C2C auctions (Phase 10, AUCTION_ENGINE.md). Copied onto each auction when it is created.
    'auctions' => [
        'snipe_window_seconds' => (int) env('AUCTION_SNIPE_WINDOW', 120),
        'snipe_extension_seconds' => (int) env('AUCTION_SNIPE_EXTENSION', 120),
        'max_extensions' => (int) env('AUCTION_MAX_EXTENSIONS', 10),
        'min_duration_hours' => (int) env('AUCTION_MIN_DURATION_HOURS', 1),
        'max_duration_days' => (int) env('AUCTION_MAX_DURATION_DAYS', 14),
        // A bid above this multiple of the current (or starting) price is refused as a likely typo.
        'max_bid_multiple' => (int) env('AUCTION_MAX_BID_MULTIPLE', 10),
        'max_images' => 8,
        'max_live_per_seller' => (int) env('AUCTION_MAX_LIVE_PER_SELLER', 20),
        // Cash at handover: the buyer has this long to pay and collect before the seller may report a no-show.
        'payment_due_days' => (int) env('AUCTION_PAYMENT_DUE_DAYS', 3),
        // After the seller marks the item handed over, it completes this long later unless the buyer disputes.
        'auto_complete_days' => (int) env('AUCTION_AUTO_COMPLETE_DAYS', 7),
        // Unpaid auction commission (minor units) above which a seller cannot submit new auctions.
        'max_commission_owed' => (int) env('AUCTION_MAX_COMMISSION_OWED', 0),
        // Bids from accounts younger than this are flagged for moderators (shill-bidding signal).
        'new_account_flag_hours' => (int) env('AUCTION_NEW_ACCOUNT_FLAG_HOURS', 24),
        // How far back the seller's sign-in IPs are compared with a bidder's (shill-bidding signal).
        'shared_ip_lookback_days' => 30,
    ],

    // Stars (Phase 11, STARS_ENGINE.md). Display settings only: how many Stars are earned, when they
    // become usable or expire, and what rewards cost live in admin-approved star_rules / reward items.
    'stars' => [
        // The balance shows Stars expiring within this many days.
        'expiring_soon_days' => 30,
        'page_size' => 30,
    ],

    // Ratings (Phase 12, RATING_SYSTEM.md §A6): feedback settings, not money.
    // Real estate, vehicles, handicrafts (RATING_SYSTEM.md Part B). Store products of these
    // verticals cannot be added to the cart: customers contact the store (no commission in v1).
    'verticals' => [
        'enquiry_only' => ['real_estate', 'vehicles'],
    ],

    'ratings' => [
        'window_days' => (int) env('RATING_WINDOW_DAYS', 30),
        'edit_hours' => (int) env('RATING_EDIT_HOURS', 48),
        'daily_limit' => (int) env('RATING_DAILY_LIMIT', 10),
        'new_account_days' => (int) env('RATING_NEW_ACCOUNT_DAYS', 3),
        'auto_hide_reports' => (int) env('RATING_AUTO_HIDE_REPORTS', 3),
        'prior_weight' => (int) env('RATING_PRIOR_WEIGHT', 5),
        // Mean used for the Bayesian score while a subject type has no published ratings yet.
        'prior_mean' => 3.5,
        'linked_lookback_days' => 30,
        'page_size' => 20,
    ],

    'orders' => [
        // A checkout quote can be placed for this long; after that the customer re-quotes.
        'quote_ttl_minutes' => (int) env('ORDER_QUOTE_TTL', 15),
        // A cash-on-delivery vendor order not accepted in time is cancelled (system timeout)
        // and its stock released. The stock reservation lasts a little longer than this.
        'accept_timeout_minutes' => (int) env('ORDER_ACCEPT_TIMEOUT', 30),
        // Delivered / picked-up orders become "completed" after the return window.
        'return_window_hours' => (int) env('ORDER_RETURN_WINDOW_HOURS', 72),
        // Wrong pickup codes allowed per vendor order per 15 minutes.
        'pickup_code_attempts' => 5,
    ],

    // Delivery engine (Phase 8, DELIVERY_ENGINE.md §4). Dispatch tuning and ETA estimates only:
    // fees and commission come from delivery_fee_rules / vendor_delivery_settings.
    'delivery' => [
        'wave_size' => (int) env('DELIVERY_WAVE_SIZE', 3),
        'offer_ttl_seconds' => (int) env('DELIVERY_OFFER_TTL', 30),
        'max_waves' => (int) env('DELIVERY_MAX_WAVES', 5),
        'radius_start_km' => (float) env('DELIVERY_RADIUS_START_KM', 3),
        'radius_step_km' => (float) env('DELIVERY_RADIUS_STEP_KM', 2),
        'radius_max_km' => (float) env('DELIVERY_RADIUS_MAX_KM', 15),
        // A driver whose last position is older than this is not offered jobs.
        'location_fresh_seconds' => (int) env('DELIVERY_LOCATION_FRESH', 300),
        // ETA shown at checkout for platform delivery: preparation + travel at this speed (+ spread).
        'eta_speed_kmh' => (int) env('DELIVERY_ETA_SPEED_KMH', 20),
        'eta_spread_minutes' => (int) env('DELIVERY_ETA_SPREAD', 20),
        // Wrong customer delivery codes allowed per job before it locks.
        'code_attempts' => 5,
        // Position history kept this many days (driver_locations).
        'location_retention_days' => 90,
        'max_locations_per_upload' => 50,
    ],

    // Finance (Phase 9, FINANCE_ENGINE.md). Controls only: commission comes from commission_rules.
    'finance' => [
        // Refunds above this many minor units need two different approvers (SECURITY_POLICY.md four-eyes).
        'refund_second_approval_over' => (int) env('FINANCE_REFUND_SECOND_APPROVAL_OVER', 500_000),
    ],

    // Product search. Drivers: meilisearch (production), database (PostgreSQL full-text
    // fallback), array (TESTS ONLY, in-memory; refused in production).
    'search' => [
        'driver' => env('SEARCH_DRIVER', 'meilisearch'),
        'index_prefix' => env('SEARCH_INDEX_PREFIX', 'tolbazar_'),
        // Listings show a "few left" hint at or below this many available units.
        'low_stock_hint' => 5,
        // Public browse requests (product lists and pages) per client address per minute. A throwaway CI
        // stack without the edge proxy raises it, since every request there comes from one address.
        'browse_per_minute' => (int) env('BROWSE_RATE_LIMIT_PER_MINUTE', 120),
        'meilisearch' => [
            'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
            'key' => env('MEILISEARCH_KEY'),
            'timeout' => 5,
        ],
    ],

    // Throwaway test data for the load test (LoadTestSeeder) and the mobile integration tests
    // (MobileE2ESeeder). Both seeders refuse any database not named *_load / *_e2e; the app never reads these.
    'test_data' => [
        'loadtest_users' => (int) env('LOADTEST_USERS', 300),
        'loadtest_out' => env('LOADTEST_OUT'),
        'mobile_e2e_out' => env('E2E_OUT'),
    ],
];
