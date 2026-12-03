import { describe, expect, it } from 'vitest';
import {
  catalogs,
  createTranslator,
  dir,
  formatDate,
  formatMoney,
  locales,
  negotiate,
  pickMessages,
} from '../src/index';
import { createTranslator as fromSubset } from '../src/core';
import { boundaryMessages } from '../src/boundary';

type Tree = { [k: string]: string | Tree };
function flatten(tree: Tree, prefix = ''): Record<string, string> {
  return Object.entries(tree).reduce<Record<string, string>>((acc, [k, v]) => {
    const key = prefix ? `${prefix}.${k}` : k;
    return typeof v === 'string' ? { ...acc, [key]: v } : { ...acc, ...flatten(v, key) };
  }, {});
}
const flat = Object.fromEntries(locales.map((l) => [l, flatten(catalogs[l] as unknown as Tree)]));
const placeholders = (s: string) => [...s.matchAll(/\{(\w+)\}/g)].map((m) => m[1]).sort();

describe('message catalogs', () => {
  it.each(['ps', 'fa'] as const)('%s has exactly the English keys', (locale) => {
    expect(Object.keys(flat[locale]!).sort()).toEqual(Object.keys(flat.en!).sort());
  });

  it.each(['ps', 'fa'] as const)('%s keeps every placeholder and has no empty strings', (locale) => {
    for (const [key, en] of Object.entries(flat.en!)) {
      const text = flat[locale]![key]!;
      expect(text.trim(), key).not.toBe('');
      expect(placeholders(text), key).toEqual(placeholders(en));
    }
  });

  it.each(locales)('%s error-boundary strings match the catalog', (locale) => {
    const c = catalogs[locale];
    expect(boundaryMessages[locale]).toEqual({ title: c.error.title, hint: c.error.generic, retry: c.common.retry });
  });

  it('keeps Pashto letters in the Pashto catalog (guards against a Dari copy)', () => {
    expect(Object.values(flat.ps!).join(' ')).toMatch(/[ټډړږښګڼېۍ]/);
  });
});

describe('translator', () => {
  it('interpolates, pluralises and localises digits', () => {
    const en = createTranslator('en');
    expect(en('cart.items', { count: 1 })).toBe('1 item');
    expect(en('cart.items', { count: 3 })).toBe('3 items');
    expect(en('search.resultsFor', { query: 'tea' })).toBe('Results for “tea”');
    expect(createTranslator('ps')('cart.items', { count: 12 })).toBe('۱۲ توکي');
    expect(createTranslator('fa')('common.pageOf', { page: 2, pages: 5 })).toBe('صفحه ۲ از ۵');
  });

  it('translates from a message subset without bundling catalogs', () => {
    const t = fromSubset('fa', pickMessages('fa', ['cart']));
    expect(t('cart.issue.INSUFFICIENT_STOCK', { available: 3 })).toBe('فقط ۳ عدد باقی مانده');
    expect(t('nav.home')).toBe('nav.home'); // not in the subset, no fallback given
  });

  it('maps locales to direction and negotiates Accept-Language', () => {
    expect([dir('ps'), dir('fa'), dir('en')]).toEqual(['rtl', 'rtl', 'ltr']);
    expect(negotiate('en-US,en;q=0.9')).toBe('en');
    expect(negotiate('prs-AF, en;q=0.5')).toBe('fa');
    expect(negotiate('de, fa;q=0.4, en;q=0.8')).toBe('en');
    expect(negotiate(undefined)).toBe('ps');
    expect(negotiate('de')).toBe('ps');
  });
});

describe('formatting', () => {
  it('shows dates in Kabul time, Solar Hijri for ps/fa', () => {
    // 20:30 UTC is 01:00 the next day in Kabul (UTC+4:30).
    expect(formatDate('2026-12-03T20:30:00Z', 'en', { dateStyle: 'medium' })).toBe('Dec 4, 2026');
    expect(formatDate('2026-12-03T20:30:00Z', 'fa', { year: 'numeric', month: 'numeric', day: 'numeric' })).toBe(
      '۱۴۰۵/۹/۱۳',
    );
  });

  it('never shows the Latin era marker ICU adds to Pashto dates (same output as the Flutter app)', () => {
    expect(formatDate('2026-12-03T10:00:00Z', 'ps')).toBe('۱۴۰۵ لیندۍ ۱۲');
    expect(formatDate('2026-12-03T10:00:00Z', 'fa')).toBe('۱۲ قوس ۱۴۰۵');
    expect(formatDate('2026-12-03T10:00:00Z', 'en')).toBe('Dec 3, 2026');
  });

  it('formats AFN from integer minor units, hiding zero puls', () => {
    expect(formatMoney(1250000, 'AFN', 'en')).toBe('AFN\u00a012,500');
    expect(formatMoney(1250050, 'AFN', 'en')).toBe('AFN\u00a012,500.50');
    expect(formatMoney(7600, 'AFN', 'fa')).toBe('؋\u00a0۷۶');
    expect(() => formatMoney(1.5, 'AFN', 'en')).toThrow(RangeError);
  });
});
