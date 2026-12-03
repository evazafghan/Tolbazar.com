# TolBazar — UI/UX Design System

> Phase 1 design. Tokens: `design/tokens.json`. Implemented as `web/packages/{tokens,ui}` and `mobile/packages/ui` in Phase 6. Every screen is built from these shared components; no screen-local colors or spacing.

## 1. Brand

- Name: **TOLBAZAR | ټول بازار**.
- The current wordmark on tolbazar.com is the Pashto text **ټول بازار** in dark teal on a white rounded card (`docs/brand/references/ref-current-tolbazar-coming-soon.png`).
- The dashboard reference uses an **infinity-style mark** in the header and in the centre bottom-nav button (`ref-mobile-dashboard-layout.jpg`). **Open question:** is that mark TolBazar's logo, or part of the reference app? No vector logo file has been supplied. We will **not** design a competing logo. Until official files arrive, the wordmark is rendered from text in the brand font.

## 2. Reference usage

| Reference | Where used |
|---|---|
| Teal pattern (`ref-teal-pattern-background.jpg`) | Splash, login/OTP screens, promo banners, homepage hero band. Never behind dense text or lists |
| Mobile dashboard layout (`ref-mobile-dashboard-layout.jpg`) | Structural model for all three apps and the vendor dashboard home (see §4). Telecom functions (recharge, stock transfer, data bundle) are **not** copied |

## 3. Color usage

| Role | Token | Usage |
|---|---|---|
| Brand header / app bar | `primary-dark` #147D76 | top app bar, primary buttons pressed |
| Brand primary | `primary` #23978E | buttons, links ("See all"), icon circles, active nav |
| Hero band | `primary-hero` / pattern | top section behind balance or summary card |
| Soft fill | `primary-soft` #EAF5F4 | icon backgrounds, selected chips |
| Page | `background` #F5F5F5 | app background; cards are `surface` white |
| Text | `text` #1D1D1D / `text-muted` #919191 | titles / metadata (dates, secondary) |
| Status | `success` / `pending` / `danger` | badges: delivered, paid / pending, preparing / failed, cancelled |

Contrast: white on `primary` #23978E is about 3.5:1, which passes AA only for large or bold text. **Body-size text on teal must use `primary-dark` #147D76** (about 5:1). This is checked by automated contrast tests in Phase 6.

Phase 6 contrast tests (`web/packages/tokens/test/contrast.test.ts`) added these rules:
- **Chips and selected states** on `primary-soft` use `text` for labels. `primary-dark` on `primary-soft` is about 4.47:1, just under AA.
- **Status badges** show a coloured dot with a `text` label. White on `success`, `pending` or `info` is below 4.5:1.
- **`danger`** (a proposed token) was darkened from #D64545 to #D03F3F, so white text on it reaches about 4.7:1.

The reference grey `#919191` is only about 3.15:1 on white, so it's used for large or decorative text only. Small metadata text uses `text-muted-strong` `#6E6E6E` (about 5.1:1).

## 4. Layout pattern (from reference 2, adapted to commerce)

```
┌──────────────────────────────┐
│ [logo] Title        🔍  🔔   │  app bar (primary-dark)
├──────────────────────────────┤
│  hero band (teal, pattern)   │  customer: greeting + Stars balance
│  ┌────────────────────────┐  │  vendor:   today's sales / open orders
│  │ quick actions (3–4)    │  │  driver:   online toggle + today's earnings
│  └────────────────────────┘  │  white rounded card overlapping hero
│ Section title        See all │
│ ┌──────────────────────────┐ │
│ │ (icon) title     amount  │ │  list cards: order / job / bid rows
│ │        date·time [badge] │ │  status badge right-aligned
│ └──────────────────────────┘ │
├──────────────────────────────┤
│ tab  tab  ◆center◆  tab  tab │  bottom nav, raised centre action
└──────────────────────────────┘
```

| App | Quick actions | Bottom nav (centre = raised diamond action) |
|---|---|---|
| Customer | Categories · Auctions · Stars · Track order | Home · Categories · ◆Cart · Orders · Profile |
| Vendor | Add product · Orders · Stock · Payouts | Dashboard · Orders · ◆Add product · Products · More |
| Driver | Go online · Jobs · Earnings · Support | Jobs · Map · ◆Online toggle · Earnings · Profile |

In RTL the layout is **mirrored** (start/end), and directional icons (arrows, chevrons) flip. Logos, numerals in phone numbers, and media controls do not flip.

## 5. Core components (shared web + Flutter)

AppBar, HeroBand, QuickActionCard, SectionHeader, ListCard (order/job/bid/transaction variants), StatusBadge, PriceText (AFN formatting, Eastern/Western digits), StarsBalance (loyalty, ⭐ coin icon), RatingStars (feedback, outline/filled stars). The two must look visibly different: loyalty uses a **coin-style star**, ratings use **plain rating stars**. ProductCard, StoreCard, AuctionCard (countdown, current bid), Stepper (order tracking), BottomNav, EmptyState, ErrorState (with retry), Skeleton loaders, OTPInput, PhoneInput (+93), AddressPicker (map pin + landmark), LanguageSwitcher, ImageWithPlaceholder (blur-up, lazy).

## 6. Typography & localization

- Arabic-script fonts: Vazirmatn with Noto Sans Arabic fallback. Pashto glyph coverage is verified with a test page before sign-off. Latin font: Inter.
- Line height is 1.7 for Arabic script to prevent clipped diacritics.
- Locales: `ps-AF` (default, RTL), `fa-AF` (RTL), `en` (LTR). There are no untranslated strings in production; CI fails on missing keys.
- Dates: Solar Hijri by default for ps/fa, Gregorian for en. Digits: user preference (۰۱۲ / 012).
- Currency: `؋` / "AFN" with locale formatting. Prices are integers in display (puls hidden unless non-zero).

## 7. Low-bandwidth UX rules

- Skeletons instead of spinners. Show cached content first and refresh in the background.
- Images: request the size actually needed (`srcset` / Flutter `cacheWidth`). WebP/AVIF with JPEG fallback. A "data saver" setting loads thumbnails only.
- Every mutating action is retry-safe (Idempotency-Key) and shows a queued/offline state.
- Budgets:
  - customer web home ≤ 170 KB JS gzipped and ≤ 500 KB total transfer on first load
  - Android APK ≤ 25 MB per ABI
