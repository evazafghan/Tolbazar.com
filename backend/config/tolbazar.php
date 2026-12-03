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
        'driver' => ['ability' => 'driver:*', 'login' => ['otp'], 'ttl_minutes' => 60 * 24 * 60, 'requires_role' => 'platform_driver'],
        'vendor' => ['ability' => 'vendor:*', 'login' => ['otp', 'password'], 'second_factor' => 'totp_or_sms', 'ttl_minutes' => 60 * 24 * 30],
        'web_vendor' => ['ability' => 'vendor:*', 'login' => ['otp', 'password'], 'second_factor' => 'totp_or_sms', 'ttl_minutes' => 60 * 24 * 7],
        'web_admin' => ['ability' => 'admin:*', 'login' => ['password'], 'second_factor' => 'totp', 'ttl_minutes' => 60 * 12, 'requires_role_prefix' => 'admin_'],
    ],

    'device_session_touch_seconds' => 300,

    'outbox' => [
        'batch_size' => 100,
        'max_attempts' => 10,
    ],
];
