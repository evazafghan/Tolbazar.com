'use client';

import type { AuctionBid, AuctionDetail } from '@tolbazar/api-client';
import { createTranslator, formatDate, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { StatusBadge, buttonClass } from '@tolbazar/ui';
import { Eye, EyeOff } from 'lucide-react';
import Link from 'next/link';
import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react';
import { bidderNumber, parseAfn } from '@/lib/auctions';
import { bffFetch, isBffError } from '@/lib/client';
import { Countdown } from './Countdown';

type Msgs = Pick<Messages, 'auctions' | 'error' | 'common'>;

const newKey = () => (crypto.randomUUID?.() ?? `${Date.now()}-${Math.random()}`).replace(/[^A-Za-z0-9_-]/g, '').padEnd(16, '0').slice(0, 64);

/**
 * Price, time left, the bid form and the bid history. While the auction is live it refreshes
 * about every 10 s (and right after a bid), so other people's bids and extensions show up.
 */
export function BidPanel({
  locale,
  initial,
  initialBids,
  signedIn,
  signInHref,
  wonHref,
  messages,
}: {
  locale: Locale;
  initial: AuctionDetail;
  initialBids: AuctionBid[];
  signedIn: boolean;
  signInHref: string;
  wonHref: string;
  messages: Msgs;
}) {
  const t = createTranslator(locale, messages);
  const [a, setA] = useState(initial);
  const [bids, setBids] = useState(initialBids);
  const [amount, setAmount] = useState('');
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState<{ tone: 'ok' | 'error'; text: string } | null>(null);
  const [watching, setWatching] = useState(initial.viewer?.watching ?? false);
  // One key per intended bid: a retry of the same amount reuses it (no double bid).
  const attempt = useRef<{ amount: number; key: string } | null>(null);

  const refresh = useCallback(async () => {
    try {
      const r = await bffFetch<{ data: { auction: AuctionDetail; bids: AuctionBid[] } }>(locale, `auctions/${a.uuid}`);
      setA(r.data.auction);
      setBids(r.data.bids);
    } catch {
      /* keep what we have; the next tick tries again */
    }
  }, [a.uuid, locale]);

  useEffect(() => {
    if (a.status !== 'live' && a.status !== 'scheduled') return;
    const id = window.setInterval(() => {
      if (document.visibilityState === 'visible') void refresh();
    }, 10_000);
    return () => window.clearInterval(id);
  }, [a.status, refresh]);

  const minimum = a.minimum_bid;
  const isSeller = a.viewer?.is_seller ?? false;

  async function bid(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const minor = parseAfn(amount || String((minimum?.amount ?? 0) / 100));
    if (minor === null) {
      setNotice({ tone: 'error', text: t('error.VALIDATION_FAILED') });
      return;
    }
    if (attempt.current?.amount !== minor) attempt.current = { amount: minor, key: newKey() };
    setBusy(true);
    setNotice(null);
    try {
      const r = await bffFetch<{ data: { auction: AuctionDetail } }>(locale, `auctions/${a.uuid}/bids`, {
        method: 'POST',
        body: JSON.stringify({ amount: minor, key: attempt.current.key }),
      });
      attempt.current = null;
      setA(r.data.auction);
      setAmount('');
      setNotice({ tone: 'ok', text: t('auctions.bidPlaced') });
      void refresh();
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      if (isBffError(err) && err.status < 500) attempt.current = null; // refused: a new bid gets a new key
      setNotice({ tone: 'error', text: code && code in messages.error ? t(`error.${code}` as never) : t('error.generic') });
      void refresh();
    } finally {
      setBusy(false);
    }
  }

  async function toggleWatch() {
    const next = !watching;
    setWatching(next);
    try {
      await bffFetch(locale, `auctions/${a.uuid}/watch`, { method: next ? 'PUT' : 'DELETE' });
    } catch {
      setWatching(!next);
    }
  }

  const price = a.current_price ?? a.starting_price;
  return (
    <section aria-labelledby="bid-panel" className="grid gap-4">
      <div className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
        <h2 id="bid-panel" className="sr-only">
          {t('auctions.placeBid')}
        </h2>
        <div className="flex flex-wrap items-end justify-between gap-2">
          <div className="grid">
            <span className="text-sm text-text-muted-strong">{a.current_price ? t('auctions.currentBid') : t('auctions.startingPrice')}</span>
            <span data-testid="auction-price" className="text-2xl font-bold">
              {price.formatted}
            </span>
          </div>
          <span className="text-sm text-text-muted-strong">{t('auctions.bids', { count: a.bid_count })}</span>
        </div>
        <p className="text-sm" aria-live="polite">
          {a.status === 'live' ? (
            <Countdown locale={locale} target={a.ends_at} mode="ends" messages={messages} onEnd={() => void refresh()} />
          ) : a.status === 'scheduled' ? (
            <Countdown locale={locale} target={a.starts_at} mode="starts" messages={messages} onEnd={() => void refresh()} />
          ) : (
            t('auctions.endedOn', { date: formatDate(a.ends_at, locale, { dateStyle: 'medium', timeStyle: 'short' }) })
          )}
        </p>
        {a.extensions_used > 0 && a.status === 'live' ? <p className="text-xs text-text-muted-strong">{t('auctions.extended')}</p> : null}
        {a.reserve.has_reserve ? (
          <StatusBadge tone={a.reserve.met ? 'success' : 'pending'}>{a.reserve.met ? t('auctions.reserveMet') : t('auctions.reserveNotMet')}</StatusBadge>
        ) : null}
        {a.viewer?.is_leading && a.status === 'live' ? <StatusBadge tone="success">{t('auctions.leading')}</StatusBadge> : null}
        {a.viewer?.has_bid && !a.viewer.is_leading && a.status === 'live' ? (
          <StatusBadge tone="danger">
            {t('auctions.my.outbid')}
          </StatusBadge>
        ) : null}

        {notice ? (
          <p role={notice.tone === 'error' ? 'alert' : 'status'} className={`text-sm ${notice.tone === 'error' ? 'text-danger' : 'text-success'}`}>
            {notice.text}
          </p>
        ) : null}

        {a.status === 'live' && !isSeller ? (
          signedIn ? (
            <form onSubmit={(e) => void bid(e)} className="grid gap-2">
              <label className="grid gap-1">
                <span className="text-sm font-medium">{t('auctions.yourBid')}</span>
                <input
                  name="amount"
                  inputMode="numeric"
                  autoComplete="off"
                  value={amount}
                  onChange={(e) => setAmount(e.target.value)}
                  placeholder={minimum ? formatNumber(minimum.amount / 100, locale) : ''}
                  dir="ltr"
                  className="min-h-11 rounded-md border border-border px-3 text-lg"
                />
                {minimum ? <span className="text-xs text-text-muted-strong">{t('auctions.minimumBid', { amount: minimum.formatted })}</span> : null}
              </label>
              <button type="submit" disabled={busy} className={buttonClass('primary', 'md')}>
                {t('auctions.placeBid')}
              </button>
            </form>
          ) : (
            <Link href={signInHref} className={buttonClass('primary', 'md')}>
              {t('auctions.signInToBid')}
            </Link>
          )
        ) : a.status === 'live' && isSeller ? (
          <p className="text-sm text-text-muted-strong">{t('auctions.yourAuction')}</p>
        ) : a.status === 'scheduled' ? (
          <p className="text-sm text-text-muted-strong">{t('auctions.notStarted')}</p>
        ) : a.status === 'won' && a.viewer?.is_leading ? (
          <div className="grid gap-2">
            <p className="font-bold text-success">{t('auctions.wonByYou')}</p>
            <Link href={wonHref} className={buttonClass('primary', 'md')}>
              {t('auctions.seeDeal')}
            </Link>
          </div>
        ) : (
          <p className="text-sm text-text-muted-strong">{t('auctions.closed')}</p>
        )}

        {signedIn && !isSeller ? (
          <button type="button" aria-pressed={watching} onClick={() => void toggleWatch()} className={buttonClass('ghost', 'sm', 'justify-self-start')}>
            {watching ? <EyeOff aria-hidden="true" className="size-4" /> : <Eye aria-hidden="true" className="size-4" />}
            {watching ? t('auctions.watching') : t('auctions.watch')}
          </button>
        ) : null}
        <p className="text-xs text-text-muted-strong">{t('auctions.cashOnly')}</p>
      </div>

      <div className="grid gap-2 rounded-lg bg-surface p-4 shadow-card">
        <h2 className="text-md font-bold">{t('auctions.history')}</h2>
        {bids.length === 0 ? (
          <p className="text-sm text-text-muted-strong">{t('auctions.noBids')}</p>
        ) : (
          <ol data-testid="bid-history" className="grid gap-1 text-sm">
            {bids.map((b) => (
              <li key={b.uuid} className="flex justify-between gap-3">
                <span className={b.is_you ? 'font-bold' : undefined}>
                  {b.is_you ? t('auctions.you') : t('auctions.bidderN', { n: formatNumber(bidderNumber(b.bidder), locale) })}
                </span>
                <span>{b.amount.formatted}</span>
                <span className="text-text-muted-strong">{formatDate(b.placed_at, locale, { timeStyle: 'short', dateStyle: 'short' })}</span>
              </li>
            ))}
          </ol>
        )}
      </div>
    </section>
  );
}
