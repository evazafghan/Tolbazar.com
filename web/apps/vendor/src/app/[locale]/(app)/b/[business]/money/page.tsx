import { randomUUID } from 'node:crypto';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Field, Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { dateTime, money, num } from '@/lib/format';
import { href, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { requestPayout } from '@/lib/team-actions';

export const metadata: Metadata = { title: 'Money' };

/**
 * The business's statement and payouts, read from the Finance ledger (FINANCE_ENGINE.md). The site shows only what
 * the API computed; it never works out amounts itself. Only the owner may ask for a payout.
 */
export default async function Money({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  // Staff never see this section (the API would answer 403): the same 404 as an unknown page.
  if (!can(b.my_role, 'finance.view')) notFound();
  const [statement, payouts] = await load(locale, (api) => Promise.all([api.statement(b.uuid), api.payouts(b.uuid)]));
  const available = statement.available_for_payout;
  const owner = can(b.my_role, 'finance.payouts');

  const tile = (title: string, value: string, testId: string, hint?: string) => (
    <div className="grid gap-1 rounded-md border border-border p-3">
      <span className="text-sm text-text-muted-strong">{title}</span>
      <span className="text-xl font-bold" data-testid={testId}>
        {value}
      </span>
      {hint ? <span className="text-xs text-text-muted-strong">{hint}</span> : null}
    </div>
  );

  return (
    <>
      <PageHeader title={t('vendor.money.title')} />
      <p className="max-w-prose text-sm text-text-muted-strong">{t('vendor.money.intro')}</p>

      <section className="grid gap-3 sm:grid-cols-3" aria-label={t('vendor.money.title')}>
        {tile(t('vendor.money.available'), money(available, locale), 'money-available')}
        {tile(t('vendor.money.payable'), money(statement.payable, locale), 'money-payable')}
        {tile(t('vendor.money.commissionOwed'), money(statement.commission_owed, locale), 'money-owed', t('vendor.money.commissionOwedHint'))}
      </section>

      <Card>
        <dl className="grid gap-2 text-sm sm:grid-cols-4">
          {(
            [
              ['vendor.money.completedOrders', num(statement.totals.completed_orders, locale)],
              ['vendor.money.sales', money(statement.totals.sales, locale)],
              ['vendor.money.commission', money(statement.totals.commission, locale)],
              ['vendor.money.paidOut', money(statement.totals.paid_out, locale)],
            ] as const
          ).map(([k, v]) => (
            <div key={k} className="grid gap-1">
              <dt className="text-text-muted-strong">{t(k)}</dt>
              <dd className="font-medium">{v}</dd>
            </div>
          ))}
        </dl>
      </Card>

      <Card title={t('vendor.money.request')}>
        {!owner ? (
          <Note>{t('vendor.money.ownerOnly')}</Note>
        ) : available.amount <= 0 ? (
          <Note>{t('vendor.money.nothingAvailable')}</Note>
        ) : (
          <Form action={requestPayout} submit={t('vendor.money.send')} testId="payout-form" className="grid max-w-md gap-3" resetOnSuccess>
            <Hidden values={{ locale, business: b.uuid, nonce: randomUUID() }} />
            <Field
              label={t('vendor.money.amountAfn')}
              name="amount"
              required
              ltr
              inputMode="decimal"
              max={20}
              hint={t('vendor.money.requestHint', { amount: money(available, locale) })}
            />
            <Field label={t('vendor.money.note')} name="note" max={500} optional={t('vendor.field.optional')} />
          </Form>
        )}
      </Card>

      <Card title={t('vendor.money.payoutsTitle')}>
        {payouts.length ? (
          <Table head={[t('vendor.money.requested'), t('vendor.money.amount'), t('vendor.order.status'), t('vendor.money.netted'), t('vendor.money.reference')]}>
            {payouts.map((p) => (
              <tr key={p.uuid} data-testid="payout-row">
                <td className={td}>{dateTime(p.created_at, locale)}</td>
                <td className={td}>{money(p.amount, locale)}</td>
                <td className={td}>
                  <Status t={t} value={p.status} prefix="vendor.payoutStatus" />
                  {p.rejection_reason ? (
                    <p className="mt-1 text-xs text-danger" dir="auto">
                      {t('vendor.money.rejected', { reason: p.rejection_reason })}
                    </p>
                  ) : null}
                </td>
                <td className={td}>{p.netted ? money(p.netted, locale) : '—'}</td>
                <td className={td}>{p.payment_reference ? <Ltr>{p.payment_reference}</Ltr> : '—'}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={t('vendor.money.noPayouts')} />
        )}
      </Card>

      <Card title={t('vendor.money.salesTitle')}>
        {statement.sales.length ? (
          <Table head={[t('vendor.money.order'), t('vendor.money.sales'), t('vendor.money.commission'), t('vendor.money.settled')]}>
            {statement.sales.map((s) => (
              <tr key={s.vendor_order_uuid} data-testid="sale-row">
                <td className={td}>
                  <a href={href.order(locale, b.uuid, s.vendor_order_uuid)} className="text-primary-dark underline">
                    {t('vendor.money.order')}
                  </a>
                </td>
                <td className={td}>{money(s.sales, locale)}</td>
                <td className={td}>{money(s.commission, locale)}</td>
                <td className={td}>{dateTime(s.settled_at, locale)}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={t('vendor.money.noSales')} />
        )}
      </Card>
    </>
  );
}
