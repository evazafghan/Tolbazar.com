'use client';

import type { Tracking } from '@tolbazar/api-client';
import { createTranslator, formatDate, type Locale, type Messages } from '@tolbazar/i18n/core';
import { useRouter } from 'next/navigation';
import { useEffect, useRef, useState } from 'react';
import { bffFetch } from '@/lib/client';
import { trackingLive, trackingState } from '@/lib/orders';

const POLL_MS = 15_000; // DELIVERY_ENGINE.md §7

/**
 * Where is my delivery: status, courier's first name and vehicle, last position time and the
 * delivery code to read to the courier at the door. Polls while the delivery can still change.
 */
export function DeliveryTracking({
  locale,
  order,
  vendorOrder,
  initial,
  messages,
}: {
  locale: Locale;
  order: string;
  vendorOrder: string;
  initial: Tracking;
  messages: Pick<Messages, 'tracking'>;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [tracking, setTracking] = useState(initial);
  const state = trackingState(tracking);
  const live = trackingLive(state);
  const lastVoStatus = useRef(initial.vendor_order.status);

  useEffect(() => {
    if (!live) return;
    const id = window.setInterval(async () => {
      if (document.hidden) return;
      try {
        const next = (await bffFetch<{ data: Tracking }>(locale, `orders/${order}/vendor-orders/${vendorOrder}/delivery`)).data;
        setTracking(next);
        if (next.vendor_order.status !== lastVoStatus.current) {
          lastVoStatus.current = next.vendor_order.status;
          router.refresh(); // the order status and history changed too
        }
      } catch {
        // Keep the last known state; the next poll tries again.
      }
    }, POLL_MS);
    return () => window.clearInterval(id);
  }, [live, locale, order, vendorOrder, router]);

  const time = { timeStyle: 'short' } as const;
  return (
    <div data-testid="delivery-tracking" aria-live="polite" className="grid gap-1 rounded-md bg-primary-soft p-3">
      <span className="text-sm font-bold">{t('tracking.title')}</span>
      <span className={state === 'failed' || state === 'cancelled' ? 'text-sm text-danger' : 'text-sm'}>{t(`tracking.${state}`)}</span>
      {tracking.courier?.name && live ? (
        <span className="text-sm">
          {t('tracking.courier', { name: tracking.courier.name })} · {t(`tracking.vehicle.${tracking.courier.vehicle_type}`)}
        </span>
      ) : null}
      {tracking.courier_position ? (
        <span className="text-sm text-text-muted-strong">
          {t('tracking.position', { time: formatDate(tracking.courier_position.at, locale, time) })}
        </span>
      ) : null}
      {tracking.delivery_code ? (
        <>
          <span className="mt-2 text-sm">{t('tracking.code')}</span>
          <bdi dir="ltr" data-testid="delivery-code" className="text-2xl font-bold tracking-widest">
            {tracking.delivery_code}
          </bdi>
          <span className="text-sm text-text-muted-strong">{t('tracking.codeHint')}</span>
        </>
      ) : null}
    </div>
  );
}
