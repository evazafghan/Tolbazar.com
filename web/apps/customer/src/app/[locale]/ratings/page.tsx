import { ApiError, type MyRating } from '@tolbazar/api-client';
import { formatDate, pickMessages } from '@tolbazar/i18n';
import { EmptyState, StatusBadge, buttonClass } from '@tolbazar/ui';
import { MessageSquare } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { RatingForm } from '@/components/RatingForm';
import { RatingBadge } from '@/components/RatingList';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

/** The customer's own ratings: per request. */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('ratings.title'), robots: { index: false } };
}

const UUID = /^[0-9a-f-]{36}$/i;
const TONE = { published: 'success', pending_moderation: 'pending', hidden: 'danger', removed: 'danger' } as const;

/** Ratings (feedback; RATING_SYSTEM.md): what is waiting to be rated and what the customer rated. Not Stars. */
export default async function RatingsPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ cursor?: string; rated?: string }> }) {
  const { locale, t } = await routeT(params);
  const requested = (await searchParams).cursor;
  // Set by RatingForm after a new rating: the item has left "to rate", so the thanks is shown here instead.
  const rated = (await searchParams).rated === '1';
  const cursor = requested && UUID.test(requested) ? requested : undefined;
  const { api, token } = await sessionApi(locale);
  const back = href.ratings(locale);
  if (!token) redirect(href.signIn(locale, back));
  const guard = (e: unknown): never => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, back));
    throw e;
  };
  const [open, mine] = await Promise.all([api.ratingOpportunities().catch(guard), api.myRatings(cursor).catch(guard)]);
  const messages = pickMessages(locale, ['ratings', 'error']);
  const date = (iso: string) => formatDate(iso, locale);
  const title = (r: MyRating) =>
    r.subject.type === 'store' ? (r.subject.store?.name ?? t('ratings.subjectStore')) : t('ratings.subjectDriver');

  return (
    <div className="grid gap-5">
      <header className="grid gap-1">
        <h1 className="text-xl font-bold">{t('ratings.title')}</h1>
        <p className="text-sm text-text-muted-strong">{t('ratings.subtitle')}</p>
      </header>
      {rated ? (
        <p role="status" className="rounded-md bg-surface p-3 font-medium text-primary-dark shadow-card" data-testid="ratings-thanks">
          {t('ratings.saved')}
        </p>
      ) : null}

      <section aria-labelledby="ratings-open" className="grid gap-3">
        <h2 id="ratings-open" className="text-lg font-bold">
          {t('ratings.toRate')}
        </h2>
        {open.length === 0 ? (
          <p className="text-sm text-text-muted-strong" data-testid="ratings-open-empty">
            {t('ratings.toRateEmpty')}
          </p>
        ) : (
          <ul className="grid gap-3">
            {open.map((o) => (
              <li key={`${o.vendor_order.uuid}-${o.subject}`} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card" data-testid={`rate-${o.subject}-${o.vendor_order.uuid}`}>
                <div className="grid gap-0.5">
                  <h3 className="font-bold">
                    {o.subject === 'store'
                      ? t('ratings.rateStore', { store: o.store?.name ?? t('ratings.subjectStore') })
                      : o.driver?.name
                        ? t('ratings.rateDriver', { name: o.driver.name })
                        : t('ratings.rateDriverNoName')}
                  </h3>
                  <p className="text-sm text-text-muted-strong">
                    {t('ratings.order', { number: o.vendor_order.number })} · {t('ratings.rateBy', { date: date(o.rate_by) })}
                  </p>
                </div>
                <RatingForm locale={locale} messages={messages} subject={o.subject} target={{ vendorOrder: o.vendor_order.uuid }} />
              </li>
            ))}
          </ul>
        )}
      </section>

      <section aria-labelledby="ratings-mine" className="grid gap-3">
        <h2 id="ratings-mine" className="text-lg font-bold">
          {t('ratings.yours')}
        </h2>
        {mine.data.length === 0 ? (
          <EmptyState icon={<MessageSquare aria-hidden="true" className="size-8" />} title={t('ratings.yoursEmpty')} />
        ) : (
          <ul className="grid divide-y divide-border rounded-lg bg-surface shadow-card">
            {mine.data.map((r) => (
              <li key={r.uuid} className="grid gap-2 p-4" data-testid={`my-rating-${r.uuid}`}>
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-bold">{title(r)}</span>
                  <RatingBadge value={r.overall} locale={locale} t={t} />
                  <StatusBadge tone={TONE[r.status]}>{t(`ratings.status.${r.status}`)}</StatusBadge>
                </div>
                <p className="text-sm text-text-muted-strong">{date(r.created_at)}</p>
                {r.comment ? <p className="whitespace-pre-line">{r.comment}</p> : null}
                {r.response ? (
                  <div className="ms-4 border-s-2 border-primary ps-3 text-sm">
                    <p className="font-medium">{t('ratings.storeReply')}</p>
                    <p className="whitespace-pre-line">{r.response.body}</p>
                  </div>
                ) : null}
                {r.can_edit ? (
                  <details>
                    <summary className="cursor-pointer text-sm font-medium text-primary-dark" data-testid={`edit-${r.uuid}`}>
                      {t('ratings.edit')} · {t('ratings.editableUntil', { date: date(r.editable_until) })}
                    </summary>
                    <div className="mt-3">
                      <RatingForm locale={locale} messages={messages} subject={r.subject.type === 'store' ? 'store' : 'driver'} target={{ rating: r }} />
                    </div>
                  </details>
                ) : null}
              </li>
            ))}
          </ul>
        )}
        {mine.meta.next_cursor ? (
          <Link href={href.ratings(locale, mine.meta.next_cursor)} className={buttonClass('secondary', 'md', 'justify-self-start')}>
            {t('ratings.more')}
          </Link>
        ) : null}
      </section>
    </div>
  );
}
