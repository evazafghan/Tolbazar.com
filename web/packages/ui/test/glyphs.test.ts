import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import * as fontkit from 'fontkit';
import { describe, expect, it } from 'vitest';

// DESIGN_SYSTEM.md §6: Pashto glyph coverage must be verified before Phase 6 sign-off.
const require = createRequire(import.meta.url);
const dir = resolve(dirname(require.resolve('@fontsource-variable/vazirmatn/package.json')), 'files');
const open = (file: string) => fontkit.openSync(file) as fontkit.Font;
const arabic = open(resolve(dir, 'vazirmatn-arabic-wght-normal.woff2'));
const latin = open(resolve(dir, 'vazirmatn-latin-wght-normal.woff2'));
const afghani = [400, 700].map((w) => open(resolve(__dirname, `../fonts/afghani-sign-${w}.woff2`)));
const missingIn = (font: fontkit.Font, chars: string) =>
  [...chars].filter((ch) => !font.hasGlyphForCodePoint(ch.codePointAt(0)!)).map((c) => `U+${c.codePointAt(0)!.toString(16).toUpperCase()} ${c}`);

const pashto = 'ټډړږښګڼېۍئځڅ';
const dari = 'پچژگکیی';
const digits = '۰۱۲۳۴۵۶۷۸۹';
const punctuation = '٬٫،؛؟';

describe('Arabic-script font stack (Vazirmatn + Afghani sign subset)', () => {
  it.each([
    ['Pashto letters', pashto],
    ['Dari letters', dari],
    ['Eastern Arabic digits', digits],
    ['Arabic punctuation and separators', punctuation],
  ])('Vazirmatn arabic subset covers %s', (_, chars) => {
    expect(missingIn(arabic, chars)).toEqual([]);
  });

  it('gets « » from the Vazirmatn latin subset', () => {
    expect(missingIn(latin, '«»')).toEqual([]);
  });

  it('gets the Afghani sign ؋ from the bundled subset, because Vazirmatn lacks it', () => {
    expect(missingIn(arabic, '؋')).toEqual(['U+60B ؋']);
    for (const f of afghani) expect(missingIn(f, '؋')).toEqual([]);
  });
});
