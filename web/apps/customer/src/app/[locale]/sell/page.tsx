import { ApiError, type Category } from '@tolbazar/api-client';
import { pickMessages } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { redirect } from 'next/navigation';
import { AuctionForm, type CategoryOption } from '@/components/AuctionForm';
import { SellerProfileForm } from '@/components/SellerProfileForm';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('auctions.sell.title'), robots: { index: false } };
}

function flatten(nodes: Category[], depth = 0): CategoryOption[] {
  return nodes.flatMap((c) => [{ uuid: c.uuid, name: `${'— '.repeat(depth)}${c.name ?? c.slug}` }, ...flatten(c.children, depth + 1)]);
}

/** Selling: a seller profile first, then a new draft (photos and review on the draft's page). */
export default async function SellPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const { api, token } = await sessionApi(locale);
  if (!token) redirect(href.signIn(locale, href.sell(locale)));
  const profile = await api.sellerProfile().catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, href.sell(locale)));
    if (e instanceof ApiError && e.status === 404) return null;
    throw e;
  });
  const [provinces, categories] = await Promise.all([api.provinces(), api.categories()]);
  const messages = pickMessages(locale, ['auctions', 'error', 'product']);

  return (
    <>
      <h1 className="text-xl font-bold">{t('auctions.sell.title')}</h1>
      {profile?.status === 'suspended' ? (
        <p role="alert" className="rounded-lg border border-danger bg-surface p-4">
          {t('error.SELLER_SUSPENDED')}
        </p>
      ) : null}
      {profile && profile.status !== 'suspended' ? (
        <AuctionForm
          locale={locale}
          categories={flatten(categories)}
          provinces={provinces}
          defaultProvince={profile.province?.code ?? 'AF-KAB'}
          draftHref={href.sellDraft(locale, '__uuid__')}
          messages={messages}
        />
      ) : null}
      <SellerProfileForm locale={locale} provinces={provinces} profile={profile} messages={messages} />
    </>
  );
}
