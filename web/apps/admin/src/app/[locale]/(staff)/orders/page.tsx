import type { OrderQuery } from '@tolbazar/api-client';
import { buttonClass } from '@tolbazar/ui';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, inputClass, td } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime, isYmd, money } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

const STATUSES = ['pending_payment', 'in_progress', 'partially_completed', 'completed', 'cancelled'] as const;

export default async function OrdersPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<Record<string, string | undefined>> }) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  // The menu hides this page from other roles; an old link or bookmark gets a clear refusal, not an error page.
  if (!can(me.permissions, 'orders.view')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  const sp = await searchParams;
  const query: OrderQuery = {
    q: sp.q?.slice(0, 60),
    status: (STATUSES as readonly string[]).includes(sp.status ?? '') ? (sp.status as OrderQuery['status']) : undefined,
    from: isYmd(sp.from) ? sp.from : undefined,
    to: isYmd(sp.to) ? sp.to : undefined,
    customer: sp.customer && /^[0-9a-f-]{36}$/i.test(sp.customer) ? sp.customer : undefined,
  };
  const page = await load(locale, (api) => api.orders({ ...query, cursor: sp.cursor?.slice(0, 500) }));
  const keep = { q: query.q, status: query.status, from: query.from, to: query.to, customer: query.customer };

  return (
    <>
      <PageHeader title={t('admin.orders.title')} />
      <form method="get" role="search" className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-4 shadow-card">
        <label className="grid min-w-0 flex-1 gap-1 text-sm">
          {t('admin.users.search')}
          <input type="search" name="q" defaultValue={query.q} placeholder={t('admin.orders.searchHint')} className={inputClass} dir="auto" />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.users.status')}
          <select name="status" defaultValue={query.status ?? ''} className={inputClass}>
            <option value="">{t('admin.orders.anyStatus')}</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {label(t, 'orders.status', s)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.reports.from')}
          <input type="date" name="from" defaultValue={query.from} className={inputClass} dir="ltr" />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.reports.to')}
          <input type="date" name="to" defaultValue={query.to} className={inputClass} dir="ltr" />
        </label>
        <button type="submit" className={buttonClass('primary', 'sm')}>
          {t('admin.users.search')}
        </button>
      </form>
      <Card>
        {page.data.length === 0 ? (
          <Empty text={t('admin.area.empty')} />
        ) : (
          <Table head={[t('admin.orders.number'), t('admin.orders.customer'), t('admin.orders.stores'), t('admin.orders.total'), t('admin.users.status'), t('admin.orders.placedAt')]}>
            {page.data.map((o) => (
              <tr key={o.uuid}>
                <td className={td}>
                  <a href={href.order(locale, o.uuid)} className="font-medium text-primary-dark underline">
                    <Ltr>{o.number}</Ltr>
                  </a>
                </td>
                <td className={td}>
                  {o.customer?.name ?? '—'}
                  {o.customer?.phone ? (
                    <span className="block text-xs text-text-muted-strong">
                      <Ltr>{o.customer.phone}</Ltr>
                    </span>
                  ) : null}
                </td>
                <td className={td}>{o.vendor_orders.map((v) => v.store?.name ?? '—').join('، ')}</td>
                <td className={`${td} tabular-nums`}>{money(o.totals.total, locale)}</td>
                <td className={td}>
                  <Status t={t} value={o.status} prefix="orders.status" />
                </td>
                <td className={td}>{dateTime(o.placed_at, locale)}</td>
              </tr>
            ))}
          </Table>
        )}
        <NextPage t={t} href={page.meta.next_cursor ? href.orders(locale, { ...keep, cursor: page.meta.next_cursor }) : null} />
      </Card>
    </>
  );
}
