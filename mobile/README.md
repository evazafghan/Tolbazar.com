# mobile/: Flutter apps

| Path | What |
|---|---|
| `packages/ui` (`tolbazar_ui`) | Design system: generated tokens (`lib/src/tokens.g.dart`), Material theme (Vazirmatn, line-height 1.7 for ps/fa), Pashto/Dari digits, Kabul-time Solar Hijri dates and AFN formatting identical to the website, shared widgets |
| `apps/customer` (`tolbazar_customer`) | Customer app (Phase 6): home, search, product, storefront, cart, wishlist, SMS sign-in, language switch; ps (default), fa, en |
| `apps/vendor`, `apps/driver` | Later phases |

## Generated files (do not edit)
- `packages/ui/lib/src/tokens.g.dart` from `design/tokens.json`: `node web/packages/tokens/scripts/build.mjs`
- `apps/customer/lib/l10n/app_{ps,fa,en}.arb` from `web/packages/i18n/messages/*.json`: `node web/packages/i18n/scripts/build-arb.mjs`

Both have `--check` modes that CI runs, so web and app wording and colours cannot drift apart.

## Run
```bash
cd mobile/apps/customer
flutter run --dart-define=API_URL=http://10.0.2.2:8000/api/v1    # Android emulator → dev API on the host
flutter run --dart-define=API_URL=https://api.tolbazar.com/api/v1 # production API
```
Debug builds may use plain HTTP only to `10.0.2.2` / `localhost`; release builds are HTTPS-only.
The API token and guest cart token are kept in the platform keystore (`flutter_secure_storage`).

## Test
```bash
(cd mobile/packages/ui && flutter analyze && flutter test)
(cd mobile/apps/customer && flutter analyze && flutter test)
```
The app's widget tests run the real app against a fake API that answers with the responses
recorded from the real backend (`web/packages/api-client/fixtures`), the same files the web
contract tests use.
