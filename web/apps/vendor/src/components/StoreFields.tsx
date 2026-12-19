import type { Province, VendorStore } from '@tolbazar/api-client';
import type { MessageKey, Translator } from '@tolbazar/i18n';
import { minorToInput } from '@/lib/text';
import { Checkbox, Field, Select, Translatable } from './Field';

/** A store's details (create and edit). Location is typed as numbers: the site loads no map from another origin. */
export function StoreFields({ t, provinces, store }: { t: Translator; provinces: Province[]; store?: VendorStore }) {
  const sf = (k: string) => t(`vendor.storeField.${k}` as MessageKey);
  const languages = { ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') };
  const optional = t('vendor.field.optional');
  return (
    <div className="grid gap-4">
      <Translatable label={sf('name')} name="name" max={120} languages={languages} values={store?.name} hint={sf('name_hint')} />
      <Field label={sf('slug')} name="slug" ltr max={60} required={!store} defaultValue={store?.slug} hint={sf('slug_hint')} pattern="[a-z0-9]+(-[a-z0-9]+)*" />
      <Translatable label={sf('description')} name="description" max={2000} languages={languages} values={store?.description} multiline />
      <Field label={t('vendor.field.phone')} name="phone" type="tel" ltr required max={32} defaultValue={store?.phone} autoComplete="tel" />
      <Select
        label={t('vendor.field.province')}
        name="province_code"
        required
        defaultValue={store?.province?.code}
        options={provinces.map((p) => ({ value: p.code, label: p.name ?? p.code }))}
      />
      <Field label={t('vendor.field.address_text')} name="address_text" required max={500} defaultValue={store?.address_text} />
      <fieldset className="grid gap-2">
        <legend className="mb-1 text-sm font-medium">{sf('location')}</legend>
        <div className="grid gap-3 sm:grid-cols-2">
          <Field label={sf('lat')} name="location.lat" ltr required inputMode="decimal" max={20} defaultValue={store?.location.lat} />
          <Field label={sf('lng')} name="location.lng" ltr required inputMode="decimal" max={20} defaultValue={store?.location.lng} />
        </div>
        <p className="text-xs text-text-muted-strong">{sf('location_hint')}</p>
      </fieldset>
      <fieldset className="grid gap-1">
        <legend className="mb-1 text-sm font-medium">{sf('fulfilment')}</legend>
        <Checkbox label={sf('supports_pickup')} name="supports_pickup" defaultChecked={store?.supports_pickup ?? true} />
        <Checkbox label={sf('supports_platform_delivery')} name="supports_platform_delivery" defaultChecked={store?.supports_platform_delivery} hint={sf('platform_hint')} />
        <p className="text-xs text-text-muted-strong">{sf('own_delivery_hint')}</p>
      </fieldset>
      <Translatable label={sf('pickup_instructions')} name="pickup_instructions" max={1000} languages={languages} values={store?.pickup_instructions} multiline />
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={sf('min_order')} optional={optional} name="min_order_amount" ltr inputMode="decimal" max={16} defaultValue={store?.min_order ? minorToInput(store.min_order.amount) : ''} hint={sf('afghani_hint')} />
        <Field label={sf('prep_time')} optional={optional} name="prep_time_minutes" ltr inputMode="numeric" max={4} defaultValue={store?.prep_time_minutes} hint={sf('prep_time_hint')} />
      </div>
    </div>
  );
}
