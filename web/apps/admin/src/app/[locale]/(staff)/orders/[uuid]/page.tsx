import { ApiError } from '@tolbazar/api-client';
import { notFound } from 'next/navigation';
import { Card, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime, money } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

export default async function OrderPage({ params }: { params: Promise<{ locale: string; uuid: string }> }) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  const me = await currentStaff(locale);
  // The menu hides this page from other roles; an old link or bookmark gets a clear refusal, not an error page.
  if (!can(me.permissions, 'orders.view')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  if (!/^[0-9a-f-]{36}$/i.test(uuid)) notFound();
  const o = await load(locale, (api) => api.order(uuid)).catch((e) => {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });

  return (
    <>
      <PageHeader title={`${t('admin.orders.number')} ${o.number}`}>
        <Status t={t} value={o.status} prefix="orders.status" />
      </PageHeader>
      <Card>
        <dl className="grid gap-2 sm:grid-cols-2" data-testid="order-summary">
          <div>
            <dt className="text-xs text-text-muted-strong">{t('admin.orders.customer')}</dt>
            <dd className="text-sm font-medium">
              {o.customer ? (
                <a href={href.user(locale, o.customer.uuid)} className="text-primary-dark underline">
                  {o.customer.name ?? o.customer.uuid}
                </a>
              ) : (
                '—'
              )}
              {o.customer?.phone ? (
                <span className="ms-2">
                  <Ltr>{o.customer.phone}</Ltr>
                </span>
              ) : null}
            </dd>
          </div>
          <div>
            <dt className="text-xs text-text-muted-strong">{t('admin.orders.placedAt')}</dt>
            <dd className="text-sm font-medium">{dateTime(o.placed_at, locale)}</dd>
          </div>
          <div>
            <dt className="text-xs text-text-muted-strong">{t('admin.orders.payment')}</dt>
            <dd className="text-sm font-medium">{label(t, 'checkout', o.payment_method)}</dd>
          </div>
          <div>
            <dt className="text-xs text-text-muted-strong">{t('admin.orders.total')}</dt>
            <dd className="text-sm font-bold">{money(o.totals.total, locale)}</dd>
          </div>
        </dl>
      </Card>
      {o.vendor_orders.map((vo) => (
        <Card key={vo.uuid} title={`${vo.store?.name ?? '—'} · ${vo.number}`}>
          <div className="flex flex-wrap gap-4 text-sm">
            <Status t={t} value={vo.status} prefix="orders.voStatus" />
            <span>
              {t('admin.orders.total')}: <strong>{money(vo.totals.total, locale)}</strong>
            </span>
            <span>
              {t('admin.orders.commission')}: <strong>{money(vo.commission, locale)}</strong>
            </span>
          </div>
          <Table head={[t('admin.col.name'), '×', t('admin.col.amount')]}>
            {vo.items.map((it, i) => (
              <tr key={`${it.variant_uuid}-${i}`}>
                <td className={td}>{it.name}</td>
                <td className={`${td} tabular-nums`}>{it.qty}</td>
                <td className={`${td} tabular-nums`}>{money(it.line_total, locale)}</td>
              </tr>
            ))}
          </Table>
          <h3 className="text-md font-bold">{t('admin.orders.history')}</h3>
          <ol className="grid gap-1" data-testid="order-history">
            {vo.history.map((h, i) => (
              <li key={i} className="text-sm">
                <span className="font-medium">{label(t, 'orders.voStatus', h.status)}</span>
                {h.actor ? <span className="text-text-muted-strong"> · {t('admin.orders.by', { actor: h.actor })}</span> : null}
                <span className="text-text-muted-strong"> · {dateTime(h.at, locale)}</span>
                {h.reason ? <span className="block text-xs">{h.reason}</span> : null}
              </li>
            ))}
          </ol>
        </Card>
      ))}
    </>
  );
}
