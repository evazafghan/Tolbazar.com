import type { Translator } from '@tolbazar/i18n';
import { Checkbox, Field } from './Field';

/** Price and selling rules (create and edit). Amounts are typed in afghanis. */
export function OfferFields({
  t,
  values,
}: {
  t: Translator;
  values?: { price?: string; compare?: string; maxPer?: number | null; low?: number; active?: boolean; track?: boolean };
}) {
  const afn = t('vendor.stock.afghaniHint');
  return (
    <>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={t('vendor.stock.price')} name="price_amount" ltr required inputMode="decimal" max={16} defaultValue={values?.price} hint={afn} />
        <Field
          label={t('vendor.stock.compareAt')}
          optional={t('vendor.field.optional')}
          name="compare_at_amount"
          ltr
          inputMode="decimal"
          max={16}
          defaultValue={values?.compare}
          hint={t('vendor.stock.compareAtHint')}
        />
        <Field label={t('vendor.stock.maxPerOrder')} optional={t('vendor.field.optional')} name="max_per_order" ltr inputMode="numeric" max={5} defaultValue={values?.maxPer} />
        <Field label={t('vendor.stock.lowThreshold')} name="low_stock_threshold" ltr inputMode="numeric" max={7} defaultValue={values?.low ?? 2} hint={t('vendor.stock.lowThresholdHint')} />
      </div>
      <Checkbox label={t('vendor.stock.isActive')} name="is_active" defaultChecked={values?.active ?? true} />
      <Checkbox label={t('vendor.stock.trackStock')} name="track_stock" defaultChecked={values?.track ?? true} hint={t('vendor.stock.trackStockHint')} />
    </>
  );
}
