'use client';

import { CANCEL_REASONS, type CancelReason } from '@tolbazar/api-client';
import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

/** Customer actions on one store's part of an order: cancel before acceptance, or ask for a return. */
export function VendorOrderActions({
  locale,
  order,
  vendorOrder,
  canCancel,
  canReturn,
  messages,
}: {
  locale: Locale;
  order: string;
  vendorOrder: string;
  canCancel: boolean;
  canReturn: boolean;
  messages: Pick<Messages, 'orders' | 'error'>;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [open, setOpen] = useState<'cancel' | 'return' | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const alert = error ? (
    <p role="alert" className="text-sm text-danger">
      {error}
    </p>
  ) : null;
  // A refused request refreshes the page (the order may have moved on, e.g. the store accepted it or another tab
  // cancelled it). With no step left the buttons go, but the reason stays instead of vanishing with them.
  if (!canCancel && !canReturn) return alert ? <div className="border-t border-border pt-3">{alert}</div> : null;

  async function send(e: FormEvent<HTMLFormElement>, action: 'cancel' | 'return') {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const body = action === 'cancel' ? { reason_code: String(f.get('reason_code')) as CancelReason } : { reason: String(f.get('reason') ?? '') };
    setBusy(true);
    setError(null);
    try {
      await bffFetch(locale, `orders/${order}/vendor-orders/${vendorOrder}/${action}`, { method: 'POST', body: JSON.stringify(body) });
      setOpen(null);
      router.refresh();
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
      router.refresh(); // the order may have moved on (e.g. the store accepted it meanwhile)
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="grid gap-2 border-t border-border pt-3">
      {alert}
      {open === 'cancel' ? (
        <form onSubmit={(e) => void send(e, 'cancel')} className="grid gap-2">
          <fieldset className="grid gap-1">
            <legend className="float-start mb-1 w-full font-medium">{t('orders.cancelReason')}</legend>
            {CANCEL_REASONS.map((r, i) => (
              <label key={r} className="flex min-h-11 items-center gap-3">
                <input type="radio" name="reason_code" value={r} defaultChecked={i === 0} className="size-5 accent-primary-dark" />
                {t(`orders.reason.${r}`)}
              </label>
            ))}
          </fieldset>
          <div className="flex flex-wrap gap-2">
            <button type="submit" disabled={busy} className={buttonClass('danger', 'sm')}>
              {t('orders.confirmCancel')}
            </button>
            <button type="button" onClick={() => setOpen(null)} className={buttonClass('ghost', 'sm')}>
              {t('orders.keep')}
            </button>
          </div>
        </form>
      ) : open === 'return' ? (
        <form onSubmit={(e) => void send(e, 'return')} className="grid gap-2">
          <label className="grid gap-1">
            <span className="font-medium">{t('orders.returnReason')}</span>
            <textarea name="reason" required minLength={5} maxLength={500} rows={3} className="rounded-md border border-border p-2" />
          </label>
          <div className="flex flex-wrap gap-2">
            <button type="submit" disabled={busy} className={buttonClass('primary', 'sm')}>
              {t('orders.sendReturn')}
            </button>
            <button type="button" onClick={() => setOpen(null)} className={buttonClass('ghost', 'sm')}>
              {t('orders.keep')}
            </button>
          </div>
        </form>
      ) : (
        <div className="flex flex-wrap gap-2">
          {canCancel ? (
            <button type="button" onClick={() => setOpen('cancel')} className={buttonClass('secondary', 'sm')}>
              {t('orders.cancel')}
            </button>
          ) : null}
          {canReturn ? (
            <button type="button" onClick={() => setOpen('return')} className={buttonClass('secondary', 'sm')}>
              {t('orders.requestReturn')}
            </button>
          ) : null}
        </div>
      )}
    </div>
  );
}
