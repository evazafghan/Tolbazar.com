import { ApiError, type Coupon, type StarTransaction } from '@tolbazar/api-client';
import { formatDate, formatNumber, pickMessages, type Locale, type Translator } from '@tolbazar/i18n';
import { EmptyState, StatusBadge, buttonClass } from '@tolbazar/ui';
import { Gift, Sparkles, Ticket } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { RedeemButton } from '@/components/RedeemButton';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

/** The customer's own Stars: per request. */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('stars.title'), robots: { index: false } };
}

const UUID = /^[0-9a-f-]{36}$/i;

/**
 * Stars (loyalty points; STARS_ENGINE.md): balance, rewards to redeem, coupons and history.
 * Not ratings: nothing here reads or shows feedback.
 */
export default async function StarsPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ cursor?: string }> }) {
  const { locale, t } = await routeT(params);
  const requested = (await searchParams).cursor;
  const cursor = requested && UUID.test(requested) ? requested : undefined;
  const { api, token } = await sessionApi(locale);
  const back = href.stars(locale);
  if (!token) redirect(href.signIn(locale, back));
  const guard = (e: unknown): never => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, back));
    throw e;
  };
  const [wallet, rewards, coupons, history] = await Promise.all([
    api.stars().catch(guard),
    api.starRewards().catch(guard),
    api.coupons('all').catch(guard),
    api.starTransactions(cursor).catch(guard),
  ]);
  const n = (v: number) => formatNumber(v, locale);
  const date = (iso: string) => formatDate(iso, locale);
  const messages = pickMessages(locale, ['stars', 'error']);

  return (
    <div className="grid gap-5">
      <header className="grid gap-1">
        <h1 className="text-xl font-bold">{t('stars.title')}</h1>
        <p className="text-sm text-text-muted-strong">{t('stars.subtitle')}</p>
      </header>

      <section aria-labelledby="stars-balance" className="grid gap-2 rounded-lg bg-surface p-5 shadow-card">
        <h2 id="stars-balance" className="text-sm font-medium text-text-muted-strong">
          {t('stars.available')}
        </h2>
        <p className="flex items-center gap-2 text-3xl font-bold" data-testid="stars-available">
          <Sparkles aria-hidden="true" className="size-7 text-primary-dark" />
          {n(wallet.available)}
        </p>
        {wallet.frozen ? (
          <p role="alert" className="text-sm text-danger">
            {t('stars.frozen')}
          </p>
        ) : null}
        {wallet.pending > 0 ? (
          <p className="text-sm">
            {t('stars.pending', { n: n(wallet.pending) })} <span className="text-text-muted-strong">{t('stars.pendingHint')}</span>
          </p>
        ) : null}
        {wallet.expiring_soon ? (
          <p data-testid="stars-expiring">
            <StatusBadge tone="pending" className="text-sm">
              {t('stars.expiring', { n: n(wallet.expiring_soon.stars), date: date(wallet.expiring_soon.first_at) })}
            </StatusBadge>
          </p>
        ) : null}
        <dl className="mt-1 grid grid-cols-3 gap-2 border-t border-border pt-3 text-center text-sm">
          {(
            [
              ['earned', wallet.total_earned],
              ['redeemed', wallet.total_redeemed],
              ['expired', wallet.total_expired],
            ] as const
          ).map(([k, v]) => (
            <div key={k} className="grid">
              <dt className="text-text-muted-strong">{t(`stars.${k}`)}</dt>
              <dd className="font-bold">{n(v)}</dd>
            </div>
          ))}
        </dl>
      </section>

      <section aria-labelledby="stars-rewards" className="grid gap-3">
        <h2 id="stars-rewards" className="text-lg font-bold">
          {t('stars.rewards')}
        </h2>
        {rewards.length === 0 ? (
          <EmptyState icon={<Gift aria-hidden="true" className="size-8" />} title={t('stars.rewardsEmpty')} />
        ) : (
          <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {rewards.map((r) => (
              <li key={r.uuid} data-testid="star-reward" className="grid content-between gap-3 rounded-lg bg-surface p-4 shadow-card">
                <div className="grid gap-1">
                  <h3 className="font-bold">{r.name}</h3>
                  <p className="text-sm">{t('stars.worth', { amount: r.value.formatted })}</p>
                  {r.description ? <p className="text-sm text-text-muted-strong">{r.description}</p> : null}
                  {r.min_order.amount > 0 ? <p className="text-sm text-text-muted-strong">{t('stars.minOrder', { amount: r.min_order.formatted })}</p> : null}
                  <p className="text-sm text-text-muted-strong">{t('stars.validDays', { n: n(r.valid_days) })}</p>
                </div>
                <div className="grid gap-2">
                  <span className="font-bold text-primary-dark">{t('stars.starsCount', { n: n(r.cost_stars) })}</span>
                  <RedeemButton
                    locale={locale}
                    reward={r.uuid}
                    cost={r.cost_stars}
                    available={wallet.available}
                    inStock={r.in_stock}
                    disabled={wallet.frozen}
                    messages={messages}
                  />
                </div>
              </li>
            ))}
          </ul>
        )}
      </section>

      <section aria-labelledby="stars-coupons" className="grid gap-3">
        <h2 id="stars-coupons" className="text-lg font-bold">
          {t('stars.coupons')}
        </h2>
        {coupons.length === 0 ? (
          <EmptyState icon={<Ticket aria-hidden="true" className="size-8" />} title={t('stars.couponsEmpty')} />
        ) : (
          <ul className="grid gap-2">
            {coupons.map((c) => (
              <CouponRow key={c.uuid} coupon={c} t={t} locale={locale} />
            ))}
          </ul>
        )}
      </section>

      <section aria-labelledby="stars-history" className="grid gap-3">
        <h2 id="stars-history" className="text-lg font-bold">
          {t('stars.history')}
        </h2>
        {history.data.length === 0 ? (
          <EmptyState icon={<Sparkles aria-hidden="true" className="size-8" />} title={t('stars.historyEmpty')} />
        ) : (
          <ul className="grid divide-y divide-border rounded-lg bg-surface shadow-card" data-testid="stars-history">
            {history.data.map((tx) => (
              <HistoryRow key={tx.uuid} tx={tx} t={t} locale={locale} />
            ))}
          </ul>
        )}
        {history.meta.next_cursor ? (
          <Link href={href.stars(locale, history.meta.next_cursor)} className={buttonClass('secondary', 'md', 'justify-self-center')}>
            {t('stars.more')}
          </Link>
        ) : null}
      </section>
    </div>
  );
}

