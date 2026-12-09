import type { PublicRating, RatingSummary } from '@tolbazar/api-client';
import { formatDate, formatNumber, type Locale, type Translator } from '@tolbazar/i18n';
import { Star } from 'lucide-react';

/** "4.6 ★" with its number in text: the icon is never the only signal. */
export function RatingBadge({ value, locale, t }: { value: number; locale: Locale; t: Translator }) {
  return (
    <span className="inline-flex items-center gap-1 font-bold" aria-label={t('ratings.summary', { average: formatNumber(value, locale) })}>
      <Star aria-hidden="true" className="size-4 fill-primary text-primary-dark" />
      <span aria-hidden="true">{formatNumber(value, locale)}</span>
    </span>
  );
}

/** A store's rating summary: average, count, how many of each score and topic averages. */
export function RatingSummaryCard({ summary, locale, t }: { summary: RatingSummary; locale: Locale; t: Translator }) {
  const n = (v: number) => formatNumber(v, locale);
  if (summary.count === 0 || summary.average === null) return <p className="text-sm text-text-muted-strong">{t('ratings.none')}</p>;
  return (
    <div className="grid gap-3 rounded-lg bg-surface p-4 shadow-card sm:grid-cols-2" data-testid="rating-summary">
      <div className="grid content-start gap-1">
        <p className="text-3xl font-bold">{t('ratings.summary', { average: n(summary.average) })}</p>
        <p className="text-sm text-text-muted-strong">{t('ratings.count', { n: n(summary.count) })}</p>
        <ul className="mt-2 grid gap-1 text-sm">
          {(['5', '4', '3', '2', '1'] as const).map((k) => (
            <li key={k} className="flex items-center gap-2">
              <span className="w-4 text-end">{n(Number(k))}</span>
              <span className="h-2 flex-1 overflow-hidden rounded-pill bg-primary-soft" aria-hidden="true">
                <span className="block h-full bg-primary-dark" style={{ inlineSize: `${(summary.distribution[k] / summary.count) * 100}%` }} />
              </span>
              <span className="w-8 text-end text-text-muted-strong">{n(summary.distribution[k])}</span>
            </li>
          ))}
        </ul>
      </div>
      {summary.categories.length > 0 ? (
        <dl className="grid content-start gap-1 text-sm">
          {summary.categories.map((c) => (
            <div key={c.code} className="flex justify-between gap-2">
              <dt>{c.name ?? c.code}</dt>
              <dd className="font-medium">{t('ratings.summary', { average: n(c.average) })}</dd>
            </div>
          ))}
        </dl>
      ) : null}
    </div>
  );
}

/** One published rating with the store's reply. */
export function RatingItem({ rating: r, locale, t, children }: { rating: PublicRating; locale: Locale; t: Translator; children?: React.ReactNode }) {
  return (
    <li className="grid gap-1 p-4" data-testid="rating-item">
      <div className="flex flex-wrap items-center gap-2">
        <RatingBadge value={r.overall} locale={locale} t={t} />
        <span className="font-medium">{r.rater.name ?? t('ratings.customer')}</span>
        <span className="text-sm text-text-muted-strong">
          {formatDate(r.created_at, locale)}
          {r.edited ? ` · ${t('ratings.edited')}` : ''}
        </span>
      </div>
      {r.comment ? <p className="whitespace-pre-line">{r.comment}</p> : null}
      {r.response ? (
        <div className="ms-4 border-s-2 border-primary ps-3 text-sm">
          <p className="font-medium">{t('ratings.storeReply')}</p>
          <p className="whitespace-pre-line">{r.response.body}</p>
        </div>
      ) : null}
      {children}
    </li>
  );
}
