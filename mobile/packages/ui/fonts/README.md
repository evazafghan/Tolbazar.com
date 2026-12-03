# Fonts

| File | Source | Licence |
|---|---|---|
| `Vazirmatn-Regular.ttf`, `Vazirmatn-Bold.ttf` | npm `vazirmatn@33.0.3` (`fonts/ttf/`), integrity sha512 checked against the registry | SIL OFL 1.1, `Vazirmatn-OFL.txt` |
| `AfghaniSign-400.ttf`, `AfghaniSign-700.ttf` | The web subsets (`web/packages/ui/fonts/afghani-sign-*.woff2`, Noto Sans Arabic) converted to TTF with fontTools; one glyph, U+060B ؋ | SIL OFL 1.1, `NotoSansArabic-OFL.txt` |

Vazirmatn has no Afghani sign, so the theme lists `TbAfghaniSign` as a fallback family on
every text style. English uses the platform font (Roboto / San Francisco) until an Inter TTF
is added (the web uses Inter; only web-font builds were available).
