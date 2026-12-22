import type { Province } from '@tolbazar/api-client';
import type { MessageKey, Translator } from '@tolbazar/i18n';
import { label } from '@/lib/locale';
import { DEED_TYPES, ENQUIRY_ONLY, FEATURES, FUELS, PROPERTY_TYPES, PURPOSES, TRANSMISSIONS, type Vertical } from '@/lib/verticals';
import { Checkbox, Field, Note, Select } from './Field';

type Details = Record<string, unknown> | null | undefined;
const str = (v: unknown) => (typeof v === 'string' || typeof v === 'number' ? String(v) : '');

/**
 * The details a property, vehicle or handicraft needs (create and edit). Inputs are named `details.<field>`, the
 * same keys the API names in a validation problem, so the form marks the right field.
 */
export function VerticalFields({ t, vertical, details, provinces }: { t: Translator; vertical: Vertical; details?: Details; provinces: Province[] }) {
  const d = details ?? {};
  const optional = t('vendor.field.optional');
  const options = (prefix: string, values: readonly string[]) => values.map((v) => ({ value: v, label: label(t, prefix, v) }));
  const provinceOptions = provinces.map((p) => ({ value: p.code, label: p.name }));
  const yesNo = (name: string, text: string, value: unknown) => (
    <Select label={text} name={name} required defaultValue={value === true ? '1' : value === false ? '0' : ''} options={[{ value: '1', label: t('vertical.yes') }, { value: '0', label: t('vertical.no') }]} />
  );

  return (
    <fieldset className="grid gap-3 rounded-md border border-border p-3" data-testid="vertical-fields">
      <legend className="px-1 text-sm font-bold">{t(`vertical.title.${vertical}` as MessageKey)}</legend>
      {ENQUIRY_ONLY.includes(vertical) ? <Note>{t('vendor.vertical.enquiryOnly')}</Note> : null}
      {vertical === 'real_estate' ? (
        <>
          <div className="grid gap-3 sm:grid-cols-2">
            <Select label={t('vendor.vertical.purpose')} name="details.purpose" required defaultValue={str(d.purpose) || 'sale'} options={options('vertical.purposeValue', PURPOSES)} />
            <Select label={t('vertical.propertyType')} name="details.property_type" required defaultValue={str(d.property_type)} options={options('vertical.propertyTypeValue', PROPERTY_TYPES)} />
            <Field label={t('vendor.vertical.areaM2')} name="details.area_m2" required ltr inputMode="numeric" max={9} defaultValue={str(d.area_m2)} />
            <Field label={t('vertical.rooms')} optional={optional} name="details.rooms" ltr inputMode="numeric" max={3} defaultValue={str(d.rooms)} />
            <Field label={t('vertical.floor')} optional={optional} name="details.floor" ltr max={4} defaultValue={str(d.floor)} />
            {yesNo('details.has_deed', t('vendor.vertical.hasDeed'), d.has_deed)}
            <Select label={t('vendor.vertical.deedType')} name="details.deed_type" defaultValue={str(d.deed_type)} options={options('vertical.deedValue', DEED_TYPES)} />
          </div>
          <fieldset className="grid gap-1">
            <legend className="mb-1 text-sm font-medium">{t('vertical.features')}</legend>
            <div className="grid gap-x-4 sm:grid-cols-3">
              {FEATURES.map((f) => (
                <label key={f} className="flex min-h-11 items-center gap-3 text-sm">
                  <input
                    type="checkbox"
                    name="details.features"
                    value={f}
                    defaultChecked={Array.isArray(d.features) && d.features.includes(f)}
                    className="size-5 shrink-0 accent-primary"
                  />
                  {label(t, 'vertical.feature', f)}
                </label>
              ))}
            </div>
          </fieldset>
        </>
      ) : null}
      {vertical === 'vehicles' ? (
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label={t('vertical.make')} name="details.make" required max={40} defaultValue={str(d.make)} />
          <Field label={t('vertical.model')} name="details.model" required max={60} defaultValue={str(d.model)} />
          <Field label={t('vertical.year')} name="details.year" required ltr inputMode="numeric" max={4} defaultValue={str(d.year)} />
          <Field label={t('vendor.vertical.mileageKm')} optional={optional} name="details.mileage_km" ltr inputMode="numeric" max={9} defaultValue={str(d.mileage_km)} />
          <Select label={t('vertical.fuel')} name="details.fuel" required defaultValue={str(d.fuel)} options={options('vertical.fuelValue', FUELS)} />
          <Select label={t('vertical.transmission')} name="details.transmission" required defaultValue={str(d.transmission)} options={options('vertical.transmissionValue', TRANSMISSIONS)} />
          <Select label={t('vertical.plate')} name="details.plate_province" defaultValue={str(d.plate_province)} options={provinceOptions} />
          {yesNo('details.customs_cleared', t('vertical.customs'), d.customs_cleared)}
          <Field label={t('vendor.vertical.vin')} optional={optional} name="details.vin" ltr max={17} defaultValue={str(d.vin)} />
        </div>
      ) : null}
      {vertical === 'handicrafts' ? (
        <div className="grid gap-3 sm:grid-cols-2">
          <Select label={t('vertical.origin')} name="details.origin_province" defaultValue={str(d.origin_province)} options={provinceOptions} />
          <Field label={t('vertical.artisan')} optional={optional} name="details.artisan_name" max={80} defaultValue={str(d.artisan_name)} />
          <Field
            label={t('vertical.materials')}
            name="details.materials"
            required
            max={400}
            hint={t('vendor.vertical.materialsHint')}
            defaultValue={Array.isArray(d.materials) ? d.materials.join(t.locale === 'en' ? ', ' : '، ') : ''}
          />
          <Field label={t('vertical.technique')} optional={optional} name="details.technique" max={80} defaultValue={str(d.technique)} />
          <div className="sm:col-span-2">
            <Checkbox label={t('vendor.vertical.handmadeConfirm')} name="details.handmade" defaultChecked={d.handmade === true} />
          </div>
        </div>
      ) : null}
    </fieldset>
  );
}

