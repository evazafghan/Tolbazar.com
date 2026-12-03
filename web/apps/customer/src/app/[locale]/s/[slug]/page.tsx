import { ApiError } from '@tolbazar/api-client';
import type { Locale } from '@tolbazar/i18n';
import { EmptyState } from '@tolbazar/ui';
import { Clock, MapPin, Store as StoreIcon } from 'lucide-react';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { cache } from 'react';
import { Pagination } from '@/components/Pagination';
import { ProductGrid } from '@/components/ProductGrid';
import { catalogApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { alternates } from '@/lib/seo';

type Params = Promise<{ locale: string; slug: string }>;
type SP = Promise<Record<string, string | string[] | undefined>>;


const load = cache(async (locale: Locale, slug: string) => {
  try {
    return await catalogApi(locale).store(slug);
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  }
});

/** Reads the query string or the visitor's session, so it renders per request (API data is still cached). */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { locale } = await routeT(params);
  const { slug } = await params;
  const s = await load(locale, slug);
  return { title: s.name ?? undefined, description: s.description ?? undefined, alternates: alternates(locale, `/s/${slug}`) };
}

export default async function StorePage({ params, searchParams }: { params: Params; searchParams: SP }) {
  const { locale, t } = await routeT(params);
  const { slug } = await params;
  const pageParam = (await searchParams).page;
  const page = Math.min(200, Math.max(1, Number.parseInt(Array.isArray(pageParam) ? pageParam[0]! : (pageParam ?? '1'), 10) || 1));
  const store = await load(locale, slug);
  const products = await catalogApi(locale).storeProducts(slug, { page, per_page: 20 }).catch(() => null);
  const methods = { pickup: t('store.pickup'), platform_delivery: t('store.platformDelivery'), vendor_delivery: t('store.vendorDelivery') };

  return (
    <>
      <section className="grid gap-3 rounded-xl bg-surface p-4 shadow-card">
        <div className="flex items-center gap-3">
          <span className="grid size-14 shrink-0 place-items-center rounded-pill bg-primary-soft text-primary-dark">
            <StoreIcon aria-hidden="true" className="size-7" />
          </span>
          <div className="grid">
            <h1 className="text-xl font-bold">{store.name}</h1>
            {store.province ? (
              <p className="flex items-center gap-1 text-sm text-text-muted-strong">
                <MapPin aria-hidden="true" className="size-4" />
                {store.province.name}
                {store.address_text ? ` · ${store.address_text}` : ''}
              </p>
            ) : null}
          </div>
        </div>
        {store.description ? <p className="text-sm">{store.description}</p> : null}
        <ul className="flex flex-wrap gap-2 text-sm">
          {store.fulfillment_methods.map((m) => (
            <li key={m} className="rounded-pill bg-primary-soft px-3 py-1 text-text">
              {methods[m]}
            </li>
          ))}
          {store.prep_time_minutes ? (
            <li className="flex items-center gap-1 rounded-pill bg-primary-soft px-3 py-1 text-text">
              <Clock aria-hidden="true" className="size-4" />
              {t('store.prepTime', { minutes: store.prep_time_minutes })}
            </li>
          ) : null}
          {store.min_order && store.min_order.amount > 0 ? (
            <li className="rounded-pill bg-primary-soft px-3 py-1 text-text">{t('store.minOrder', { amount: store.min_order.formatted })}</li>
          ) : null}
        </ul>
      </section>

      <section aria-labelledby="h-products" className="grid gap-3">
        <h2 id="h-products" className="text-lg font-bold">
          {t('store.products')}
        </h2>
        {products && products.data.length ? (
          <>
            <ProductGrid listings={products.data} locale={locale} t={t} />
            <Pagination page={products.meta.page} total={products.meta.total} perPage={products.meta.per_page} t={t} hrefFor={(p) => `${href.store(locale, slug)}?page=${p}`} />
          </>
        ) : (
          <EmptyState title={t('store.noProducts')} />
        )}
      </section>
    </>
  );
}
