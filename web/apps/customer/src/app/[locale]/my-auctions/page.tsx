import { ApiError, type AuctionSummary, type AuctionTransaction, type MyAuctionBid } from '@tolbazar/api-client';
import { formatDate, pickMessages, type Locale, type Translator } from '@tolbazar/i18n';
import { EmptyState, StatusBadge, buttonClass } from '@tolbazar/ui';
import { Gavel } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { AuctionCard } from '@/components/AuctionCard';
import { AuctionTransactionActions } from '@/components/AuctionTransactionActions';
import { sessionApi } from '@/lib/api';
import { transactionTone } from '@/lib/auctions';
import { href, routeT } from '@/lib/locale';

const TABS = ['bids', 'watching', 'won', 'sold', 'selling'] as const;
type Tab = (typeof TABS)[number];
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('auctions.my.title'), robots: { index: false } };
}

export default async function MyAuctionsPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ tab?: string }> }) {
  const { locale, t } = await routeT(params);
  const requested = (await searchParams).tab;
  const tab: Tab = TABS.find((x) => x === requested) ?? 'bids';
  const { api, token } = await sessionApi(locale);
  const back = href.myAuctions(locale, tab);
  if (!token) redirect(href.signIn(locale, back));
  const guard = (e: unknown): never => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, back));
    throw e;
  };

  let body: React.ReactNode;
  if (tab === 'bids' || tab === 'watching' || tab === 'selling') {
    const rows: Array<AuctionSummary | MyAuctionBid> = await (tab === 'bids' ? api.myAuctionBids() : tab === 'watching' ? api.auctionWatchlist() : api.myAuctions()).catch(guard);
    body =
      rows.length === 0 ? (
        <EmptyState
          icon={<Gavel aria-hidden="true" className="size-8" />}
          title={t(`auctions.my.empty.${tab}`)}
          action={
            <Link href={tab === 'selling' ? href.sell(locale) : href.auctions(locale)} className={buttonClass('primary')}>
              {tab === 'selling' ? t('auctions.sell.cta') : t('auctions.title')}
            </Link>
          }
        />
      ) : (
        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
          {rows.map((a) => (
            <li key={a.uuid} className="flex">
              <AuctionCard
                auction={a}
                locale={locale}
                t={t}
                href={tab === 'selling' ? href.sellDraft(locale, a.uuid) : href.auction(locale, a.uuid)}
                footer={
                  tab === 'bids' && 'my_highest_bid' in a ? (
                    <span className="grid gap-1 text-xs">
                      <span>{t('auctions.my.highestBid', { amount: a.my_highest_bid.formatted })}</span>
                      {a.status === 'live' && !a.viewer?.is_leading ? <StatusBadge tone="danger">{t('auctions.my.outbid')}</StatusBadge> : null}
                    </span>
                  ) : null
                }
              />
            </li>
          ))}
        </ul>
      );
  } else {
    const rows = await api.auctionTransactions(tab === 'won' ? 'buyer' : 'seller').catch(guard);
    const messages = pickMessages(locale, ['auctions', 'error']);
    body =
      rows.length === 0 ? (
        <EmptyState icon={<Gavel aria-hidden="true" className="size-8" />} title={t(`auctions.my.empty.${tab}`)} />
      ) : (
        <ul className="grid gap-3">
          {rows.map((tx) => (
            <li key={tx.uuid}>
              <TransactionCard tx={tx} locale={locale} t={t}>
                <AuctionTransactionActions locale={locale} tx={tx} messages={messages} />
              </TransactionCard>
            </li>
          ))}
        </ul>
      );
  }

  return (
    <>
      <header className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-xl font-bold">{t('auctions.my.title')}</h1>
        <Link href={href.sell(locale)} className={buttonClass('primary', 'sm')}>
          {t('auctions.sell.cta')}
        </Link>
      </header>
      <nav aria-label={t('auctions.my.title')} className="flex gap-1 overflow-x-auto">
        {TABS.map((x) => (
          <Link
            key={x}
            href={href.myAuctions(locale, x)}
            aria-current={x === tab ? 'page' : undefined}
            className="inline-flex min-h-11 shrink-0 items-center rounded-pill px-4 text-sm font-medium text-text-muted-strong hover:bg-primary-soft aria-[current=page]:bg-primary-dark aria-[current=page]:text-on-primary"
          >
            {t(`auctions.my.tabs.${x}`)}
          </Link>
        ))}
      </nav>
      {body}
    </>
  );
}

function TransactionCard({ tx, locale, t, children }: { tx: AuctionTransaction; locale: Locale; t: Translator; children: React.ReactNode }) {
  const dateTime = { dateStyle: 'medium', timeStyle: 'short' } as const;
  const seller = tx.role === 'seller';
  return (
    <article data-testid="auction-transaction" className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-md font-bold">
          <Link href={href.auction(locale, tx.auction.uuid)} className="hover:underline">
            {tx.auction.title}
          </Link>
        </h2>
        <StatusBadge tone={transactionTone(tx.status)}>{t(`auctions.tx.status.${tx.status}`)}</StatusBadge>
      </div>
      <p className="text-lg font-bold">{tx.price.formatted}</p>
      {tx.status === 'awaiting_fulfillment' ? (
        <div className="grid gap-1 rounded-md bg-primary-soft p-3 text-sm">
          <p className="font-medium">{t(seller ? 'auctions.tx.receiveCash' : 'auctions.tx.payCash', { amount: tx.price.formatted })}</p>
          {!tx.handed_over_at ? <p>{t('auctions.tx.payBy', { date: formatDate(tx.payment_due_at, locale, dateTime) })}</p> : null}
          {tx.counterparty ? (
            <p>
              {seller ? t('auctions.tx.buyer') : t('auctions.seller')}: {tx.counterparty.name}{' '}
              <a href={`tel:${tx.counterparty.phone}`} className="text-primary-dark underline">
                <bdi dir="ltr">{tx.counterparty.phone}</bdi>
              </a>
            </p>
          ) : null}
        </div>
      ) : null}
      {tx.handed_over_at ? (
        <p className="text-sm text-text-muted-strong">
          {t('auctions.tx.handedOverOn', { date: formatDate(tx.handed_over_at, locale, dateTime) })}
          {tx.fulfillment_method ? ` · ${t(tx.fulfillment_method === 'pickup' ? 'auctions.pickup' : 'auctions.sellerDelivery')}` : null}
        </p>
      ) : null}
      {tx.completed_at ? <p className="text-sm text-text-muted-strong">{t('auctions.tx.completedOn', { date: formatDate(tx.completed_at, locale, dateTime) })}</p> : null}
      {tx.dispute ? (
        <p className="text-sm">
          {tx.dispute.status === 'open' ? t('auctions.tx.disputeOpen') : t('auctions.tx.resolution', { text: tx.dispute.resolution ?? '' })}
        </p>
      ) : null}
      {/* Nothing to pay (a 0% rule): no trip to a TolBazar office. */}
      {seller && tx.commission && tx.commission.amount.amount > 0 ? (
        <p className="text-xs text-text-muted-strong">
          {t('auctions.tx.commission', { amount: tx.commission.amount.formatted })} · {t('auctions.tx.commissionHint')}
        </p>
      ) : null}
      {children}
    </article>
  );
}
