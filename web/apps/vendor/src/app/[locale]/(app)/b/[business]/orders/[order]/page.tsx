import type { DeliveryJob, StoreOrder, StoreOrderAction, VendorDriver } from '@tolbazar/api-client';
import type { Locale, MessageKey, Translator } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import type { ReactNode } from 'react';
import { Checkbox, Field, Note, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Hidden, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { orNotFound } from '@/lib/catalog';
import { dateTime, money, num } from '@/lib/format';
import { href, label, routeT } from '@/lib/locale';
import { assignDriver, orderAction, redispatch } from '@/lib/order-actions';
import { actionAbility, canAssign, canRedispatch, CANCEL_REASONS, mapUrl, REJECT_REASONS } from '@/lib/orders';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Order' };

/** One order: what was ordered, where it goes, the next step and its delivery (VENDOR_WEB.md §2.3 "Orders"). */
export default async function OrderPage({ params }: { params: Promise<{ locale: string; business: string; order: string }> }) {
  const { locale, t } = await routeT(params);
  const { business, order: orderId } = await params;
  const b = await currentBusiness(locale, business);
  if (!UUID.test(orderId)) notFound();
  const fulfil = can(b.my_role, 'orders.fulfil');
  // Another business's order answers 404 (CLAUDE.md rule 8).
  const order = await load(locale, (api) => orNotFound(api.order(b.uuid, orderId)));
  const delivers = order.fulfillment_method !== 'pickup';
  const [job, drivers] = await load(locale, (api) =>
    Promise.all([
      delivers ? api.orderDelivery(b.uuid, order.uuid) : Promise.resolve(null),
      fulfil && order.fulfillment_method === 'vendor_delivery' ? api.drivers(b.uuid) : Promise.resolve([] as VendorDriver[]),
    ]),
  );
  const hidden = { locale, business: b.uuid, order: order.uuid };
  const mine = order.allowed_actions.filter((a) => can(b.my_role, actionAbility(a)));

  return (
    <>
      <PageHeader
        title={
          <>
            {t('vendor.order.number')} <Ltr>{order.number}</Ltr>
          </>
        }
      >
        <a href={href.orders(locale, b.uuid)} className="text-sm font-medium text-primary-dark underline">
          {t('vendor.order.backToList')}
        </a>
      </PageHeader>

      <Card>
        <p className="flex flex-wrap items-center gap-2 text-sm">
          <Status t={t} value={order.status} prefix="vendor.orderStatus" />
          <span>{label(t, 'vendor.fulfilment', order.fulfillment_method)}</span>
          {order.store ? <span>· {order.store.name}</span> : null}
        </p>
        <dl className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
          <Row term={t('vendor.order.placed')}>{dateTime(order.created_at, locale)}</Row>
          <Row term={t('vendor.order.payment')}>{order.payment_method === 'cod' ? t('vendor.order.cod') : order.payment_method}</Row>
          {order.eta_minutes ? (
            <Row term={t('vendor.deliveryJob.title')}>
              {t('vendor.order.eta', { min: num(order.eta_minutes.min, locale), max: num(order.eta_minutes.max, locale) })}
            </Row>
          ) : null}
        </dl>
        {order.accept_by ? <Note>{t('vendor.order.acceptBy', { time: dateTime(order.accept_by, locale) })}</Note> : null}
        {order.note ? (
          <div className="text-sm">
            <p className="font-medium">{t('vendor.order.note')}</p>
            <p dir="auto" className="whitespace-pre-line">
              {order.note}
            </p>
          </div>
        ) : null}
        {order.cancellation ? (
          <Note tone="danger">
            {t('vendor.order.cancelled', {
              by: label(t, 'vendor.actor', order.cancellation.by),
              reason: order.cancellation.reason || label(t, 'vendor.cancelReason', order.cancellation.reason_code),
            })}
          </Note>
        ) : null}
      </Card>

      <Card title={t('vendor.order.next')}>
        {order.allowed_actions.length === 0 ? (
          <p className="text-sm text-text-muted-strong">{t('vendor.order.nothingToDo')}</p>
        ) : mine.length === 0 ? (
          <p className="text-sm text-text-muted-strong">{t('vendor.order.cannotAct')}</p>
        ) : (
          <div className="grid gap-4 md:grid-cols-2" data-testid="order-actions">
            {mine.map((a) => (
              <ActionForm key={a} action={a} t={t} hidden={hidden} />
            ))}
          </div>
        )}
      </Card>

      <Card title={t('vendor.order.items')}>
        <Table head={[t('vendor.order.item'), t('vendor.order.qty'), t('vendor.order.unitPrice'), t('vendor.order.discount'), t('vendor.order.lineTotal')]}>
          {order.items.map((i, n) => (
            <tr key={`${i.variant_uuid ?? n}`} data-testid="order-item">
              <td className={td}>
                <span dir="auto">{i.name ?? '—'}</span>
                {Object.keys(i.variant).length ? (
                  <p className="text-xs text-text-muted-strong" dir="auto">
                    {Object.entries(i.variant)
                      .map(([k, v]) => `${k}: ${String(v)}`)
                      .join(' · ')}
                  </p>
                ) : null}
              </td>
              <td className={td}>{num(i.qty, locale)}</td>
              <td className={td}>{money(i.unit_price, locale)}</td>
              <td className={td}>{i.discount.amount ? money(i.discount, locale) : '—'}</td>
              <td className={td}>{money(i.line_total, locale)}</td>
            </tr>
          ))}
        </Table>
        <dl className="grid max-w-sm gap-1 justify-self-end text-sm">
          <Row term={t('vendor.order.subtotal')}>{money(order.totals.subtotal, locale)}</Row>
          {order.totals.discount.amount ? <Row term={t('vendor.order.discount')}>{money(order.totals.discount, locale)}</Row> : null}
          {order.totals.delivery_fee.amount ? <Row term={t('vendor.order.deliveryFee')}>{money(order.totals.delivery_fee, locale)}</Row> : null}
          {order.totals.stars_discount.amount ? (
            <Row term={t('vendor.order.starsDiscount')}>{money(order.totals.stars_discount, locale)}</Row>
          ) : null}
          <Row term={t('vendor.order.total')} strong>
            <span data-testid="order-total">{money(order.totals.total, locale)}</span>
          </Row>
        </dl>
      </Card>

      {order.delivery_address ? (
        <Card title={t('vendor.order.address')}>
          <dl className="grid gap-1 text-sm" data-testid="delivery-address">
            <Row term={t('vendor.order.recipient')}>
              <span dir="auto">{order.delivery_address.recipient_name}</span> · <Ltr>{order.delivery_address.recipient_phone}</Ltr>
            </Row>
            <Row term={t('vendor.order.landmark')}>
              <span dir="auto">{order.delivery_address.landmark}</span>
            </Row>
            {order.delivery_address.address_line ? (
              <Row term={t('vendor.order.address')}>
                <span dir="auto">{order.delivery_address.address_line}</span>
              </Row>
            ) : null}
          </dl>
          <a
            href={mapUrl(order.delivery_address.lat, order.delivery_address.lng)}
            target="_blank"
            rel="noopener noreferrer"
            className="text-sm font-medium text-primary-dark underline"
          >
            {t('vendor.order.map')}
          </a>
        </Card>
      ) : null}

      {delivers ? (
        <Card title={t('vendor.deliveryJob.title')}>
          <DeliveryPanel t={t} locale={locale} order={order} job={job} drivers={drivers} fulfil={fulfil} hidden={hidden} />
        </Card>
      ) : null}

      {order.refunds.length ? (
        <Card title={t('vendor.order.refunds')}>
          <ul className="grid gap-1 text-sm">
            {order.refunds.map((r) => (
              <li key={r.uuid} className="flex flex-wrap items-center gap-2">
                {money(r.amount, locale)} <Status t={t} value={r.status} prefix="vendor.refundStatus" />
              </li>
            ))}
          </ul>
        </Card>
      ) : null}

      {order.history?.length ? (
        <Card title={t('vendor.order.history')}>
          <ol className="grid gap-2 text-sm" data-testid="order-history">
            {order.history.map((h, i) => (
              <li key={i} className="flex flex-wrap items-baseline gap-x-2">
                <span className="font-medium">{label(t, 'vendor.orderStatus', h.status)}</span>
                <span className="text-text-muted-strong">{t('vendor.order.by', { actor: label(t, 'vendor.actor', h.actor) })}</span>
                <span className="text-text-muted-strong">{dateTime(h.at, locale)}</span>
                {h.reason ? (
                  <span className="basis-full" dir="auto">
                    {h.reason}
                  </span>
                ) : null}
              </li>
            ))}
          </ol>
        </Card>
      ) : null}
    </>
  );
}

function Row({ term, children, strong }: { term: string; children: ReactNode; strong?: boolean }) {
  return (
    <div className={`flex flex-wrap justify-between gap-x-4 ${strong ? 'font-bold' : ''}`}>
      <dt className={strong ? '' : 'text-text-muted-strong'}>{term}</dt>
      <dd>{children}</dd>
    </div>
  );
}

/** One button per allowed step; the steps that need a reason, a code or a return choice ask for it first. */
function ActionForm({ action, t, hidden }: { action: StoreOrderAction; t: Translator; hidden: Record<string, string> }) {
  const submit = t(`vendor.orderAction.${action}` as MessageKey);
  const danger = action === 'reject' || action === 'cancel' || action === 'reject-return';
  const values = { ...hidden, action };
  return (
    <Form
      action={orderAction}
      submit={submit}
      tone={danger ? 'danger' : action === 'accept' || action === 'pickup-confirm' || action === 'accept-return' ? 'primary' : 'secondary'}
      testId={`order-${action}-form`}
      className="grid content-start gap-3 rounded-md border border-border p-3"
    >
      <Hidden values={values} />
      {action === 'reject' ? (
        <>
          <Select
            label={t('vendor.order.reasonCode')}
            name="reason_code"
            required
            options={REJECT_REASONS.map((r) => ({ value: r, label: label(t, 'vendor.rejectReason', r) }))}
          />
          <Field label={t('vendor.order.reasonText')} name="reason" max={500} hint={t('vendor.order.reasonOtherHint')} />
        </>
      ) : null}
      {action === 'cancel' ? (
        <>
          <Select
            label={t('vendor.order.reasonCode')}
            name="reason_code"
            required
            options={CANCEL_REASONS.map((r) => ({ value: r, label: label(t, 'vendor.cancelReason', r) }))}
          />
          <Field label={t('vendor.order.reasonText')} name="reason" max={500} required hint={t('vendor.order.reasonTextHint')} />
        </>
      ) : null}
      {action === 'reject-return' ? (
        <Field label={t('vendor.order.reasonText')} name="reason" max={500} required hint={t('vendor.order.reasonTextHint')} />
      ) : null}
      {action === 'accept-return' ? (
        <>
          <Note>{t('vendor.order.returnHint')}</Note>
          <Checkbox label={t('vendor.order.restock')} name="restock" defaultChecked />
          <Field label={t('vendor.order.returnNote')} name="note" max={500} />
        </>
      ) : null}
      {action === 'pickup-confirm' ? (
        <Field
          label={t('vendor.order.pickupCode')}
          name="code"
          max={6}
          required
          ltr
          inputMode="numeric"
          autoComplete="off"
          hint={t('vendor.order.pickupCodeHint')}
        />
      ) : null}
    </Form>
  );
}

function DeliveryPanel({
  t,
  locale,
  order,
  job,
  drivers,
  fulfil,
  hidden,
}: {
  t: Translator;
  locale: Locale;
  order: StoreOrder;
  job: DeliveryJob | null;
  drivers: VendorDriver[];
  fulfil: boolean;
  hidden: Record<string, string>;
}) {
  const active = drivers.filter((d) => d.status === 'active');
  const courier = job?.courier
    ? job.courier.type === 'vendor'
      ? t('vendor.deliveryJob.ownDriver', { name: job.courier.name })
      : t('vendor.deliveryJob.platformCourier', { name: job.courier.name ?? '—' })
    : t('vendor.deliveryJob.noCourier');
  return (
    <div className="grid gap-3" data-testid="delivery-panel">
      {job ? (
        <dl className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
          <Row term={t('vendor.deliveryJob.status')}>
            <Status t={t} value={job.status} prefix="vendor.jobStatus" />
          </Row>
          <Row term={t('vendor.deliveryJob.courier')}>
            <span dir="auto" data-testid="delivery-courier">
              {courier}
            </span>
          </Row>
          <Row term={t('vendor.deliveryJob.cash')}>{money(job.cash_to_collect, locale)}</Row>
          <Row term={t('vendor.deliveryJob.fee')}>{money(job.fee, locale)}</Row>
          {job.distance_m !== null ? (
            <Row term={t('vendor.deliveryJob.distance')}>{t('vendor.deliveryJob.km', { km: num(Math.round(job.distance_m / 100) / 10, locale) })}</Row>
          ) : null}
        </dl>
      ) : (
        <p className="text-sm text-text-muted-strong">{t('vendor.deliveryJob.none')}</p>
      )}
      {job?.escalated && job.mode === 'platform' ? <Note>{t('vendor.deliveryJob.escalated')}</Note> : null}
      {fulfil && canAssign(order, job) ? (
        active.length ? (
          <Form
            action={assignDriver}
            submit={job?.courier ? t('vendor.deliveryJob.reassign') : t('vendor.deliveryJob.assign')}
            testId="assign-driver-form"
            className="grid max-w-md gap-3"
          >
            <Hidden values={hidden} />
            <Select
              label={t('vendor.deliveryJob.driver')}
              name="driver"
              required
              defaultValue={job?.courier?.type === 'vendor' ? job.courier.uuid : undefined}
              options={active.map((d) => ({
                value: d.uuid,
                label: `${d.name} · ${label(t, 'tracking.vehicle', d.vehicle_type)}${d.active_jobs ? ` · ${num(d.active_jobs, locale)}` : ''}`,
              }))}
            />
          </Form>
        ) : (
          <Note>{t('vendor.deliveryJob.noDrivers')}</Note>
        )
      ) : null}
      {fulfil && canRedispatch(order, job) ? (
        <Form action={redispatch} submit={t('vendor.deliveryJob.redispatch')} testId="redispatch-form" className="grid max-w-md gap-3">
          <Hidden values={hidden} />
          <Note>{t('vendor.deliveryJob.redispatchHint')}</Note>
        </Form>
      ) : null}
    </div>
  );
}
