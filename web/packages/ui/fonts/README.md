# Font assets

Vazirmatn (Arabic script) and Inter (Latin) come from the `@fontsource-variable/*` npm packages
(SIL OFL 1.1). Each web app copies them into `public/fonts` at build time (`scripts/copy-fonts.mjs`).

Vazirmatn has **no glyph for the Afghani sign ؋ (U+060B)**, which every AFN price shows.
`afghani-sign-{400,700}.woff2` (~0.8 KB each) contain only that glyph, subset from
Noto Sans Arabic (`@fontsource/noto-sans-arabic@5.2.8`, SIL OFL 1.1, see `NotoSansArabic-OFL.txt`).
They are declared under the same family name with `unicode-range: U+060B`, so the browser
downloads them only when ؋ is on the page.

Regenerate:

    pyftsubset noto-sans-arabic-arabic-400-normal.woff2 --unicodes=U+060B \
      --flavor=woff2 --layout-features='*' --output-file=afghani-sign-400.woff2

`test/glyphs.test.ts` checks Pashto, Dari, digits and the Afghani sign against these files.
