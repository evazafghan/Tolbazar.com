import type { Metadata } from 'next';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, inputClass, linkButton, td } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { dateTime, money } from '@/lib/format';
import { href, label, pickText, query, routeT } from '@/lib/locale';
import { ORDER_STATUSES } from '@/lib/orders';

export const metadata: Metadata = { title: 'Orders' };

/** The business's orders, newest first, by status and store (VENDOR_WEB.md §2.3 "Orders"). */
export default async function Orders({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string }>;
  searchParams: Promise<{ status?: string; store?: string; cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const sp = await searchParams;
  const status = (ORDER_STATUSES as readonly string[]).includes(sp.status ?? '') ? sp.status : undefined;
  const store = typeof sp.store === 'string' && UUID.test(sp.store) ? sp.store : undefined;
  const cursor = typeof sp.cursor === 'string' ? sp.cursor.slice(0, 500) : undefined;
  const [page, stores] = await load(locale, (api) =>
    Promise.all([api.orders(b.uuid, { status, store, cursor, limit: 25 }), api.stores(b.uuid)]),
  );
  const next = page.meta.next_cursor ? `${href.orders(locale, b.uuid)}${query({ status, store, cursor: page.meta.next_cursor })}` : null;

  return (
    <>
      <PageHeader title={t('vendor.order.title')} />
      <Card>
        <form method="get" className="flex flex-wrap items-end gap-3" role="search">
          <label className="grid gap-1 text-sm font-medium">
            {t('vendor.order.status')}
            <select name="status" defaultValue={status ?? ''} className={inputClass}>
              <option value="">{t('vendor.order.allStatuses')}</option>
              {ORDER_STATUSES.map((s) => (
                <option key={s} value={s}>
                  {label(t, 'vendor.orderStatus', s)}
                </option>
              ))}
            </select>
          </label>
          {stores.length > 1 ? (
            <label className="grid gap-1 text-sm font-medium">
              {t('vendor.order.store')}
              <select name="store" defaultValue={store ?? ''} className={inputClass}>
                <option value="">{t('vendor.order.allStores')}</option>
                {stores.map((s) => (
                  <option key={s.uuid} value={s.uuid}>
                    {pickText(s.name, locale) ?? s.slug}
                  </option>
                ))}
              </select>
            </label>
          ) : null}
          <button type="submit" className={linkButton}>
            {t('vendor.order.filter')}
          </button>
        </form>
        {page.data.length ? (
          <Table
            head={[t('vendor.order.number'), t('vendor.order.status'), t('vendor.order.store'), t('vendor.order.method'), t('vendor.order.items'), t('vendor.order.total'), t('vendor.order.placed')]}
          >
            {page.data.map((o) => (
              <tr key={o.uuid} data-testid="order-row">
                <td className={td}>
                  <a href={href.order(locale, b.uuid, o.uuid)} className="font-medium text-primary-dark underline">
                    <Ltr>{o.number}</Ltr>
                  </a>
                  {o.accept_by ? (
                    <p className="text-xs text-text-muted-strong">{t('vendor.order.acceptBy', { time: dateTime(o.accept_by, locale) })}</p>
                  ) : null}
                </td>
                <td className={td}>
                  <Status t={t} value={o.status} prefix="vendor.orderStatus" />
                </td>
                <td className={td}>{o.store?.name ?? '—'}</td>
                <td className={td}>{label(t, 'vendor.fulfilment', o.fulfillment_method)}</td>
                <td className={td}>{o.items.reduce((n, i) => n + i.qty, 0)}</td>
                <td className={td}>{money(o.totals.total, locale)}</td>
                <td className={td}>{dateTime(o.created_at, locale)}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={status || store ? t('vendor.order.noneFound') : t('vendor.order.none')} />
        )}
        <NextPage href={next} t={t} />
      </Card>
    </>
  );
}
