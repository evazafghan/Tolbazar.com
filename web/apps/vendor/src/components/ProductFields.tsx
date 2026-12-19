import type { AttributeDefinition, VendorProduct } from '@tolbazar/api-client';
import type { Locale, MessageKey, Translator } from '@tolbazar/i18n';
import { pickText } from '@/lib/locale';
import { Field, Select, Translatable } from './Field';

/** A product's texts, condition and its category's attributes (create and edit). */
export function ProductFields({
  t,
  locale,
  attributes,
  product,
}: {
  t: Translator;
  locale: Locale;
  attributes: AttributeDefinition[];
  product?: VendorProduct;
}) {
  const pf = (k: string) => t(`vendor.productField.${k}` as MessageKey);
  const languages = { ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') };
  const optional = t('vendor.field.optional');
  return (
    <div className="grid gap-4">
      <Translatable label={pf('name')} name="name" max={150} languages={languages} values={product?.name} hint={pf('name_hint')} />
      <Translatable label={pf('description')} name="description" max={5000} languages={languages} values={product?.description} multiline />
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label={pf('brand')} optional={optional} name="brand" max={120} defaultValue={product?.brand} />
        <Select
          label={pf('condition')}
          name="condition"
          required
          defaultValue={product?.condition ?? 'new'}
          options={(['new', 'used', 'refurbished'] as const).map((c) => ({ value: c, label: t(`vendor.condition.${c}`) }))}
        />
      </div>
      {product ? null : <Field label={pf('sku')} optional={optional} name="sku" ltr max={64} hint={pf('sku_hint')} pattern="[A-Za-z0-9][A-Za-z0-9._\-]*" />}
      {attributes.length ? (
        <fieldset className="grid gap-3">
          <legend className="mb-1 text-sm font-medium">{pf('attributes')}</legend>
          {attributes.map((a) => (
            <AttributeInput key={a.uuid} t={t} locale={locale} def={a} value={product?.attributes[a.code]} />
          ))}
        </fieldset>
      ) : null}
    </div>
  );
}

/** One category attribute in the input its type needs; required ones are marked (the API checks on submission). */
function AttributeInput({ t, locale, def, value }: { t: Translator; locale: Locale; def: AttributeDefinition; value: unknown }) {
  const name = `${pickText(def.name, locale) ?? def.code}${def.unit ? ` (${def.unit})` : ''}`;
  const label = def.is_required ? name : `${name} — ${t('vendor.field.optional')}`;
  const options = (def.options ?? []).map((o) => ({ value: o.value, label: pickText(o.label, locale) ?? o.value }));
  switch (def.type) {
    case 'select':
      return <Select label={label} name={`attr.${def.code}`} options={options} defaultValue={value === undefined ? '' : String(value)} />;
    case 'bool':
      return (
        <Select
          label={label}
          name={`attrb.${def.code}`}
          options={[
            { value: '1', label: t('vendor.yes') },
            { value: '0', label: t('vendor.no') },
          ]}
          defaultValue={value === true ? '1' : value === false ? '0' : ''}
        />
      );
    case 'multiselect': {
      const chosen = Array.isArray(value) ? value.map(String) : [];
      return (
        <fieldset className="grid gap-1">
          <legend className="text-sm font-medium">{label}</legend>
          {options.map((o) => (
            <label key={o.value} className="flex min-h-11 items-center gap-3 text-sm">
              <input type="checkbox" name={`attrm.${def.code}`} value={o.value} defaultChecked={chosen.includes(o.value)} className="size-5 accent-primary" />
              {o.label}
            </label>
          ))}
        </fieldset>
      );
    }
    case 'number':
      return <Field label={label} name={`attr.${def.code}`} ltr inputMode="decimal" max={20} defaultValue={value === undefined ? '' : String(value)} />;
    default:
      return <Field label={label} name={`attr.${def.code}`} max={200} defaultValue={value === undefined ? '' : String(value)} />;
  }
}
