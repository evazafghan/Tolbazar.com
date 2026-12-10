import { ApiError } from '@tolbazar/api-client';
import { formatDate } from '@tolbazar/i18n';
import { EmptyState } from '@tolbazar/ui';
import { Gavel } from 'lucide-react';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { AuctionGrid } from '@/components/AuctionCard';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

type Params = Promise<{ locale: string; uuid: string }>;
export const dynamic = 'force-dynamic';
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

async function load(params: Params) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  if (!UUID.test(uuid)) notFound();
  const { api } = await sessionApi(locale);
  const [seller, live] = await Promise.all([api.seller(uuid), api.auctions({ seller: uuid })]).catch((e) => {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });
  return { locale, t, seller, live };
}

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { seller } = await load(params);
  return { title: seller.display_name };
}

export default async function SellerPage({ params }: { params: Params }) {
  const { locale, t, seller, live } = await load(params);
  return (
    <>
      <header className="grid gap-1 rounded-lg bg-surface p-4 shadow-card">
        <h1 className="text-xl font-bold">{seller.display_name}</h1>
        <p className="text-sm text-text-muted-strong">
          {[seller.province?.name, t('auctions.memberSince', { date: formatDate(seller.member_since, locale) })].filter(Boolean).join(' · ')}
        </p>
        <p className="text-sm">
          {t('auctions.liveCount', { count: seller.live_auctions ?? 0 })} · {t('auctions.salesCount', { count: seller.completed_sales ?? 0 })}
        </p>
        {seller.bio ? <p className="whitespace-pre-line text-sm">{seller.bio}</p> : null}
      </header>
      {live.data.length === 0 ? (
        <EmptyState icon={<Gavel aria-hidden="true" className="size-8" />} title={t('auctions.empty')} />
      ) : (
        <AuctionGrid auctions={live.data} locale={locale} t={t} hrefFor={(a) => href.auction(locale, a.uuid)} />
      )}
    </>
  );
}
