'use client';

import type { AuctionTransaction, DisputeReason } from '@tolbazar/api-client';
import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

const REASONS: DisputeReason[] = ['not_received', 'not_as_described', 'damaged', 'other'];

/** Steps after a won auction: the seller hands over (or reports a no-show), the buyer confirms or reports a problem. */
export function AuctionTransactionActions({ locale, tx, messages }: { locale: Locale; tx: AuctionTransaction; messages: Pick<Messages, 'auctions' | 'error'> }) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [open, setOpen] = useState<'handover' | 'dispute' | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  if (tx.status !== 'awaiting_fulfillment') return null;
  const seller = tx.role === 'seller';
  const methods = (['pickup', 'seller_delivery'] as const).filter((m) => (m === 'pickup' ? tx.auction.fulfillment.pickup : tx.auction.fulfillment.seller_delivery));
  const noShowAllowed = Date.parse(tx.payment_due_at) <= Date.now() && !tx.handed_over_at;

  async function send(action: string, body: object = {}) {
    setBusy(true);
    setError(null);
    try {
      await bffFetch(locale, `auction-transactions/${tx.uuid}/${action}`, { method: 'POST', body: JSON.stringify(body) });
      setOpen(null);
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
      router.refresh();
    }
  }

  function dispute(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    void send('dispute', { reason: String(f.get('reason')), description: String(f.get('description') ?? '') });
  }

  return (
    <div className="grid gap-2 border-t border-border pt-3">
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      {open === 'handover' ? (
        <fieldset className="grid gap-2">
          <legend className="mb-1 font-medium">{t('auctions.tx.handedOverHow')}</legend>
          <div className="flex flex-wrap gap-2">
            {methods.map((m) => (
              <button key={m} type="button" disabled={busy} onClick={() => void send('handed-over', { method: m })} className={buttonClass('primary', 'sm')}>
                {t(m === 'pickup' ? 'auctions.pickup' : 'auctions.sellerDelivery')}
              </button>
            ))}
            <button type="button" onClick={() => setOpen(null)} className={buttonClass('ghost', 'sm')}>
              {t('auctions.tx.keep')}
            </button>
          </div>
        </fieldset>
      ) : open === 'dispute' ? (
        <form onSubmit={dispute} className="grid gap-2">
          <fieldset className="grid gap-1">
            <legend className="mb-1 font-medium">{t('auctions.tx.disputeReason')}</legend>
            {REASONS.map((r, i) => (
              <label key={r} className="flex min-h-11 items-center gap-3">
                <input type="radio" name="reason" value={r} defaultChecked={i === 0} className="size-5 accent-primary-dark" />
                {t(`auctions.tx.reason.${r}`)}
              </label>
            ))}
          </fieldset>
          <label className="grid gap-1">
            <span className="font-medium">{t('auctions.tx.disputeDescription')}</span>
            <textarea name="description" required minLength={10} maxLength={2000} rows={3} className="rounded-md border border-border p-2" />
          </label>
          <div className="flex flex-wrap gap-2">
            <button type="submit" disabled={busy} className={buttonClass('danger', 'sm')}>
              {t('auctions.tx.send')}
            </button>
            <button type="button" onClick={() => setOpen(null)} className={buttonClass('ghost', 'sm')}>
              {t('auctions.tx.keep')}
            </button>
          </div>
        </form>
      ) : (
        <div className="flex flex-wrap gap-2">
          {seller && !tx.handed_over_at ? (
            <button type="button" onClick={() => (methods.length === 1 ? void send('handed-over', { method: methods[0] }) : setOpen('handover'))} disabled={busy} className={buttonClass('primary', 'sm')}>
              {t('auctions.tx.handedOver')}
            </button>
          ) : null}
          {seller && noShowAllowed ? (
            <button type="button" onClick={() => void send('no-show')} disabled={busy} className={buttonClass('secondary', 'sm')}>
              {t('auctions.tx.noShow')}
            </button>
          ) : null}
          {!seller ? (
            <>
              <button type="button" onClick={() => void send('confirm-received')} disabled={busy} className={buttonClass('primary', 'sm')}>
                {t('auctions.tx.confirm')}
              </button>
              <button type="button" onClick={() => setOpen('dispute')} className={buttonClass('secondary', 'sm')}>
                {t('auctions.tx.dispute')}
              </button>
            </>
          ) : null}
        </div>
      )}
    </div>
  );
}
