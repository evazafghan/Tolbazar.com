import { ApiError } from '@tolbazar/api-client';
import { formatDate, formatNumber, pickMessages } from '@tolbazar/i18n';
import { StatusBadge } from '@tolbazar/ui';
import type { Metadata } from 'next';
import { notFound, redirect } from 'next/navigation';
import { DeliveryTracking } from '@/components/DeliveryTracking';
import { VendorOrderActions } from '@/components/VendorOrderActions';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { statusTone, TRACKABLE_STATUSES } from '@/lib/orders';

export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('orders.title'), robots: { index: false } };
}

export default async function OrderPage({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; uuid: string }>;
  searchParams: Promise<{ placed?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  const { placed } = await searchParams;
  const { api, token } = await sessionApi(locale);
  const back = href.order(locale, uuid);
  if (!token) redirect(href.signIn(locale, back));
  const order = await api.order(uuid).catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, back));
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });
  const actionMessages = pickMessages(locale, ['orders', 'error']);
  const trackingMessages = pickMessages(locale, ['tracking']);
  // Delivery tracking for parts that a courier brings (failures just hide the panel).
  const tracked = await Promise.all(
    order.vendor_orders.map((vo) =>
      vo.fulfillment_method !== 'pickup' && TRACKABLE_STATUSES.includes(vo.status)
        ? api.tracking(order.uuid, vo.uuid).catch(() => null)
        : null,
    ),
  );
  const dateTime = { dateStyle: 'medium', timeStyle: 'short' } as const;

  return (
    <>
      {placed ? (
        <section role="status" className="grid gap-1 rounded-lg border border-success bg-surface p-4">
          <p className="font-bold">{t('orders.placedBanner')}</p>
          <p className="text-sm text-text-muted-strong">{t('orders.placedHint')}</p>
        </section>
      ) : null}
      <header className="grid gap-1">
        <h1 className="text-xl font-bold">
          {t('orders.number', { number: '' })}
          <bdi dir="ltr">{order.number}</bdi>
        </h1>
        <span className="flex flex-wrap items-center gap-3 text-sm text-text-muted-strong">
          <StatusBadge tone={statusTone(order.status)}>{t(`orders.status.${order.status}`)}</StatusBadge>
          {t('orders.placedOn', { date: formatDate(order.placed_at, locale, dateTime) })}
        </span>
      </header>

      {order.vendor_orders.map((vo, index) => (
        <section key={vo.uuid} data-testid="vendor-order" aria-labelledby={`vo-${vo.uuid}`} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 id={`vo-${vo.uuid}`} className="text-md font-bold">
              {vo.store?.name}
            </h2>
            <StatusBadge tone={statusTone(vo.status)}>{t(`orders.voStatus.${vo.status}`)}</StatusBadge>
          </div>
          <p className="text-sm text-text-muted-strong">
            {t(`checkout.method.${vo.fulfillment_method}`)} · <bdi dir="ltr">{vo.number}</bdi>
          </p>
          <ul className="grid gap-1 text-sm">
            {vo.items.map((i, n) => (
              <li key={n} className="flex justify-between gap-3">
                <span className="line-clamp-1">
                  {i.name} × {formatNumber(i.qty, locale)}
                </span>
                <span className="shrink-0">{i.line_total.formatted}</span>
              </li>
            ))}
          </ul>
          <dl className="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 border-t border-border pt-3 text-sm">
            <dt>{t('checkout.subtotal')}</dt>
            <dd>{vo.totals.subtotal.formatted}</dd>
            <dt>{t('checkout.deliveryFee')}</dt>
            <dd>{vo.totals.delivery_fee.amount === 0 ? t('checkout.free') : vo.totals.delivery_fee.formatted}</dd>
            {vo.totals.stars_discount.amount > 0 ? (
              <>
                <dt>{t('checkout.starsDiscount')}</dt>
                <dd>
                  <bdi dir="ltr">−</bdi>
                  {vo.totals.stars_discount.formatted}
                </dd>
              </>
            ) : null}
            <dt className="font-bold">{t('checkout.total')}</dt>
            <dd className="font-bold">{vo.totals.total.formatted}</dd>
          </dl>

          {vo.pickup ? (
            <div className="grid gap-1 rounded-md bg-primary-soft p-3">
              {vo.pickup.code ? (
                <>
                  <span className="text-sm">{t('orders.pickupCode')}</span>
                  <bdi dir="ltr" data-testid="pickup-code" className="text-2xl font-bold tracking-widest">
                    {vo.pickup.code}
                  </bdi>
                  <span className="text-sm text-text-muted-strong">{t('orders.pickupCodeHint')}</span>
                </>
              ) : null}
              {vo.pickup.address ? <span className="text-sm">{t('checkout.pickupAt', { address: vo.pickup.address })}</span> : null}
              {vo.pickup.instructions ? <span className="text-sm text-text-muted-strong">{vo.pickup.instructions}</span> : null}
              {vo.pickup.phone ? (
                <a href={`tel:${vo.pickup.phone}`} className="text-sm text-primary-dark underline">
                  {t('orders.storePhone')}: <bdi dir="ltr">{vo.pickup.phone}</bdi>
                </a>
              ) : null}
            </div>
          ) : null}

          {tracked[index] ? (
            <DeliveryTracking locale={locale} order={order.uuid} vendorOrder={vo.uuid} initial={tracked[index]} messages={trackingMessages} />
          ) : null}

          {vo.refunds.map((r) => (
            <p key={r.uuid} className="text-sm">
              {t('orders.refund', { amount: r.amount.formatted })}: {t(`orders.refundStatus.${r.status as 'requested'}`)}
            </p>
          ))}
          {vo.return_deadline && vo.can_request_return ? (
            <p className="text-sm text-text-muted-strong">{t('orders.returnBy', { date: formatDate(vo.return_deadline, locale, dateTime) })}</p>
          ) : null}

          <details className="text-sm">
            <summary className="cursor-pointer font-medium">{t('orders.history')}</summary>
            <ol className="mt-2 grid gap-1 border-s-2 border-border ps-3">
              {vo.history.map((h, n) => (
                <li key={n} className="flex justify-between gap-3">
                  <span>{t(`orders.voStatus.${h.status}`)}</span>
                  <span className="text-text-muted-strong">{formatDate(h.at, locale, dateTime)}</span>
                </li>
              ))}
            </ol>
          </details>

          <VendorOrderActions
            locale={locale}
            order={order.uuid}
            vendorOrder={vo.uuid}
            canCancel={vo.can_cancel}
            canReturn={vo.can_request_return}
            messages={actionMessages}
          />
        </section>
      ))}

      {order.address ? (
        <section className="grid gap-1 rounded-lg bg-surface p-4 text-sm shadow-card">
          <h2 className="font-bold">{t('checkout.deliverTo')}</h2>
          <p>{order.address.recipient_name}</p>
          <p>{order.address.landmark}</p>
          {order.address.address_line ? <p>{order.address.address_line}</p> : null}
        </section>
      ) : null}
      {order.note ? (
        <section className="grid gap-1 rounded-lg bg-surface p-4 text-sm shadow-card">
          <h2 className="font-bold">{t('orders.note')}</h2>
          <p>{order.note}</p>
        </section>
      ) : null}
      <dl className="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 rounded-lg bg-surface p-4 shadow-card">
        <dt>{t('checkout.payment')}</dt>
        <dd>{t('checkout.cod')}</dd>
        <dt className="text-lg font-bold">{t('checkout.total')}</dt>
        <dd data-testid="order-total" className="text-lg font-bold">
          {order.totals.total.formatted}
        </dd>
      </dl>
    </>
  );
}
