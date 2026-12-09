import type { VerticalDetails } from '@tolbazar/api-client';
import { formatNumber, type Locale, type Translator } from '@tolbazar/i18n';

/** Real estate, vehicle or handicraft details as a definition list (RATING_SYSTEM.md Part B). */
export function VerticalDetailsCard({ details: d, locale, t }: { details: VerticalDetails; locale: Locale; t: Translator }) {
  const n = (v: number) => formatNumber(v, locale);
  const yesNo = (v: boolean) => (v ? t('vertical.yes') : t('vertical.no'));
  const rows: Array<[string, string]> = [];
  if (d.vertical === 'real_estate') {
    rows.push([t('vertical.purpose'), t(`vertical.purposeValue.${d.purpose}`)]);
    rows.push([t('vertical.propertyType'), t(`vertical.propertyTypeValue.${d.property_type}`)]);
    rows.push([t('vertical.area'), t('vertical.areaValue', { area: n(d.area_m2) })]);
    if (d.rooms !== null) rows.push([t('vertical.rooms'), n(d.rooms)]);
    if (d.floor !== null) rows.push([t('vertical.floor'), n(d.floor)]);
    rows.push([t('vertical.deed'), d.has_deed && d.deed_type ? t(`vertical.deedValue.${d.deed_type}`) : d.has_deed ? t('vertical.yes') : t('vertical.noDeed')]);
    if (d.features.length) {
      rows.push([t('vertical.features'), d.features.map((f) => t(`vertical.feature.${f}` as never)).join('، ')]);
    }
  } else if (d.vertical === 'vehicles') {
    rows.push([t('vertical.make'), d.make]);
    rows.push([t('vertical.model'), d.model]);
    rows.push([t('vertical.year'), n(d.year)]);
    if (d.mileage_km !== null) rows.push([t('vertical.mileage'), t('vertical.mileageValue', { km: n(d.mileage_km) })]);
    rows.push([t('vertical.fuel'), t(`vertical.fuelValue.${d.fuel}`)]);
    rows.push([t('vertical.transmission'), t(`vertical.transmissionValue.${d.transmission}`)]);
    if (d.plate_province) rows.push([t('vertical.plate'), d.plate_province]);
    rows.push([t('vertical.customs'), yesNo(d.customs_cleared)]);
  } else {
    if (d.origin_province) rows.push([t('vertical.origin'), d.origin_province]);
    if (d.artisan_name) rows.push([t('vertical.artisan'), d.artisan_name]);
    rows.push([t('vertical.materials'), d.materials.join('، ')]);
    if (d.technique) rows.push([t('vertical.technique'), d.technique]);
    rows.push([t('vertical.handmade'), yesNo(d.handmade)]);
  }
  return (
    <section aria-labelledby="h-vertical" className="grid gap-2 rounded-lg bg-surface p-4 shadow-card" data-testid="vertical-details">
      <h2 id="h-vertical" className="text-md font-bold">
        {t(`vertical.title.${d.vertical}`)}
      </h2>
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
        {rows.map(([k, v]) => (
          <div key={k} className="contents">
            <dt className="text-text-muted-strong">{k}</dt>
            <dd className="font-medium">{v}</dd>
          </div>
        ))}
      </dl>
    </section>
  );
}
