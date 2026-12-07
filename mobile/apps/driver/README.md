# TolBazar Driver app

For TolBazar's own (platform) drivers and for drivers of a store. One app, two kinds of courier
(DELIVERY_ENGINE.md): platform drivers go online, receive offers and see earnings; store drivers
see only the jobs their store gives them.

```bash
flutter run --dart-define=API_URL=https://api.tolbazar.com/api/v1
flutter test
```

Texts come from `web/packages/i18n/messages` (`driver.*`, shared `auth.*`, `error.*`, `common.*`)
through `web/packages/i18n/scripts/build-arb.mjs`; do not edit the `.arb` files by hand.
Maps use OpenStreetMap tiles; tests run without tiles.
