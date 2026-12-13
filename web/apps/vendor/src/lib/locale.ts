import { createTranslator, isLocale, type Locale, type MessageKey, type Translator } from '@tolbazar/i18n';
import { notFound } from 'next/navigation';

export type { Locale };

export async function routeLocale(params: Promise<{ locale: string }>): Promise<Locale> {
  const { locale } = await params;
  if (!isLocale(locale)) notFound();
  return locale;
}

export async function routeT(params: Promise<{ locale: string }>) {
  const locale = await routeLocale(params);
  return { locale, t: createTranslator(locale) };
}

/** Label for an open-ended value (a status, a role…): `prefix.value` if translated, else the raw value. */
export function label(t: Translator, prefix: string, value: string | null | undefined): string {
  if (!value) return '';
  const key = `${prefix}.${value}`;
  const text = t(key as MessageKey);
  return text === key ? value : text;
}

/**
 * Message for an API problem: vendor-specific text, then shared text, then the API's own localized title (for
 * client errors only: a server error's title says nothing useful), then the generic message.
 */
export function problemMessage(t: Translator, code: string | undefined, problem?: { status?: number; title?: string }): string {
  if (code) {
    for (const key of [`vendor.error.${code}`, `error.${code}`]) {
      const text = t(key as MessageKey);
      if (text !== key) return text;
    }
  }
  if (problem?.title && problem.status !== undefined && problem.status >= 400 && problem.status < 500) return problem.title;
  return t('error.generic');
}

export function query(params: Record<string, string | number | undefined | null>): string {
  const sp = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) if (v !== undefined && v !== null && v !== '') sp.set(k, String(v));
  const s = sp.toString();
  return s ? `?${s}` : '';
}

/** Every page lives under /{locale}; a business's pages under /{locale}/b/{business} (VENDOR_WEB.md §2.2). */
export const href = {
  start: (l: Locale) => `/${l}`,
  signIn: (l: Locale, expired = false) => `/${l}/signin${expired ? '?expired=1' : ''}`,
  apply: (l: Locale) => `/${l}/apply`,
  account: (l: Locale) => `/${l}/account`,
  business: (l: Locale, b: string) => `/${l}/b/${b}`,
  details: (l: Locale, b: string) => `/${l}/b/${b}/business`,
  /** Opens through the vendor site (the browser never holds the API token). */
  documentFile: (b: string, doc: string) => `/files/${b}/${doc}`,
};
