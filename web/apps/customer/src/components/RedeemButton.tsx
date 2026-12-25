'use client';

import type { StarRedemption } from '@tolbazar/api-client';
import { createTranslator, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useRef, useState } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

const newKey = () => (crypto.randomUUID?.() ?? `${Date.now()}-${Math.random()}`).replace(/[^A-Za-z0-9_-]/g, '').padEnd(16, '0').slice(0, 64);

/** Redeems one reward. A retry after a lost response keeps its Idempotency-Key, so Stars are spent once. */
export function RedeemButton({
  locale,
  reward,
  cost,
  available,
  inStock,
  disabled,
  messages,
}: {
  locale: Locale;
  reward: string;
  cost: number;
  available: number;
  inStock: boolean;
  disabled: boolean;
  messages: Pick<Messages, 'stars' | 'error'>;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const key = useRef<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  async function redeem() {
    setBusy(true);
    setError(null);
    key.current ??= newKey();
    try {
      const { data } = await bffFetch<{ data: StarRedemption }>(locale, 'stars/redemptions', {
        method: 'POST',
        body: JSON.stringify({ reward, key: key.current }),
      });
      key.current = null;
      setDone(data.coupon.code);
      router.refresh();
    } catch (e) {
      if (isBffError(e) && e.status === 401) return router.replace(`/${locale}/signin?next=${encodeURIComponent(`/${locale}/stars`)}`);
      const code = isBffError(e) ? e.problem.code : undefined;
      if (code && code !== 'IDEMPOTENCY_IN_PROGRESS') key.current = null; // a final answer: the next tap is a new redemption
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
    }
  }

  // The confirmation and its code stay after router.refresh(), even when the new balance or stock means this
  // reward can no longer be redeemed (it used to disappear with the button as soon as the page refreshed).
  const unavailable = !inStock ? t('stars.outOfStock') : available < cost ? t('stars.needMore', { n: formatNumber(cost - available, locale) }) : null;

  return (
    <div className="grid gap-1">
      {unavailable ? (
        <span className="text-sm text-text-muted-strong">{unavailable}</span>
      ) : (
        <button type="button" onClick={() => void redeem()} disabled={busy || disabled} aria-busy={busy} className={buttonClass('primary', 'sm', 'justify-self-start')}>
          {busy ? t('stars.redeeming') : t('stars.redeem')}
        </button>
      )}
      {done ? (
        <p role="status" className="text-sm font-medium text-primary-dark">
          {t('stars.redeemed_ok')}{' '}
          <span className="block">
            {t('stars.code')}:{' '}
            <bdi dir="ltr" className="font-bold">
              {done}
            </bdi>
          </span>
        </p>
      ) : null}
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
    </div>
  );
}
