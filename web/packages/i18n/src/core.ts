/**
 * Catalog-free i18n core: safe to import from client components (no message JSON is bundled).
 * Server code passes the messages it needs; see `@tolbazar/i18n` for the full catalogs.
 */
import type en from '../messages/en.json';

export const locales = ['ps', 'fa', 'en'] as const;
export type Locale = (typeof locales)[number];
export const defaultLocale: Locale = 'ps';

/** BCP 47 tags sent to the API (`Accept-Language`) and used in `<html lang>`. */
export const localeTags: Record<Locale, string> = { ps: 'ps-AF', fa: 'fa-AF', en: 'en' };
/** Formatting tags: Solar Hijri calendar and Eastern Arabic digits for ps/fa. */
const formatTags: Record<Locale, string> = {
  ps: 'ps-AF-u-ca-persian-nu-arabext',
  fa: 'fa-AF-u-ca-persian-nu-arabext',
  en: 'en-u-ca-gregory-nu-latn',
};
export const TIME_ZONE = 'Asia/Kabul';

export type Messages = typeof en;

export function isLocale(value: unknown): value is Locale {
  return typeof value === 'string' && (locales as readonly string[]).includes(value);
}

export function dir(locale: Locale): 'rtl' | 'ltr' {
  return locale === 'en' ? 'ltr' : 'rtl';
}

/** Arabic-script locales use the 1.7 line height (DESIGN_SYSTEM.md §6). */
export function isArabicScript(locale: Locale): boolean {
  return locale !== 'en';
}

/** Picks the best supported locale from an Accept-Language header. */
export function negotiate(acceptLanguage: string | null | undefined): Locale {
  if (!acceptLanguage) return defaultLocale;
  const ranked = acceptLanguage
    .split(',')
    .map((part) => {
      const [tag = '', ...params] = part.trim().split(';');
      const q = params.find((p) => p.trim().startsWith('q='));
      return { lang: tag.toLowerCase().split('-')[0] ?? '', q: q ? Number(q.split('=')[1]) : 1 };
    })
    .filter((x) => x.lang && !Number.isNaN(x.q))
    .sort((a, b) => b.q - a.q);
  for (const { lang } of ranked) {
    if (isLocale(lang)) return lang;
    if (lang === 'prs') return 'fa'; // Dari
  }
  return defaultLocale;
}

type Leaf = string | { one: string; other: string };
type Join<P extends string, K extends string> = P extends '' ? K : `${P}.${K}`;
type Paths<T, P extends string = ''> = {
  [K in keyof T & string]: T[K] extends Leaf ? Join<P, K> : Paths<T[K], Join<P, K>>;
}[keyof T & string];
/** Every translatable key, e.g. `cart.items` or `product.condition.new`. */
export type MessageKey = Paths<Messages>;
export type Vars = Record<string, string | number>;
export type Translator = ((key: MessageKey, vars?: Vars) => string) & { locale: Locale };

function lookup(messages: unknown, key: string): Leaf | undefined {
  let node: unknown = messages;
  for (const part of key.split('.')) {
    if (node === null || typeof node !== 'object') return undefined;
    node = (node as Record<string, unknown>)[part];
  }
  if (typeof node === 'string') return node;
  if (node && typeof node === 'object' && 'other' in node) return node as Leaf;
  return undefined;
}

/**
 * `messages` may be a subset (e.g. only `cart`); missing keys fall back to `fallback`
 * (English on the server) and finally to the key itself.
 */
export function createTranslator(locale: Locale, messages: unknown, fallback?: unknown): Translator {
  const plural = new Intl.PluralRules(localeTags[locale]);
  const num = new Intl.NumberFormat(formatTags[locale]);
  const t = (key: MessageKey, vars: Vars = {}): string => {
    // Missing keys fall back to English, then to the key itself; tests keep catalogs complete.
    const entry = lookup(messages, key) ?? (fallback ? lookup(fallback, key) : undefined) ?? key;
    let text: string;
    if (typeof entry === 'string') {
      text = entry;
    } else {
      const count = Number(vars.count ?? 0);
      text = plural.select(count) === 'one' ? entry.one : entry.other;
    }
    return text.replace(/\{(\w+)\}/g, (m, name: string) => {
      const v = vars[name];
      if (v === undefined) return m;
      return typeof v === 'number' ? num.format(v) : v;
    });
  };
  return Object.assign(t, { locale });
}

export function formatNumber(value: number, locale: Locale): string {
  return new Intl.NumberFormat(formatTags[locale]).format(value);
}

/** Dates are stored in UTC and shown in Kabul time; Solar Hijri for ps/fa. */
export function formatDate(
  iso: string | Date,
  locale: Locale,
  options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' },
): string {
  const parts = new Intl.DateTimeFormat(formatTags[locale], { timeZone: TIME_ZONE, ...options }).formatToParts(
    typeof iso === 'string' ? new Date(iso) : iso,
  );
  // ICU's Pashto Solar Hijri pattern adds a Latin era marker ("AP"); nobody writes it.
  return parts
    .filter((p) => p.type !== 'era')
    .map((p) => p.value)
    .join('')
    .replace(/\s{2,}/g, ' ')
    .trim();
}

/**
 * Formats an amount in minor units (AFN has 100 puls). Puls are hidden unless non-zero
 * (DESIGN_SYSTEM.md §6). Integer arithmetic only: no float money.
 */
export function formatMoney(minor: number, currency: string, locale: Locale): string {
  if (!Number.isSafeInteger(minor)) throw new RangeError('money must be an integer amount of minor units');
  const fraction = Math.abs(minor % 100);
  const major = (minor - (minor % 100)) / 100;
  const fmt = new Intl.NumberFormat(formatTags[locale], {
    style: 'currency',
    currency,
    minimumFractionDigits: fraction ? 2 : 0,
    maximumFractionDigits: fraction ? 2 : 0,
  });
  // Build from integer parts so no binary float rounding can occur.
  return fraction ? fmt.format(Number(`${major}.${String(fraction).padStart(2, '0')}`)) : fmt.format(major);
}
