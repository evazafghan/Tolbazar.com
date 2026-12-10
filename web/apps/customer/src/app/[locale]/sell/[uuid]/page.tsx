import { ApiError } from '@tolbazar/api-client';
import { pickMessages } from '@tolbazar/i18n';
import { StatusBadge, buttonClass } from '@tolbazar/ui';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { DraftEditor } from '@/components/DraftEditor';
import { sessionApi } from '@/lib/api';
import { auctionTone } from '@/lib/auctions';
import { href, routeT } from '@/lib/locale';

export const dynamic = 'force-dynamic';
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('auctions.sell.title'), robots: { index: false } };
}

/** The seller's own auction (any status; another seller's is 404). */
export default async function SellDraftPage({ params }: { params: Promise<{ locale: string; uuid: string }> }) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  if (!UUID.test(uuid)) notFound();
  const back = href.sellDraft(locale, uuid);
  const { api, token } = await sessionApi(locale);
  if (!token) redirect(href.signIn(locale, back));
  const a = await api.myAuction(uuid).catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, back));
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });
  const isPublic = ['scheduled', 'live', 'won', 'unsold', 'cancelled'].includes(a.status);

  return (
    <>
      <header className="grid gap-2">
        <h1 className="text-xl font-bold">{a.title}</h1>
        <p className="flex flex-wrap items-center gap-3 text-sm text-text-muted-strong">
          <StatusBadge tone={auctionTone(a.status)}>{t(`auctions.status.${a.status}`)}</StatusBadge>
          <bdi dir="ltr">{a.number}</bdi>
          <span>
            {t('auctions.startingPrice')}: {a.starting_price.formatted}
          </span>
          {a.reserve.amount ? (
            <span>
              {t('auctions.sell.reservePrice')}: {a.reserve.amount.formatted}
            </span>
          ) : null}
        </p>
      </header>
      {a.status === 'draft' ? (
        <p role="status" className="rounded-lg border border-info bg-surface p-3 text-sm">
          {t('auctions.sell.draftSaved')}
        </p>
      ) : a.status === 'pending_review' ? (
        <p role="status" className="rounded-lg border border-pending bg-surface p-3 text-sm">
          {t('auctions.sell.inReview')}
        </p>
      ) : a.status === 'rejected' ? (
        <p role="alert" className="rounded-lg border border-danger bg-surface p-3 text-sm">
          {t('auctions.sell.rejected', { reason: a.rejection_reason ?? '' })}
        </p>
      ) : null}
      <DraftEditor locale={locale} auction={a} messages={pickMessages(locale, ['auctions', 'error'])} />
      <div className="flex flex-wrap gap-2">
        {isPublic ? (
          <Link href={href.auction(locale, a.uuid)} className={buttonClass('secondary', 'sm')}>
            {t('auctions.sell.viewPublic')}
          </Link>
        ) : null}
        <Link href={href.myAuctions(locale, 'selling')} className={buttonClass('ghost', 'sm')}>
          {t('auctions.my.title')}
        </Link>
      </div>
    </>
  );
}