function CouponRow({ coupon: c, t, locale }: { coupon: Coupon; t: Translator; locale: Locale }) {
  const tone = c.status === 'issued' ? 'success' : 'neutral';
  return (
    <li data-testid="coupon" className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-surface p-4 shadow-card">
      <div className="grid gap-1">
        <span className="font-bold">{c.name}</span>
        <bdi dir="ltr" className="justify-self-start rounded-sm bg-primary-soft px-2 text-sm font-bold tracking-wider">
          {c.code}
        </bdi>
        <span className="text-sm text-text-muted-strong">
          {c.status === 'used' && c.used_at
            ? t('stars.usedOn', { date: formatDate(c.used_at, locale) })
            : [t('stars.worth', { amount: c.value.formatted }), t('stars.useBy', { date: formatDate(c.expires_at, locale) })].join(' · ')}
        </span>
      </div>
      <StatusBadge tone={tone}>{t(`stars.couponStatus.${c.status}`)}</StatusBadge>
    </li>
  );
}

function HistoryRow({ tx, t, locale }: { tx: StarTransaction; t: Translator; locale: Locale }) {
  const sign = tx.stars > 0 ? '+' : '−';
  return (
    <li className="flex items-center justify-between gap-3 p-3">
      <span className="grid">
        <span className="font-medium">{t(`stars.type.${tx.type}`)}</span>
        {tx.note ? <span className="text-sm text-text-muted-strong">{tx.note}</span> : null}
        <span className="text-sm text-text-muted-strong">
          {tx.status === 'pending' && tx.available_at
            ? t('stars.usableFrom', { date: formatDate(tx.available_at, locale) })
            : tx.status === 'void'
              ? t('stars.cancelled')
              : formatDate(tx.created_at, locale)}
        </span>
      </span>
      <bdi dir="ltr" className={`shrink-0 font-bold ${tx.stars > 0 ? 'text-primary-dark' : 'text-text-muted-strong'}`}>
        {sign}
        {formatNumber(Math.abs(tx.stars), locale)}
      </bdi>
    </li>
  );
}
