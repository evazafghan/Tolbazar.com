import { ApiError } from '@tolbazar/api-client';
import { formatDate, pickMessages } from '@tolbazar/i18n';
import { ProductImage, StatusBadge } from '@tolbazar/ui';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { BidPanel } from '@/components/BidPanel';
import { VerticalDetailsCard } from '@/components/VerticalDetailsCard';
import { sessionApi } from '@/lib/api';
import { auctionTone } from '@/lib/auctions';
import { href, routeT } from '@/lib/locale';
import { alternates } from '@/lib/seo';

type Params = Promise<{ locale: string; uuid: string }>;
export const dynamic = 'force-dynamic';

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

async function load(params: Params) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  if (!UUID.test(uuid)) notFound();
  const { api, token } = await sessionApi(locale);
  const [auction, bids] = await Promise.all([api.auction(uuid), api.auctionBids(uuid)]).catch((e) => {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });
  return { locale, t, auction, bids, signedIn: !!token };
}

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { locale, auction } = await load(params);
  const img = auction.images[0]?.urls.md.webp;
  return {
    title: auction.title ?? auction.number,
    description: auction.description?.slice(0, 160) ?? undefined,
    alternates: alternates(locale, `/auctions/${auction.uuid}`),
    openGraph: img ? { images: [{ url: img }] } : undefined,
    robots: ['live', 'scheduled'].includes(auction.status) ? undefined : { index: false },
  };
}

export default async function AuctionPage({ params }: { params: Params }) {
  const { locale, t, auction: a, bids, signedIn } = await load(params);
  const title = a.title ?? '';
  const back = href.auction(locale, a.uuid);
  return (
    <>
      <nav className="text-sm">
        <Link href={href.auctions(locale)} className="text-primary-dark underline">
          {t('auctions.title')}
        </Link>
      </nav>
      <div className="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <div className="grid content-start gap-4">
          <ProductImage image={a.images[0]?.urls ?? null} alt={title} sizes="(min-width: 1024px) 600px, 100vw" priority placeholderLabel={t('common.demoImage')} />
          {a.images.length > 1 ? (
            <ul className="grid grid-cols-4 gap-2">
              {a.images.slice(1).map((img) => (
                <li key={img.uuid}>
                  <ProductImage image={img.urls} alt="" sizes="150px" placeholderLabel={t('common.demoImage')} />
                </li>
              ))}
            </ul>
          ) : null}
          <header className="grid gap-2">
            <h1 className="text-xl font-bold">{title}</h1>
            <p className="flex flex-wrap items-center gap-3 text-sm text-text-muted-strong">
              <StatusBadge tone={auctionTone(a.status)}>{t(`auctions.status.${a.status}`)}</StatusBadge>
              <span>{t(`product.condition.${a.condition}`)}</span>
              <bdi dir="ltr">{a.number}</bdi>
            </p>
          </header>
          <section className="grid gap-2 rounded-lg bg-surface p-4 shadow-card">
            <h2 className="text-md font-bold">{t('product.description')}</h2>
            <p className="whitespace-pre-line">{a.description}</p>
          </section>
          {a.details ? <VerticalDetailsCard details={a.details} locale={locale} t={t} /> : null}
          <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg bg-surface p-4 text-sm shadow-card">
            {a.seller ? (
              <>
                <dt className="text-text-muted-strong">{t('auctions.seller')}</dt>
                <dd>
                  <Link href={href.seller(locale, a.seller.uuid)} className="text-primary-dark underline">
                    {a.seller.display_name}
                  </Link>
                </dd>
              </>
            ) : null}
            {a.province ? (
              <>
                <dt className="text-text-muted-strong">{t('auctions.location')}</dt>
                <dd>{a.province.name}</dd>
              </>
            ) : null}
            <dt className="text-text-muted-strong">{t('auctions.handover')}</dt>
            <dd>{[a.fulfillment.pickup ? t('auctions.pickup') : null, a.fulfillment.seller_delivery ? t('auctions.sellerDelivery') : null].filter(Boolean).join(' · ')}</dd>
            <dt className="text-text-muted-strong">{t('auctions.startingPrice')}</dt>
            <dd>{a.starting_price.formatted}</dd>
            <dt className="text-text-muted-strong">{t('auctions.sell.duration')}</dt>
            <dd>
              {formatDate(a.starts_at, locale, { dateStyle: 'medium', timeStyle: 'short' })} – {formatDate(a.ends_at, locale, { dateStyle: 'medium', timeStyle: 'short' })}
            </dd>
          </dl>
          <p className="text-xs text-text-muted-strong">
            {t('auctions.antiSnipe', { minutes: Math.round(a.anti_sniping.window_seconds / 60), extension: Math.round(a.anti_sniping.extension_seconds / 60) })}
          </p>
        </div>
        <BidPanel
          locale={locale}
          initial={a}
          initialBids={bids}
          signedIn={signedIn}
          signInHref={href.signIn(locale, back)}
          wonHref={href.myAuctions(locale, 'won')}
          messages={pickMessages(locale, ['auctions', 'error', 'common'])}
        />
      </div>
    </>
  );
}
