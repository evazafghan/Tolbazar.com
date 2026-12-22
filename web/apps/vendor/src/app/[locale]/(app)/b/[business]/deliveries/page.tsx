import type { Metadata } from 'next';
import { Card, Empty, Ltr, PageHeader, Status, Table, inputClass, linkButton, td } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { dateTime, money } from '@/lib/format';
import { href, label, pickText, routeT } from '@/lib/locale';
import { JOB_STATUSES } from '@/lib/orders';

export const metadata: Metadata = { title: 'Deliveries' };

/** The business's deliveries: its own drivers' and TolBazar couriers' (VENDOR_WEB.md §2.3 "Orders"). */
export default async function Deliveries({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string }>;
  searchParams: Promise<{ status?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const sp = await searchParams;
  const status = (JOB_STATUSES as readonly string[]).includes(sp.status ?? '') ? sp.status : undefined;
  const jobs = await load(locale, (api) => api.deliveryJobs(b.uuid, { status }));

  return (
    <>
      <PageHeader title={t('vendor.deliveryJob.listTitle')} />
      <Card>
        <form method="get" className="flex flex-wrap items-end gap-3" role="search">
          <label className="grid gap-1 text-sm font-medium">
            {t('vendor.deliveryJob.status')}
            <select name="status" defaultValue={status ?? ''} className={inputClass}>
              <option value="">{t('vendor.order.allStatuses')}</option>
              {JOB_STATUSES.map((s) => (
                <option key={s} value={s}>
                  {label(t, 'vendor.jobStatus', s)}
                </option>
              ))}
            </select>
          </label>
          <button type="submit" className={linkButton}>
            {t('vendor.order.filter')}
          </button>
        </form>
        {jobs.length ? (
          <Table
            head={[
              t('vendor.deliveryJob.order'),
              t('vendor.deliveryJob.status'),
              t('vendor.deliveryJob.mode'),
              t('vendor.deliveryJob.courier'),
              t('vendor.order.store'),
              t('vendor.deliveryJob.dropoff'),
              t('vendor.deliveryJob.cash'),
              t('vendor.deliveryJob.created'),
            ]}
          >
            {jobs.map((j) => (
              <tr key={j.uuid} data-testid="delivery-row">
                <td className={td}>
                  {j.vendor_order ? (
                    <a href={href.order(locale, b.uuid, j.vendor_order.uuid)} className="font-medium text-primary-dark underline">
                      <Ltr>{j.vendor_order.number}</Ltr>
                    </a>
                  ) : (
                    '—'
                  )}
                </td>
                <td className={td}>
                  <Status t={t} value={j.status} prefix="vendor.jobStatus" />
                </td>
                <td className={td}>{j.mode === 'vendor' ? t('vendor.deliveryJob.modeVendor') : t('vendor.deliveryJob.modePlatform')}</td>
                <td className={td} dir="auto">
                  {j.courier?.name ?? '—'}
                </td>
                <td className={td}>{pickText(j.store.name, locale) ?? '—'}</td>
                <td className={td}>{j.dropoff.province?.name ?? '—'}</td>
                <td className={td}>{money(j.cash_to_collect, locale)}</td>
                <td className={td}>{dateTime(j.created_at, locale)}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={status ? t('vendor.deliveryJob.listNoneFound') : t('vendor.deliveryJob.listNone')} />
        )}
      </Card>
    </>
  );
}
