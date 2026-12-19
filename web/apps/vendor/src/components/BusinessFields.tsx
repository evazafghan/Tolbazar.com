import type { Business, Province } from '@tolbazar/api-client';
import type { Translator } from '@tolbazar/i18n';
import { label } from '@/lib/locale';
import { Field, Select, Translatable } from './Field';

const TYPES = ['sole_trader', 'company', 'cooperative', 'ngo'] as const;

/**
 * Business details (apply and edit). On edit, empty optional fields keep what is stored; the shop name and tax number
 * are never sent back in full (the API returns the name in one language and only the tax number's last 4 characters).
 * Legal fields are for the owner, and locked while under review or approved.
 */
export function BusinessFields({
  t,
  provinces,
  business,
  legalEditable = true,
}: {
  t: Translator;
  provinces: Province[];
  business?: Business;
  legalEditable?: boolean;
}) {
  const f = (k: string) => t(`vendor.field.${k}` as Parameters<Translator>[0]);
  const optional = t('vendor.field.optional');
  const editing = !!business;
  const locked = !legalEditable;
  return (
    <div className="grid gap-4">
      <Field label={f('legal_name')} name="legal_name" required={!editing} max={200} defaultValue={business?.legal_name} disabled={locked} hint={f('legal_name_hint')} />
      <Translatable
        label={f('display_name')}
        name="display_name"
        max={120}
        languages={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }}
        hint={editing ? t('vendor.field.display_name_edit_hint', { name: business.display_name ?? '' }) : f('display_name_hint')}
      />
      <Select
        label={f('type')}
        name="type"
        required={!editing}
        disabled={locked}
        defaultValue={business?.type}
        options={TYPES.map((v) => ({ value: v, label: label(t, 'vendor.type', v) }))}
      />
      <Field label={f('licence_number')} name="licence_number" optional={optional} max={64} ltr defaultValue={business?.licence_number} disabled={locked} />
      <Field
        label={f('tax_number')}
        name="tax_number"
        optional={optional}
        max={64}
        ltr
        disabled={locked}
        hint={business?.tax_number_last4 ? t('vendor.field.tax_number_kept', { last4: business.tax_number_last4 }) : undefined}
      />
      <Field label={f('phone')} name="phone" type="tel" inputMode="tel" required={!editing} max={32} ltr defaultValue={business?.phone} autoComplete="tel" hint={f('phone_hint')} />
      <Field label={f('email')} name="email" type="email" optional={optional} max={254} ltr defaultValue={business?.email} autoComplete="email" />
      <Select
        label={f('province')}
        name="province_code"
        required={!editing}
        defaultValue={business?.province?.code}
        options={provinces.map((p) => ({ value: p.code, label: p.name }))}
      />
      <Field label={f('address_text')} name="address_text" optional={optional} max={500} defaultValue={business?.address_text} />
    </div>
  );
}
