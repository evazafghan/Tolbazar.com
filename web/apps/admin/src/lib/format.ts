import { formatDate, formatMoney, formatNumber, type Locale } from '@tolbazar/i18n';

export interface MoneyValue {
  amount: number;
  currency: string;
}

export const money = (m: MoneyValue | null | undefined, locale: Locale) => (m ? formatMoney(m.amount, m.currency, locale) : '—');
export const num = (n: number | null | undefined, locale: Locale) => (n === null || n === undefined ? '—' : formatNumber(n, locale));
export const dateTime = (iso: string | null | undefined, locale: Locale) =>
  iso ? formatDate(iso, locale, { dateStyle: 'medium', timeStyle: 'short' }) : '—';
/** A calendar day from a report (YYYY-MM-DD, already in Kabul time): formatted at noon UTC so it cannot shift. */
export const day = (ymd: string, locale: Locale) => formatDate(`${ymd}T12:00:00Z`, locale, { day: 'numeric', month: 'short' });
/** Basis points as a percentage (150 → 1.5%). */
export const percentBps = (bps: number, locale: Locale) =>
  new Intl.NumberFormat(locale === 'en' ? 'en' : `${locale}-AF`, { style: 'percent', maximumFractionDigits: 2 }).format(bps / 10000);

/** Today and N-1 days before it as YYYY-MM-DD in Kabul time (report defaults). */
export function kabulRange(days: number, now = new Date()): { from: string; to: string } {
  const fmt = (d: Date) => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Kabul', year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
  const to = fmt(now);
  const from = fmt(new Date(now.getTime() - (days - 1) * 86_400_000));
  return { from, to };
}

export const isYmd = (v: string | undefined): v is string => !!v && /^\d{4}-\d{2}-\d{2}$/.test(v) && !Number.isNaN(Date.parse(v));