/** The saved details, read-only (a product being reviewed or archived, or a role that cannot edit). */
export function VerticalSummary({ t, vertical, details }: { t: Translator; vertical: Vertical; details: Details }) {
  if (!details) return null;
  const yes = (v: unknown) => (v === true ? t('vertical.yes') : v === false ? t('vertical.no') : '—');
  const rows: [string, string][] =
    vertical === 'real_estate'
      ? [
          [t('vendor.vertical.purpose'), label(t, 'vertical.purposeValue', str(details.purpose))],
          [t('vertical.propertyType'), label(t, 'vertical.propertyTypeValue', str(details.property_type))],
          [t('vendor.vertical.areaM2'), str(details.area_m2) || '—'],
          [t('vertical.rooms'), str(details.rooms) || '—'],
          [t('vendor.vertical.hasDeed'), yes(details.has_deed)],
        ]
      : vertical === 'vehicles'
        ? [
            [t('vertical.make'), str(details.make) || '—'],
            [t('vertical.model'), str(details.model) || '—'],
            [t('vertical.year'), str(details.year) || '—'],
            [t('vertical.fuel'), label(t, 'vertical.fuelValue', str(details.fuel))],
            [t('vertical.customs'), yes(details.customs_cleared)],
          ]
        : [
            [t('vertical.materials'), Array.isArray(details.materials) ? details.materials.join(t.locale === 'en' ? ', ' : '، ') : '—'],
            [t('vertical.artisan'), str(details.artisan_name) || '—'],
            [t('vertical.handmade'), yes(details.handmade)],
          ];
  return (
    <>
      {rows.map(([k, v]) => (
        <div key={k} className="contents">
          <dt className="text-text-muted-strong">{k}</dt>
          <dd dir="auto">{v}</dd>
        </div>
      ))}
    </>
  );
}
