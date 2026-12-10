import { createTranslator, isLocale, locales, type Locale } from '@tolbazar/i18n';
import { notFound } from 'next/navigation';

export { locales, type Locale };

/** Validates the `[locale]` route segment (404 for anything else). */
export async function routeLocale(params: Promise<{ locale: string }>): Promise<Locale> {
  const { locale } = await params;
  if (!isLocale(locale)) notFound();
  return locale;
}

export async function routeT(params: Promise<{ locale: string }>) {
  const locale = await routeLocale(params);
  return { locale, t: createTranslator(locale) };
}

export const href = {
  home: (l: Locale) => `/${l}`,
  search: (l: Locale, query: Record<string, string | number | undefined> = {}) => {
    const sp = new URLSearchParams();
    for (const [k, v] of Object.entries(query)) if (v !== undefined && v !== '') sp.set(k, String(v));
    const s = sp.toString();
    return `/${l}/search${s ? `?${s}` : ''}`;
  },
  categories: (l: Locale) => `/${l}/categories`,
  category: (l: Locale, slug: string) => `/${l}/search?category=${encodeURIComponent(slug)}`,
  product: (l: Locale, uuid: string) => `/${l}/p/${uuid}`,
  store: (l: Locale, slug: string) => `/${l}/s/${encodeURIComponent(slug)}`,
  cart: (l: Locale) => `/${l}/cart`,
  wishlist: (l: Locale) => `/${l}/wishlist`,
  account: (l: Locale) => `/${l}/account`,
  checkout: (l: Locale) => `/${l}/checkout`,
  orders: (l: Locale) => `/${l}/orders`,
  order: (l: Locale, uuid: string, placed = false) => `/${l}/orders/${uuid}${placed ? '?placed=1' : ''}`,
  auctions: (l: Locale, query: Record<string, string | number | undefined> = {}) => {
    const sp = new URLSearchParams();
    for (const [k, v] of Object.entries(query)) if (v !== undefined && v !== '') sp.set(k, String(v));
    const s = sp.toString();
    return `/${l}/auctions${s ? `?${s}` : ''}`;
  },
  auction: (l: Locale, uuid: string) => `/${l}/auctions/${uuid}`,
  seller: (l: Locale, uuid: string) => `/${l}/sellers/${uuid}`,
  stars: (l: Locale, cursor?: string) => `/${l}/stars${cursor ? `?cursor=${encodeURIComponent(cursor)}` : ''}`,
  ratings: (l: Locale, cursor?: string) => `/${l}/ratings${cursor ? `?cursor=${encodeURIComponent(cursor)}` : ''}`,
  storeRatings: (l: Locale, slug: string, cursor?: string) =>
    `/${l}/s/${encodeURIComponent(slug)}${cursor ? `?ratings=${encodeURIComponent(cursor)}` : ''}#ratings`,
  myAuctions: (l: Locale, tab?: string) => `/${l}/my-auctions${tab ? `?tab=${tab}` : ''}`,
  sell: (l: Locale) => `/${l}/sell`,
  sellDraft: (l: Locale, uuid: string) => `/${l}/sell/${uuid}`,
  signIn: (l: Locale, next?: string) => `/${l}/signin${next ? `?next=${encodeURIComponent(next)}` : ''}`,
};

/** Only same-site, locale-prefixed paths are accepted as post-login redirects. */
export function safeNext(next: string | undefined | null, locale: Locale): string {
  if (next && /^\/(ps|fa|en)(\/[\w\-./?=&%]*)?$/.test(next) && !next.startsWith('//')) return next;
  return href.home(locale);
}
