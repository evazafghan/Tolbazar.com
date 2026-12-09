import { ApiError } from '@tolbazar/api-client';
import { createTranslator, formatDate, pickMessages, type Locale } from '@tolbazar/i18n';
import { PriceText, ProductImage, StatusBadge } from '@tolbazar/ui';
import { Store } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { cache } from 'react';
import { AddToCart } from '@/components/AddToCart';
import { ContactStore } from '@/components/ContactStore';
import { VerticalDetailsCard } from '@/components/VerticalDetailsCard';
import { WishlistButton } from '@/components/WishlistButton';
import { catalogApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { alternates } from '@/lib/seo';

type Params = Promise<{ locale: string; uuid: string }>;

export const revalidate = 60;
export function generateStaticParams() {
  return [];
}

const load = cache(async (locale: Locale, uuid: string) => {
  if (!/^[0-9a-f-]{36}$/i.test(uuid)) notFound();
  try {
    return await catalogApi(locale).product(uuid);
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  }
});

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { locale } = await routeT(params);
  const { uuid } = await params;
  const p = await load(locale, uuid);
  const img = p.images[0]?.urls.md.webp;
  return {
    title: p.name ?? undefined,
    description: p.description?.slice(0, 160) ?? undefined,
    alternates: alternates(locale, `/p/${uuid}`),
    openGraph: img ? { images: [{ url: img, width: 800, height: 800 }] } : undefined,
  };
}

function errorLabels(t: ReturnType<typeof createTranslator>) {
  const codes = ['OFFER_UNAVAILABLE', 'INSUFFICIENT_STOCK', 'QUANTITY_LIMIT', 'CART_FULL', 'RATE_LIMITED'] as const;
  return Object.fromEntries(codes.map((c) => [c, t(`error.${c}`)]));
}

export default async function ProductPage({ params }: { params: Params }) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  const p = await load(locale, uuid);
  const [best, ...others] = p.offers;
  const labels = { add: t('product.addToCart'), added: t('product.added'), outOfStock: t('product.outOfStock'), errors: errorLabels(t), generic: t('error.generic') };
  const contact = p.enquiry_only ? pickMessages(locale, ['vertical', 'error']) : null;
  const wish = { save: t('product.save'), saved: t('product.saved'), remove: t('wishlist.remove') };

  return (
    <article className="grid gap-6 md:grid-cols-2">
      <nav aria-label={t('nav.categories')} className="text-sm text-text-muted-strong md:col-span-2">
        <ol className="flex flex-wrap gap-1">
          {p.breadcrumb.map((b, i) => (
            <li key={b.slug} className="flex gap-1">
              {i > 0 ? <span aria-hidden="true">/</span> : null}
              <Link href={href.category(locale, b.slug)} className="hover:underline">
                {b.name}
              </Link>
            </li>
          ))}
        </ol>
      </nav>

      <div className="grid gap-2">
        <ProductImage image={p.images[0]?.urls ?? null} alt={p.images[0]?.alt ?? p.name ?? ''} sizes="(min-width: 768px) 50vw, 18rem" priority placeholderLabel={t('common.demoImage')} className="mx-auto max-w-72 rounded-lg md:max-w-none" />
        {p.images.length > 1 ? (
          <ul className="grid grid-cols-5 gap-2">
            {p.images.slice(1, 6).map((img) => (
              <li key={img.uuid}>
                <ProductImage image={img.urls} alt={img.alt ?? ''} sizes="20vw" placeholderLabel={t('common.demoImage')} />
              </li>
            ))}
          </ul>
        ) : null}
      </div>

      <div className="grid content-start gap-4">
        <div className="grid gap-1">
          {p.brand ? <p className="text-sm text-text-muted-strong">{p.brand}</p> : null}
          <h1 className="text-2xl font-bold">{p.name}</h1>
          <p className="text-sm">{t(`product.condition.${p.condition}`)}</p>
        </div>

        {best ? (
          <section aria-label={t('product.soldBy', { store: best.store.name ?? '' })} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
            <PriceText size="lg" current={best.price.current} compareAt={best.price.compare_at} discountLabel={(percent) => t('product.discount', { percent })} />
            {best.price.compare_at && best.price.discount_ends_at ? (
              <p data-testid="sale-ends" className="text-sm text-text-muted-strong">{t('product.saleEnds', { date: formatDate(best.price.discount_ends_at, locale) })}</p>
            ) : null}
            <p className="flex items-center gap-2 text-sm">
              <Store aria-hidden="true" className="size-4" />
              <Link href={href.store(locale, best.store.slug)} className="font-medium text-primary-dark hover:underline">
                {t('product.soldBy', { store: best.store.name ?? '' })}
              </Link>
            </p>
            {contact ? null : !best.in_stock ? (
              <StatusBadge tone="danger">{t('product.outOfStock')}</StatusBadge>
            ) : best.low_stock ? (
              <StatusBadge tone="pending">{t('product.lowStock')}</StatusBadge>
            ) : (
              <StatusBadge tone="success">{t('product.inStock')}</StatusBadge>
            )}
            {best.max_per_order ? <p className="text-sm text-text-muted-strong">{t('product.maxPerOrder', { max: best.max_per_order })}</p> : null}
            {contact ? (
              <ContactStore locale={locale} product={p.uuid} messages={contact} />
            ) : (
              <AddToCart locale={locale} offer={best.offer_uuid} inStock={best.in_stock} labels={labels} />
            )}
            <WishlistButton locale={locale} offer={best.offer_uuid} labels={wish} />
          </section>
        ) : (
          <StatusBadge tone="danger">{t('product.outOfStock')}</StatusBadge>
        )}

        {others.length ? (
          <section aria-labelledby="h-offers" className="grid gap-2">
            <h2 id="h-offers" className="text-md font-bold">
              {t('product.offers', { count: p.offers.length })}
            </h2>
            <ul className="grid gap-2">
              {others.map((o) => (
                <li key={o.offer_uuid} className="grid gap-2 rounded-lg bg-surface p-3 shadow-card sm:grid-cols-[1fr_auto] sm:items-center">
                  <div className="grid gap-1">
                    <Link href={href.store(locale, o.store.slug)} className="text-sm font-medium text-primary-dark hover:underline">
                      {o.store.name}
                    </Link>
                    <PriceText current={o.price.current} compareAt={o.price.compare_at} discountLabel={(percent) => t('product.discount', { percent })} />
                  </div>
                  {contact ? null : <AddToCart locale={locale} offer={o.offer_uuid} inStock={o.in_stock} labels={labels} />}
                </li>
              ))}
            </ul>
          </section>
        ) : null}

        {p.details ? <VerticalDetailsCard details={p.details} locale={locale} t={t} /> : null}

        {p.description ? (
          <section aria-labelledby="h-desc" className="grid gap-1">
            <h2 id="h-desc" className="text-md font-bold">
              {t('product.description')}
            </h2>
            <p className="whitespace-pre-line text-sm">{p.description}</p>
          </section>
        ) : null}
      </div>
    </article>
  );
}
