import type { Discount } from '@tolbazar/api-client';
import type { Translator } from '@tolbazar/i18n';
import { bpsToInput, isoToKabulInput, minorToInput } from '@/lib/text';
import { Checkbox, Field, Select, Translatable } from './Field';

/** A discount's name, size, dates (Kabul time) and limits (create and edit). */
export function DiscountFields({ t, discount }: { t: Translator; discount?: Discount }) {
  const languages = { ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') };
  const value = discount ? (discount.type === 'percent' ? bpsToInput(discount.value) : minorToInput(discount.value)) : '';
  return (
    <div className="grid gap-4">
      <Translatable label={t('vendor.discount.name')} name="name" max={120} languages={languages} values={discount?.name} hint={t('vendor.discount.nameHint')} />
      <div className="grid gap-3 sm:grid-cols-2">
        <Select
          label={t('vendor.discount.type')}
          name="type"
          required
          defaultValue={discount?.type ?? 'percent'}
          options={[
            { value: 'percent', label: t('vendor.discount.percent') },
            { value: 'fixed', label: t('vendor.discount.fixed') },
          ]}
        />
        <Field label={t('vendor.discount.value')} name="value" ltr required inputMode="decimal" max={16} defaultValue={value} hint={t('vendor.discount.valueHint')} />
        <Field label={t('vendor.discount.startsAt')} name="starts_at" type="datetime-local" ltr required defaultValue={isoToKabulInput(discount?.starts_at)} hint={t('vendor.discount.kabulTime')} />
        <Field
          label={t('vendor.discount.endsAt')}
          optional={t('vendor.field.optional')}
          name="ends_at"
          type="datetime-local"
          ltr
          defaultValue={isoToKabulInput(discount?.ends_at)}
          hint={t('vendor.discount.kabulTime')}
        />
        <Field label={t('vendor.discount.maxUses')} optional={t('vendor.field.optional')} name="max_uses" ltr inputMode="numeric" max={9} defaultValue={discount?.max_uses} />
      </div>
      <Checkbox label={t('vendor.discount.isActive')} name="is_active" defaultChecked={discount?.is_active ?? true} />
    </div>
  );
}
