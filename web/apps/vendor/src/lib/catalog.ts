import 'server-only';
import { ApiError, type VendorOffer, type VendorProduct } from '@tolbazar/api-client';
import type { Locale } from '@tolbazar/i18n';
import { notFound } from 'next/navigation';
import type { vendorApi } from './api';
import { pickText } from './locale';
import { optionsToText } from './text';

type Api = Awaited<ReturnType<typeof vendorApi>>;

/** Up to 500 of the business's products (5 pages), for names next to offers and the "sell a product" list. */
export async function allProducts(api: Api, business: string): Promise<VendorProduct[]> {
  const out: VendorProduct[] = [];
  let cursor: string | undefined;
  for (let i = 0; i < 5; i++) {
    const page = await api.products(business, { limit: 100, cursor });
    out.push(...page.data);
    if (!page.meta.next_cursor) break;
    cursor = page.meta.next_cursor;
  }
  return out;
}

/** Up to 500 of a store's offers, to leave out variants it already sells. */
export async function allOffers(api: Api, business: string, store: string): Promise<VendorOffer[]> {
  const out: VendorOffer[] = [];
  let cursor: string | undefined;
  for (let i = 0; i < 5; i++) {
    const page = await api.offers(business, store, { limit: 100, cursor });
    out.push(...page.data);
    if (!page.meta.next_cursor) break;
    cursor = page.meta.next_cursor;
  }
  return out;
}

/** "Name — SKU (color: black)" for a variant. */
export function variantLabel(p: VendorProduct | undefined, variantUuid: string | null, locale: Locale, fallback: string): string {
  if (!p) return fallback;
  const v = p.variants.find((x) => x.uuid === variantUuid);
  const name = pickText(p.name, locale) ?? p.slug;
  const extra = [v?.sku, v && Object.keys(v.attributes).length ? optionsToText(v.attributes) : null].filter(Boolean).join(' · ');
  return extra ? `${name} — ${extra}` : name;
}

/** Another business's record answers 404 from the API: show this site's 404 page (CLAUDE.md rule 8). */
export async function orNotFound<T>(p: Promise<T>): Promise<T> {
  try {
    return await p;
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  }
}
