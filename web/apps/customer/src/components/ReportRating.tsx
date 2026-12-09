'use client';

import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

const REASONS = ['spam', 'abusive', 'personal_info', 'fake', 'other'] as const;

/** Report a published rating to TolBazar's moderators. */
export function ReportRating({ locale, rating, back, messages }: { locale: Locale; rating: string; back: string; messages: Pick<Messages, 'ratings' | 'error'> }) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [reason, setReason] = useState<(typeof REASONS)[number]>('abusive');
  const [state, setState] = useState<'idle' | 'busy' | 'done'>('idle');
  const [error, setError] = useState<string | null>(null);

  async function send() {
    setState('busy');
    setError(null);
    try {
      await bffFetch(locale, `ratings/${rating}/report`, { method: 'POST', body: JSON.stringify({ reason }) });
      setState('done');
    } catch (e) {
      if (isBffError(e) && e.status === 401) return router.push(`/${locale}/signin?next=${encodeURIComponent(back)}`);
      const code = isBffError(e) ? e.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
      setState('idle');
    }
  }

  if (state === 'done') return <p role="status" className="text-sm text-text-muted-strong">{t('ratings.reported')}</p>;
  return (
    <details className="text-sm">
      <summary className="cursor-pointer text-text-muted-strong underline">{t('ratings.report')}</summary>
      <fieldset className="mt-2 grid gap-1">
        <legend className="mb-1 font-medium">{t('ratings.reportTitle')}</legend>
        {REASONS.map((r) => (
          <label key={r} className="flex items-center gap-2">
            <input type="radio" name={`report-${rating}`} value={r} checked={reason === r} onChange={() => setReason(r)} />
            {t(`ratings.reason.${r}`)}
          </label>
        ))}
        {error ? (
          <p role="alert" className="text-danger">
            {error}
          </p>
        ) : null}
        <button type="button" onClick={() => void send()} disabled={state === 'busy'} className={buttonClass('secondary', 'sm', 'justify-self-start')}>
          {t('ratings.report')}
        </button>
      </fieldset>
    </details>
  );
}
