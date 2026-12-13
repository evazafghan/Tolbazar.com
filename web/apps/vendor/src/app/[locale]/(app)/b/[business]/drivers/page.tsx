import type { Metadata } from 'next';
import { Field, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, Ltr, PageHeader, Status } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { dateTime, num } from '@/lib/format';
import { label, routeT } from '@/lib/locale';
import { addDriver, updateDriver } from '@/lib/order-actions';
import { VEHICLES } from '@/lib/orders';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Drivers' };

/**
 * The business's own drivers (`vendor_drivers`), who deliver its "own delivery" orders through the driver app.
 * Never TolBazar's couriers (`drivers`): CLAUDE.md rule 7.
 */
export default async function Drivers({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const manage = can(b.my_role, 'delivery.drivers.manage') && b.status === 'approved';
  const drivers = await load(locale, (api) => api.drivers(b.uuid));
  const vehicles = VEHICLES.map((v) => ({ value: v, label: label(t, 'tracking.vehicle', v) }));

  return (
    <>
      <PageHeader title={t('vendor.driver.title')} />
      <p className="max-w-prose text-sm text-text-muted-strong">{t('vendor.driver.intro')}</p>

      <Card>
        {drivers.length ? (
          <ul className="grid gap-3">
            {drivers.map((d) => (
              <li key={d.uuid} className="grid gap-3 rounded-md border border-border p-3" data-testid="driver-row">
                <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                  <span className="font-bold" dir="auto">
                    {d.name}
                  </span>
                  {d.phone ? <Ltr>{d.phone}</Ltr> : null}
                  <span>{label(t, 'tracking.vehicle', d.vehicle_type)}</span>
                  <Status t={t} value={d.status} prefix="vendor.driverStatus" />
                  <span>
                    {t('vendor.driver.activeJobs')}: {num(d.active_jobs, locale)}
                  </span>
                  {d.last_location_at ? (
                    <span className="text-text-muted-strong">
                      {t('vendor.driver.lastSeen')}: {dateTime(d.last_location_at, locale)}
                    </span>
                  ) : null}
                </div>
                {manage ? (
                  <div className="flex flex-wrap items-end gap-3">
                    <details className="min-w-0 flex-1">
                      <summary className="cursor-pointer text-sm font-medium text-primary-dark underline">{t('vendor.driver.edit')}</summary>
                      <Form action={updateDriver} submit={t('vendor.driver.save')} testId="driver-edit-form" className="mt-3 grid max-w-md gap-3">
                        <Hidden values={{ locale, business: b.uuid, driver: d.uuid }} />
                        <Field label={t('vendor.driver.name')} name="name" defaultValue={d.name} required max={120} />
                        <Select label={t('vendor.driver.vehicle')} name="vehicle_type" required defaultValue={d.vehicle_type} options={vehicles} />
                      </Form>
                    </details>
                    <Form
                      action={updateDriver}
                      submit={d.status === 'active' ? t('vendor.driver.deactivate') : t('vendor.driver.activate')}
                      tone={d.status === 'active' ? 'danger' : 'secondary'}
                      testId="driver-status-form"
                      className="grid gap-2"
                    >
                      <Hidden values={{ locale, business: b.uuid, driver: d.uuid, status: d.status === 'active' ? 'inactive' : 'active' }} />
                    </Form>
                  </div>
                ) : null}
              </li>
            ))}
          </ul>
        ) : (
          <Empty text={t('vendor.driver.none')} />
        )}
      </Card>

      {manage ? (
        <Card title={t('vendor.driver.add')}>
          <Form action={addDriver} submit={t('vendor.driver.add')} testId="driver-add-form" className="grid max-w-md gap-3" resetOnSuccess>
            <Hidden values={{ locale, business: b.uuid }} />
            <Field label={t('vendor.driver.name')} name="name" required max={120} />
            <Field label={t('vendor.driver.phone')} name="phone" type="tel" required ltr inputMode="tel" autoComplete="off" max={32} />
            <Select label={t('vendor.driver.vehicle')} name="vehicle_type" required defaultValue="motorcycle" options={vehicles} />
          </Form>
        </Card>
      ) : null}
    </>
  );
}
