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

/** Message for an API problem code: admin-specific, then shared, then the generic message. */
export function problemMessage(t: Translator, code: string | undefined): string {
  if (code) {
    for (const key of [`admin.error.${code}`, `error.${code}`]) {
      const text = t(key as MessageKey);
      if (text !== key) return text;
    }
  }
  return t('error.generic');
}

export function query(params: Record<string, string | number | undefined | null>): string {
  const sp = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) if (v !== undefined && v !== null && v !== '') sp.set(k, String(v));
  const s = sp.toString();
  return s ? `?${s}` : '';
}

export const href = {
  dashboard: (l: Locale) => `/${l}`,
  signIn: (l: Locale, expired = false) => `/${l}/signin${expired ? '?expired=1' : ''}`,
  reports: (l: Locale, q: Record<string, string | undefined> = {}) => `/${l}/reports${query(q)}`,
  salesCsv: (l: Locale, from: string, to: string) => `/export/sales${query({ from, to, locale: l })}`,
  users: (l: Locale, q: Record<string, string | undefined> = {}) => `/${l}/users${query(q)}`,
  user: (l: Locale, uuid: string) => `/${l}/users/${uuid}`,
  orders: (l: Locale, q: Record<string, string | undefined> = {}) => `/${l}/orders${query(q)}`,
  order: (l: Locale, uuid: string) => `/${l}/orders/${uuid}`,
  audit: (l: Locale, q: Record<string, string | undefined> = {}) => `/${l}/audit${query(q)}`,
  area: (l: Locale, area: string, q: Record<string, string | undefined> = {}) => `/${l}/q/${area}${query(q)}`,
  documents: (l: Locale, kind: 'business' | 'driver', uuid: string) => `/${l}/documents/${kind}/${uuid}`,
  /** Opens through the admin app (the browser never holds the API token). */
  documentFile: (kind: 'business' | 'driver', owner: string, doc: string) => `/files/${kind}/${owner}/${doc}`,
  wallet: (l: Locale, customer?: string) => `/${l}/stars/wallet${query({ customer })}`,
};
