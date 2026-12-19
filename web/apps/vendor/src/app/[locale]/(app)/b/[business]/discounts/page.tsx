import type { Discount } from '@tolbazar/api-client';
import type { Metadata } from 'next';
import { DiscountFields } from '@/components/DiscountFields';
import { Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, PageHeader, Table, inputClass, td } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { allProducts } from '@/lib/catalog';
import { createDiscount, deleteDiscount, updateDiscount } from '@/lib/catalog-actions';
import { dateTime, money, num, percentBps } from '@/lib/format';
import { label, pickText, routeT, type Locale } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Discounts' };

/** Price reductions on the whole business, a store or a product (VENDOR_WEB.md §2.3 "Discounts"). */
export default async function Discounts({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const manage = can(b.my_role, 'discounts.manage') && b.status !== 'suspended';
  const [discounts, stores, products] = await load(locale, (api) =>
    Promise.all([api.discounts(b.uuid), api.stores(b.uuid), can(b.my_role, 'catalog.view') ? allProducts(api, b.uuid) : Promise.resolve([])]),
  );
  // What a discount applies to, by public id (variants show their product's name).
  const names = new Map<string, string>();
  for (const s of stores) names.set(s.uuid, pickText(s.name, locale) ?? s.slug);
  for (const p of products) {
    names.set(p.uuid, pickText(p.name, locale) ?? p.slug);
    for (const v of p.variants) names.set(v.uuid, `${pickText(p.name, locale) ?? p.slug}${v.sku ? ` — ${v.sku}` : ''}`);
    names.set(p.category.uuid, p.category.name ?? p.category.slug);
  }
  const target = (d: Discount) =>
    d.scope === 'business' ? t('vendor.discount.wholeBusiness') : `${label(t, 'vendor.discount.scope', d.scope)}: ${(d.scope_uuid && names.get(d.scope_uuid)) ?? '—'}`;
  const hidden = { locale, business: b.uuid };

  return (
    <>
      <PageHeader title={t('vendor.discount.title')} />
      <Card>
        <p className="text-sm text-text-muted-strong">{t('vendor.discount.intro')}</p>
        {discounts.length ? (
          <Table head={[t('vendor.discount.name'), t('vendor.discount.appliesTo'), t('vendor.discount.value'), t('vendor.discount.when'), t('vendor.discount.used'), '']}>
            {discounts.map((d) => (
              <tr key={d.uuid} data-testid="discount-row">
                <td className={td}>
                  {pickText(d.name, locale) ?? '—'}
                  {!d.is_active ? <p className="text-xs text-text-muted-strong">{t('vendor.discount.off')}</p> : null}
                </td>
                <td className={td}>{target(d)}</td>
                <td className={td}>{size(d, locale)}</td>
                <td className={td}>
                  {dateTime(d.starts_at, locale)} – {d.ends_at ? dateTime(d.ends_at, locale) : t('vendor.discount.noEnd')}
                </td>
                <td className={td}>
                  {num(d.uses_count, locale)}
                  {d.max_uses ? ` / ${num(d.max_uses, locale)}` : ''}
                </td>
                <td className={td}>
                  {manage ? (
                    <details className="min-w-64">
                      <summary className="flex min-h-11 cursor-pointer items-center text-primary-dark underline">{t('vendor.discount.edit')}</summary>
                      <div className="grid gap-4 pt-3">
                        <Form action={updateDiscount} submit={t('vendor.form.save')} testId="discount-edit-form">
                          <Hidden values={{ ...hidden, discount: d.uuid }} />
                          <DiscountFields t={t} discount={d} />
                        </Form>
                        <Form action={deleteDiscount} submit={t('vendor.form.remove')} tone="danger" className="grid gap-2">
                          <Hidden values={{ ...hidden, discount: d.uuid }} />
                          <p className="text-xs text-text-muted-strong">{t('vendor.discount.removeHint')}</p>
                        </Form>
                      </div>
                    </details>
                  ) : null}
                </td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={t('vendor.discount.none')} />
        )}
      </Card>
      {manage ? (
        <Card title={t('vendor.discount.new')}>
          {b.status !== 'approved' ? <Note>{t('vendor.discount.afterApproval')}</Note> : null}
          <Form action={createDiscount} submit={t('vendor.discount.create')} testId="discount-create-form">
            <Hidden values={hidden} />
            <label className="grid gap-1 text-sm font-medium">
              {t('vendor.discount.appliesTo')}
              <select name="target" required defaultValue="business" className={`${inputClass} w-full`}>
                <option value="business">{t('vendor.discount.wholeBusiness')}</option>
                {stores.length ? (
                  <optgroup label={t('vendor.discount.scope.store')}>
                    {stores.map((s) => (
                      <option key={s.uuid} value={`store:${s.uuid}`}>
                        {names.get(s.uuid)}
                      </option>
                    ))}
                  </optgroup>
                ) : null}
                {products.length ? (
                  <optgroup label={t('vendor.discount.scope.product')}>
                    {products
                      .filter((p) => p.status !== 'archived')
                      .map((p) => (
                        <option key={p.uuid} value={`product:${p.uuid}`}>
                          {names.get(p.uuid)}
                        </option>
                      ))}
                  </optgroup>
                ) : null}
              </select>
            </label>
            <DiscountFields t={t} />
          </Form>
        </Card>
      ) : null}
    </>
  );
}

function size(d: Discount, locale: Locale): string {
  return d.type === 'percent' ? percentBps(d.value, locale) : money({ amount: d.value, currency: d.currency }, locale);
}
