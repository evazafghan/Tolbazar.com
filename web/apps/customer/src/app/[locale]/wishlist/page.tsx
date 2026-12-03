import { ApiError } from '@tolbazar/api-client';
import { EmptyState, ProductCard, StatusBadge, buttonClass } from '@tolbazar/ui';
import { Heart } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { cardLabels } from '@/components/ProductGrid';
import { WishlistButton } from '@/components/WishlistButton';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

/** Reads the query string or the visitor's session, so it renders per request (API data is still cached). */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('wishlist.title'), robots: { index: false } };
}

export default async function WishlistPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const { api, token } = await sessionApi(locale);
  if (!token) {
    return (
      <>
        <h1 className="text-xl font-bold">{t('wishlist.title')}</h1>
        <EmptyState
          icon={<Heart aria-hidden="true" className="size-8" />}
          title={t('wishlist.signInPrompt')}
          action={
            <Link href={href.signIn(locale, href.wishlist(locale))} className={buttonClass('primary')}>
              {t('auth.signIn')}
            </Link>
          }
        />
      </>
    );
  }
  const items = await api.wishlist().catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, href.wishlist(locale)));
    throw e;
  });
  const labels = cardLabels(t);
  const wish = { save: t('product.save'), saved: t('product.saved'), remove: t('wishlist.remove') };
  return (
    <>
      <h1 className="text-xl font-bold">{t('wishlist.title')}</h1>
      {items.length === 0 ? (
        <EmptyState icon={<Heart aria-hidden="true" className="size-8" />} title={t('wishlist.empty')} />
      ) : (
        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          {items.map((i) => (
            <li key={i.offer_uuid} data-testid="wishlist-item" className="grid content-start gap-1">
              {i.listing ? (
                <ProductCard listing={i.listing} href={href.product(locale, i.listing.product.uuid)} labels={labels} Link={Link} />
              ) : (
                <div className="grid gap-2 rounded-lg bg-surface p-3 shadow-card">
                  <StatusBadge tone="neutral">{t('wishlist.unavailable')}</StatusBadge>
                </div>
              )}
              <WishlistButton locale={locale} offer={i.offer_uuid} initialSaved labels={wish} />
            </li>
          ))}
        </ul>
      )}
    </>
  );
}
