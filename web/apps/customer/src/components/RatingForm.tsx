'use client';

import type { MyRating, RatingSubject } from '@tolbazar/api-client';
import { createTranslator, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { Star } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { useId, useState } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

/** Topic codes seeded in rating_categories (RATING_SYSTEM.md §A2). */
export const TOPICS = {
  store: ['quality', 'communication', 'packaging', 'preparation'],
  driver: ['speed', 'behavior', 'handling', 'communication'],
} as const;

type Props = {
  locale: Locale;
  messages: Pick<Messages, 'ratings' | 'error'>;
  subject: RatingSubject;
  /** New rating of this store order, or a change to an existing rating. */
  target: { vendorOrder: string } | { rating: MyRating };
  onDone?: () => void;
};

/** 1–5 rating with optional topic scores and a comment. Feedback only; never Stars. */
export function RatingForm({ locale, messages, subject, target, onDone }: Props) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const id = useId();
  const initial = 'rating' in target ? target.rating : null;
  const [overall, setOverall] = useState<number | null>(initial?.overall ?? null);
  const [scores, setScores] = useState<Record<string, number>>(initial ? { ...initial.scores } : {});
  const [comment, setComment] = useState(initial?.comment ?? '');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [saved, setSaved] = useState(false);
  const n = (v: number) => formatNumber(v, locale);

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    if (overall === null) return setError(t('ratings.choose'));
    setBusy(true);
    setError(null);
    const body = { overall, scores, comment: comment.trim() === '' ? null : comment.trim() };
    try {
      if ('rating' in target) {
        await bffFetch(locale, `ratings/${target.rating.uuid}`, { method: 'PATCH', body: JSON.stringify(body) });
      } else {
        await bffFetch(locale, 'ratings', { method: 'POST', body: JSON.stringify({ vendor_order: target.vendorOrder, subject, ...body }) });
      }
      setSaved(true);
      onDone?.();
      // A new rating leaves the "to rate" list when the page reloads, taking this form and its thanks with it:
      // the page shows the thanks instead (?rated=1). Navigating there also reloads the lists, like refresh().
      if ('rating' in target) router.refresh();
      else router.replace(`/${locale}/ratings?rated=1`);
    } catch (err) {
      if (isBffError(err) && err.status === 401) return router.replace(`/${locale}/signin?next=${encodeURIComponent(`/${locale}/ratings`)}`);
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
    }
  }

  if (saved && !('rating' in target)) {
    return (
      <p role="status" className="font-medium text-primary-dark">
        {t('ratings.saved')}
      </p>
    );
  }

  return (
    <form onSubmit={(e) => void submit(e)} className="grid gap-3" data-testid="rating-form">
      <fieldset className="grid gap-1">
        <legend className="mb-1 font-medium">{t('ratings.overall')}</legend>
        <div className="flex gap-1" dir="ltr">
          {[1, 2, 3, 4, 5].map((v) => (
            <label key={v} className="cursor-pointer rounded-md p-1 focus-within:outline focus-within:outline-2 focus-within:outline-primary">
              <input
                type="radio"
                name={`${id}-overall`}
                value={v}
                checked={overall === v}
                onChange={() => setOverall(v)}
                className="sr-only"
                data-testid={`rating-overall-${v}`}
              />
              <Star aria-hidden="true" className={`size-8 ${overall !== null && v <= overall ? 'fill-primary text-primary-dark' : 'text-text-muted-strong'}`} />
              <span className="sr-only">{t('ratings.outOf', { n: n(v) })}</span>
            </label>
          ))}
        </div>
        {overall !== null ? <span className="text-sm text-text-muted-strong">{t('ratings.outOf', { n: n(overall) })}</span> : null}
      </fieldset>

      <details className="grid gap-2" open={Object.keys(scores).length > 0}>
        <summary className="cursor-pointer text-sm font-medium">{t('ratings.details')}</summary>
        <div className="mt-2 grid gap-2 sm:grid-cols-2">
          {TOPICS[subject].map((code) => (
            <label key={code} className="flex items-center justify-between gap-2 text-sm">
              <span>{t(`ratings.topic.${code}`)}</span>
              <select
                value={scores[code] ?? ''}
                onChange={(e) => {
                  const v = e.target.value;
                  setScores((s) => {
                    const next = { ...s };
                    if (v === '') delete next[code];
                    else next[code] = Number(v);
                    return next;
                  });
                }}
                className="rounded-md border border-border bg-surface px-2 py-1"
                data-testid={`rating-topic-${code}`}
              >
                <option value="">–</option>
                {[5, 4, 3, 2, 1].map((v) => (
                  <option key={v} value={v}>
                    {t('ratings.outOf', { n: n(v) })}
                  </option>
                ))}
              </select>
            </label>
          ))}
        </div>
      </details>

      <label className="grid gap-1 text-sm">
        <span className="font-medium">{t('ratings.comment')}</span>
        <textarea
          value={comment}
          onChange={(e) => setComment(e.target.value)}
          maxLength={1000}
          rows={3}
          className="rounded-md border border-border bg-surface p-2"
          aria-describedby={`${id}-hint`}
          data-testid="rating-comment"
        />
        <span id={`${id}-hint`} className="text-text-muted-strong">
          {t('ratings.commentHint')}
        </span>
      </label>

      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      {saved ? (
        <p role="status" className="text-sm font-medium text-primary-dark">
          {t('ratings.saved')}
        </p>
      ) : null}
      <button type="submit" disabled={busy} aria-busy={busy} className={buttonClass('primary', 'md', 'justify-self-start')} data-testid="rating-submit">
        {busy ? t('ratings.saving') : 'rating' in target ? t('ratings.save') : t('ratings.submit')}
      </button>
    </form>
  );
}
