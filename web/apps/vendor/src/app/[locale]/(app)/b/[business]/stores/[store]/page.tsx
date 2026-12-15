import { ApiError, type DeliverySettings, type VendorStore } from '@tolbazar/api-client';
import type { MessageKey, Translator } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Checkbox, Field, Note, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { StoreFields } from '@/components/StoreFields';
import { Card, Hidden, PageHeader, Status } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { saveDeliverySettings, saveHours, setStoreStatus, updateStore } from '@/lib/catalog-actions';
import { href, joinList, label, pickText, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { removeStoreStaff, setStoreStaff } from '@/lib/team-actions';
import { minorToInput } from '@/lib/text';

export const metadata: Metadata = { title: 'Store' };

/** One store: open or pause it, its details, opening hours and its own delivery (VENDOR_WEB.md §2.3 "Stores"). */
export default async function StorePage({ params }: { params: Promise<{ locale: string; business: string; store: string }> }) {
  const { locale, t } = await routeT(params);
  const { business, store: storeId } = await params;
  const b = await currentBusiness(locale, business);
  if (!UUID.test(storeId)) notFound();
  const manage = can(b.my_role, 'stores.manage');
  const [store, delivery, provinces, staff, members] = await load(locale, async (api) => {
    try {
      return await Promise.all([
        api.store(b.uuid, storeId),
        api.deliverySettings(b.uuid, storeId),
        manage ? api.provinces() : Promise.resolve([]),
        api.storeStaff(b.uuid, storeId),
        // Managing a store implies seeing the team (owner, manager): the members a role can be given to.
        manage ? api.members(b.uuid) : Promise.resolve([]),
      ]);
    } catch (e) {
      // Another business's store answers 404 (CLAUDE.md rule 8).
      if (e instanceof ApiError && e.status === 404) notFound();
      throw e;
    }
  });
  const hidden = { locale, business: b.uuid, store: store.uuid };
  const name = pickText(store.name, locale) ?? store.slug;
  const closed = store.status === 'closed';

  return (
    <>
      <PageHeader title={name}>
        <a href={href.stock(locale, b.uuid, store.uuid)} className="text-sm font-medium text-primary-dark underline">
          {t('vendor.stock.title')}
        </a>
      </PageHeader>

      <Card title={t('vendor.store.status')}>
        <p className="flex flex-wrap items-center gap-2 text-sm">
          <Status t={t} value={store.status} prefix="vendor.storeStatus" />
          <span>{label(t, 'vendor.storeStatusHint', store.status)}</span>
        </p>
        <p className="text-sm text-text-muted-strong">
          {t('vendor.store.methods', {
            methods: joinList(t, store.fulfillment_methods.map((m) => label(t, 'vendor.fulfilment', m))) || t('vendor.store.noMethods'),
          })}
        </p>
        {manage && !closed ? (
          <div className="flex flex-wrap gap-3">
            {store.status !== 'active' ? (
              <Form action={setStoreStatus} submit={t('vendor.store.open')} testId="store-open-form" className="grid gap-2">
                <Hidden values={{ ...hidden, status: 'active' }} />
              </Form>
            ) : (
              <Form action={setStoreStatus} submit={t('vendor.store.pause')} tone="secondary" testId="store-pause-form" className="grid gap-2">
                <Hidden values={{ ...hidden, status: 'paused' }} />
              </Form>
            )}
          </div>
        ) : null}
        {closed ? <Note>{t('vendor.store.closedNote')}</Note> : null}
      </Card>

      <Card title={t('vendor.store.hours')}>
        <HoursEditor t={t} store={store} manage={manage && !closed} hidden={hidden} />
      </Card>

      <Card title={t('vendor.store.delivery')}>
        <DeliveryEditor t={t} settings={delivery} manage={manage && !closed} hidden={hidden} />
      </Card>

      <Card title={t('vendor.store.details')}>
        {manage && !closed ? (
          <Form action={updateStore} submit={t('vendor.form.save')} testId="store-details-form">
            <Hidden values={hidden} />
            <StoreFields t={t} provinces={provinces} store={store} />
          </Form>
        ) : (
          <dl className="grid gap-1 text-sm">
            <dt className="text-text-muted-strong">{t('vendor.field.address_text')}</dt>
            <dd>{store.address_text ?? '—'}</dd>
            <dt className="text-text-muted-strong">{t('vendor.field.phone')}</dt>
            <dd dir="ltr" className="text-start">
              {store.phone ?? '—'}
            </dd>
          </dl>
        )}
      </Card>

      <Card title={t('vendor.storeStaff.title')}>
        {staff.length ? (
          <ul className="grid gap-2">
            {staff.map((p) => (
              <li key={p.member_uuid} className="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm" data-testid="store-staff-row">
                <span className="font-medium" dir="auto">
                  {p.user?.name ?? p.user?.phone ?? t('vendor.team.noName')}
                </span>
                <span>{label(t, 'vendor.storeRole', p.store_role)}</span>
                <span className="text-text-muted-strong">{label(t, 'vendor.role', p.business_role)}</span>
                {manage ? (
                  <Form action={removeStoreStaff} submit={t('vendor.storeStaff.remove')} tone="danger" testId="store-staff-remove-form">
                    <Hidden values={{ ...hidden, member: p.member_uuid }} />
                  </Form>
                ) : null}
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-sm text-text-muted-strong">{t('vendor.storeStaff.none')}</p>
        )}
        {manage ? (
          <Form action={setStoreStaff} submit={t('vendor.storeStaff.assign')} testId="store-staff-form" className="mt-4 grid max-w-md gap-3">
            <Hidden values={hidden} />
            <Select
              label={t('vendor.storeStaff.member')}
              name="member"
              required
              hint={t('vendor.storeStaff.onlyActive')}
              options={members
                .filter((m) => m.status === 'active')
                .map((m) => ({ value: m.uuid, label: `${m.user?.name ?? m.user?.phone ?? m.uuid} (${label(t, 'vendor.role', m.role)})` }))}
            />
            <Select
              label={t('vendor.storeStaff.role')}
              name="role"
              required
              defaultValue="cashier"
              options={(['manager', 'cashier', 'packer'] as const).map((r) => ({ value: r, label: label(t, 'vendor.storeRole', r) }))}
            />
          </Form>
        ) : null}
      </Card>

      {manage && !closed ? (
        <Card title={t('vendor.store.closeTitle')}>
          <p className="text-sm">{t('vendor.store.closeHint')}</p>
          <Form action={setStoreStatus} submit={t('vendor.store.close')} tone="danger" testId="store-close-form" className="grid gap-2">
            <Hidden values={{ ...hidden, status: 'closed' }} />
          </Form>
        </Card>
      ) : null}
    </>
  );
}

/** Seven rows, Saturday first (the Afghan week). A closing time before the opening time runs past midnight. */
function HoursEditor({ t, store, manage, hidden }: { t: Translator; store: VendorStore; manage: boolean; hidden: Record<string, string> }) {
  const day = (d: number) => store.hours.find((h) => h.weekday === d);
  const rows = [0, 1, 2, 3, 4, 5, 6].map((d) => {
    const h = day(d);
    return (
      <fieldset key={d} className="grid gap-2 border-b border-border pb-3 sm:grid-cols-[8rem_1fr_1fr_auto] sm:items-end" data-testid="hours-row">
        <legend className="sr-only">{t(`vendor.weekday.${d}` as MessageKey)}</legend>
        <p className="text-sm font-medium sm:pb-3" aria-hidden="true">
          {t(`vendor.weekday.${d}` as MessageKey)}
        </p>
        <Field label={t('vendor.store.opens')} name={`hours.${d}.opens_at`} type="time" ltr defaultValue={h?.opens_at ?? (h ? '' : '08:00')} />
        <Field label={t('vendor.store.closes')} name={`hours.${d}.closes_at`} type="time" ltr defaultValue={h?.closes_at ?? (h ? '' : '20:00')} />
        <Checkbox label={t('vendor.store.closedDay')} name={`hours.${d}.is_closed`} defaultChecked={h?.is_closed ?? false} />
      </fieldset>
    );
  });
  if (!manage) {
    return (
      <ul className="grid gap-1 text-sm">
        {[0, 1, 2, 3, 4, 5, 6].map((d) => {
          const h = day(d);
          return (
            <li key={d} className="flex justify-between gap-3">
              <span>{t(`vendor.weekday.${d}` as MessageKey)}</span>
              <span dir="ltr">{!h ? '—' : h.is_closed ? t('vendor.store.closedDay') : `${h.opens_at}–${h.closes_at}`}</span>
            </li>
          );
        })}
      </ul>
    );
  }
  return (
    <Form action={saveHours} submit={t('vendor.store.saveHours')} testId="hours-form">
      <Hidden values={hidden} />
      {store.hours.length < 7 ? <Note>{t('vendor.store.hoursMissing')}</Note> : null}
      {rows}
      <p className="text-xs text-text-muted-strong">{t('vendor.store.hoursHint')}</p>
    </Form>
  );
}

/** The store's own drivers (vendor drivers, not TolBazar's): whether it delivers, its fees and its range. */
function DeliveryEditor({
  t,
  settings,
  manage,
  hidden,
}: {
  t: Translator;
  settings: DeliverySettings;
  manage: boolean;
  hidden: Record<string, string>;
}) {
  const s = 'fee_mode' in settings ? settings : null;
  const df = (k: string) => t(`vendor.delivery.${k}` as MessageKey);
  const afn = df('afghani_hint');
  if (!manage) {
    return <p className="text-sm">{settings.is_enabled ? df('enabled') : df('disabled')}</p>;
  }
  return (
    <Form action={saveDeliverySettings} submit={t('vendor.form.save')} testId="delivery-form">
      <Hidden values={hidden} />
      <p className="text-sm text-text-muted-strong">{df('intro')}</p>
      <Checkbox label={df('is_enabled')} name="is_enabled" defaultChecked={settings.is_enabled} />
      <Select
        label={df('fee_mode')}
        name="fee_mode"
        required
        defaultValue={s?.fee_mode ?? 'flat'}
        options={[
          { value: 'flat', label: df('flat') },
          { value: 'by_distance', label: df('by_distance') },
        ]}
        hint={df('fee_mode_hint')}
      />
      <div className="grid gap-3 sm:grid-cols-3">
        <Field label={df('flat_fee')} name="flat_fee_amount" ltr inputMode="decimal" max={16} defaultValue={minorToInput(s?.flat_fee?.amount)} hint={afn} />
        <Field label={df('base_fee')} name="base_fee_amount" ltr inputMode="decimal" max={16} defaultValue={minorToInput(s?.base_fee?.amount)} hint={afn} />
        <Field label={df('per_km')} name="per_km_amount" ltr inputMode="decimal" max={16} defaultValue={minorToInput(s?.per_km?.amount)} hint={afn} />
      </div>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field
          label={df('free_over')}
          optional={t('vendor.field.optional')}
          name="free_over_amount"
          ltr
          inputMode="decimal"
          max={16}
          defaultValue={minorToInput(s?.free_over?.amount)}
          hint={df('free_over_hint')}
        />
        <Field label={df('max_distance_km')} name="max_distance_km" ltr inputMode="decimal" max={6} required defaultValue={s?.max_distance_km ?? ''} />
      </div>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={df('time_min')} name="delivery_time_min" ltr inputMode="numeric" max={5} required defaultValue={s?.delivery_time_min ?? ''} />
        <Field label={df('time_max')} name="delivery_time_max" ltr inputMode="numeric" max={5} required defaultValue={s?.delivery_time_max ?? ''} />
      </div>
    </Form>
  );
}
