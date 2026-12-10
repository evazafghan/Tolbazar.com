import type { AuctionQuery } from '@tolbazar/api-client';
import { EmptyState, ErrorState, buttonClass } from '@tolbazar/ui';
import { Gavel } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { AuctionGrid } from '@/components/AuctionCard';
import { Pagination } from '@/components/Pagination';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { alternates } from '@/lib/seo';

type SP = Promise<Record<string, string | string[] | undefined>>;
const one = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v);
const TABS = ['live', 'scheduled', 'ended'] as const;
const SORTS = ['ending_soon', 'newest', 'price_asc', 'price_desc', 'most_bids'] as const;

/** Per request: prices and time left change all the time, and a signed-in visitor sees what they lead. */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale, t } = await routeT(params);
  return { title: t('auctions.title'), description: t('auctions.subtitle'), alternates: alternates(locale, '/auctions') };
}

export default async function AuctionsPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: SP }) {
  const { locale, t } = await routeT(params);
  const sp = await searchParams;
  const status = TABS.find((s) => s === one(sp.status)) ?? 'live';
  const sort = SORTS.find((s) => s === one(sp.sort));
  const query: AuctionQuery = {
    status,
    sort,
    q: one(sp.q)?.slice(0, 80) || undefined,
    category: one(sp.category)?.slice(0, 60) || undefined,
    page: Math.min(500, Math.max(1, Number.parseInt(one(sp.page) ?? '1', 10) || 1)),
  };
  if (query.q && query.q.length < 2) query.q = undefined;
  const { api } = await sessionApi(locale);
  const [result, categories] = await Promise.all([api.auctions(query).catch(() => null), api.categories().catch(() => [])]);
  const select = 'min-h-11 rounded-md border border-border bg-surface px-2 text-sm';

  return (
    <>
      <header className="flex flex-wrap items-end justify-between gap-3">
        <div className="grid gap-1">
          <h1 className="text-xl font-bold">{t('auctions.title')}</h1>
          <p className="text-sm text-text-muted-strong">{t('auctions.subtitle')}</p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Link href={href.myAuctions(locale)} className={buttonClass('ghost', 'sm')}>
            {t('auctions.my.title')}
          </Link>
          <Link href={href.sell(locale)} className={buttonClass('primary', 'sm')}>
            {t('auctions.sell.cta')}
          </Link>
        </div>
      </header>

      <nav aria-label={t('auctions.title')} className="flex gap-1 overflow-x-auto">
        {TABS.map((s) => (
          <Link
            key={s}
            href={href.auctions(locale, { status: s === 'live' ? undefined : s })}
            aria-current={s === status ? 'page' : undefined}
            className="inline-flex min-h-11 items-center rounded-pill px-4 text-sm font-medium text-text-muted-strong hover:bg-primary-soft aria-[current=page]:bg-primary-dark aria-[current=page]:text-on-primary"
          >
            {t(`auctions.tabs.${s}`)}
          </Link>
        ))}
      </nav>

      <form action={`/${locale}/auctions`} className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-3 shadow-card">
        {status !== 'live' ? <input type="hidden" name="status" value={status} /> : null}
        <label className="grid gap-1 text-sm">
          <span>{t('nav.search')}</span>
          <input name="q" type="search" defaultValue={query.q ?? ''} maxLength={80} className={`${select} px-3`} />
        </label>
        <label className="grid gap-1 text-sm">
          <span>{t('nav.categories')}</span>
          <select name="category" defaultValue={query.category ?? ''} className={select}>
            <option value="">{t('search.allCategories')}</option>
            {categories.map((c) => (
              <option key={c.slug} value={c.slug}>
                {c.name}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 text-sm">
          <span>{t('auctions.sort.label')}</span>
          <select name="sort" defaultValue={sort ?? ''} className={select}>
            <option value="">{t(status === 'live' ? 'auctions.sort.ending_soon' : 'auctions.sort.newest')}</option>
            {SORTS.map((s) => (
              <option key={s} value={s}>
                {t(`auctions.sort.${s}`)}
              </option>
            ))}
          </select>
        </label>
        <button type="submit" className={buttonClass('secondary', 'sm')}>
          {t('search.apply')}
        </button>
      </form>

      {!result ? (
        <ErrorState title={t('error.title')} hint={t('error.generic')} />
      ) : result.data.length === 0 ? (
        <EmptyState
          icon={<Gavel aria-hidden="true" className="size-8" />}
          title={t('auctions.empty')}
          action={
            <Link href={href.sell(locale)} className={buttonClass('primary')}>
              {t('auctions.sell.cta')}
            </Link>
          }
        />
      ) : (
        <>
          <AuctionGrid auctions={result.data} locale={locale} t={t} hrefFor={(a) => href.auction(locale, a.uuid)} eager={2} />
          <Pagination
            page={result.meta.page}
            total={result.meta.total}
            perPage={result.meta.per_page}
            t={t}
            hrefFor={(page) => href.auctions(locale, { status: status === 'live' ? undefined : status, sort, q: query.q, category: query.category, page })}
          />
        </>
      )}
    </>
  );
}
