import type { AuctionSummary } from '@tolbazar/api-client';
import { formatDate, pickMessages, type Locale, type Translator } from '@tolbazar/i18n';
import { ProductImage, StatusBadge } from '@tolbazar/ui';
import Link from 'next/link';
import type { ReactNode } from 'react';
import { auctionTone } from '@/lib/auctions';
import { Countdown } from './Countdown';

/** One auction in a grid: photo, title, current (or starting) price, bids and time left. */
export function AuctionCard({
  auction: a,
  locale,
  t,
  href,
  priority,
  footer,
}: {
  auction: AuctionSummary;
  locale: Locale;
  t: Translator;
  href: string;
  priority?: boolean;
  footer?: ReactNode;
}) {
  const image = a.images[0]?.urls ?? null;
  const title = a.title ?? '';
  const messages = pickMessages(locale, ['auctions']);
  return (
    <article data-testid="auction-card" className="relative flex flex-col gap-2 rounded-lg bg-surface p-2 shadow-card">
      <ProductImage image={image} alt={title} sizes="(min-width: 1024px) 220px, (min-width: 640px) 30vw, 45vw" priority={priority} placeholderLabel={t('common.demoImage')} />
      <h3 className="line-clamp-2 min-h-[2lh] text-sm font-medium">
        <Link href={href} className="after:absolute after:inset-0 after:content-['']">
          {title}
        </Link>
      </h3>
      <p className="text-xs text-text-muted-strong">{a.current_price ? t('auctions.currentBid') : t('auctions.startingPrice')}</p>
      <p className="text-md font-bold">{(a.current_price ?? a.starting_price).formatted}</p>
      <p className="flex flex-wrap items-center gap-x-2 text-xs text-text-muted-strong">
        <span>{t('auctions.bids', { count: a.bid_count })}</span>
        {a.status === 'live' ? (
          <Countdown locale={locale} target={a.ends_at} mode="ends" messages={messages} />
        ) : a.status === 'scheduled' ? (
          <Countdown locale={locale} target={a.starts_at} mode="starts" messages={messages} />
        ) : (
          <StatusBadge tone={auctionTone(a.status)}>{t(`auctions.status.${a.status}`)}</StatusBadge>
        )}
      </p>
      {a.viewer?.is_leading && a.status === 'live' ? <StatusBadge tone="success">{t('auctions.leading')}</StatusBadge> : null}
      {['won', 'unsold'].includes(a.status) ? (
        <p className="text-xs text-text-muted-strong">{t('auctions.endedOn', { date: formatDate(a.ends_at, locale) })}</p>
      ) : null}
      {footer ? <div className="relative z-10">{footer}</div> : null}
    </article>
  );
}

export function AuctionGrid({ auctions, locale, t, hrefFor, eager = 0 }: { auctions: AuctionSummary[]; locale: Locale; t: Translator; hrefFor: (a: AuctionSummary) => string; eager?: number }) {
  return (
    <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
      {auctions.map((a, i) => (
        <li key={a.uuid} className="flex">
          <AuctionCard auction={a} locale={locale} t={t} href={hrefFor(a)} priority={i < eager} />
        </li>
      ))}
    </ul>
  );
}
