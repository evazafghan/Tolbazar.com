import { ApiError, type VendorProduct } from '@tolbazar/api-client';
import type { MessageKey } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Field, Note, Translatable } from '@/components/Field';
import { Form } from '@/components/Form';
import { ProductFields } from '@/components/ProductFields';
import { VerticalFields, VerticalSummary } from '@/components/VerticalFields';
import { Card, Empty, Hidden, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { addVariant, deleteImage, productAction, updateProduct, uploadImage, variantAction } from '@/lib/catalog-actions';
import { dateTime } from '@/lib/format';
import { href, pickText, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { isVertical } from '@/lib/verticals';
import { optionsToText } from '@/lib/text';

export const metadata: Metadata = { title: 'Product' };

/** What can happen next, by status (the API enforces the same workflow). */
function actions(p: VendorProduct): ('submit' | 'archive' | 'restore' | 'delete')[] {
  const out: ('submit' | 'archive' | 'restore' | 'delete')[] = [];
  if (p.status === 'draft' || p.status === 'rejected') out.push('submit');
  if (p.status === 'archived') out.push('restore');
  else out.push('archive');
  if (p.status === 'draft' || p.status === 'rejected' || p.status === 'archived') out.push('delete');
  return out;
}

/** One product: review status, photos, variants and details (VENDOR_WEB.md §2.3 "Products"). */
export default async function ProductPage({ params }: { params: Promise<{ locale: string; business: string; product: string }> }) {
  const { locale, t } = await routeT(params);
  const { business, product: productId } = await params;
  const b = await currentBusiness(locale, business);
  if (!UUID.test(productId)) notFound();
  const manage = can(b.my_role, 'catalog.manage');
  const [p, category, provinces] = await load(locale, async (api) => {
    try {
      const product = await api.product(b.uuid, productId);
      const v = product.category.vertical;
      const [cat, provinces] = await Promise.all([
        // General, property, vehicle and handicraft products are edited here; grocery and food not yet.
        manage && (v === 'general' || isVertical(v)) ? api.category(product.category.slug).catch(() => null) : null,
        manage && (v === 'vehicles' || v === 'handicrafts') ? api.provinces() : [],
      ]);
      return [product, cat, provinces] as const;
    } catch (e) {
      // Another business's product answers 404 (CLAUDE.md rule 8).
      if (e instanceof ApiError && e.status === 404) notFound();
      throw e;
    }
  });
  const hidden = { locale, business: b.uuid, product: p.uuid };
  const vertical = isVertical(p.category.vertical) ? p.category.vertical : null;
  const editable = manage && p.status !== 'pending_review' && p.status !== 'archived';
  const languages = { ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') };

  return (
    <>
      <PageHeader title={pickText(p.name, locale) ?? p.slug}>
        <Status t={t} value={p.status} prefix="vendor.productStatus" />
      </PageHeader>
      {p.status === 'rejected' && p.status_reason ? <Note tone="danger">{t('vendor.product.rejectedReason', { reason: p.status_reason })}</Note> : null}
      {p.status === 'pending_review' ? <Note>{t('vendor.product.underReview')}</Note> : null}
      {p.status === 'approved' && manage ? <Note>{t('vendor.product.editSendsBack')}</Note> : null}

      {manage ? (
        <Card title={t('vendor.product.workflow')}>
          <p className="text-sm text-text-muted-strong">{t('vendor.product.workflowHint')}</p>
          <div className="flex flex-wrap gap-3">
            {actions(p).map((a) => (
              <Form
                key={a}
                action={productAction}
                submit={t(`vendor.product.action.${a}` as MessageKey)}
                tone={a === 'submit' || a === 'restore' ? 'primary' : a === 'delete' ? 'danger' : 'secondary'}
                testId={`product-${a}-form`}
                className="grid gap-2"
              >
                <Hidden values={{ ...hidden, action: a }} />
              </Form>
            ))}
          </div>
        </Card>
      ) : null}

      <Card title={t('vendor.product.photos')}>
        {p.images.length ? (
          <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
            {p.images.map((img) => (
              <li key={img.uuid} className="grid gap-2" data-testid="product-image">
                {/* eslint-disable-next-line @next/next/no-img-element -- resized by the API already */}
                <img
                  src={img.urls.md.webp}
                  alt={pickText(img.alt, locale) ?? ''}
                  width={img.width ?? undefined}
                  height={img.height ?? undefined}
                  className="aspect-square w-full rounded-md object-cover"
                  loading="lazy"
                />
                {editable ? (
                  <Form action={deleteImage} submit={t('vendor.form.remove')} tone="ghost" className="grid gap-1">
                    <Hidden values={{ ...hidden, image: img.uuid }} />
                  </Form>
                ) : null}
              </li>
            ))}
          </ul>
        ) : (
          <Empty text={t('vendor.product.noPhotos')} />
        )}
        {editable ? (
          <Form action={uploadImage} submit={t('vendor.product.addPhoto')} tone="secondary" testId="image-form" resetOnSuccess>
            <Hidden values={hidden} />
            <label className="grid gap-1 text-sm font-medium">
              {t('vendor.product.photo')}
              <input
                name="image"
                type="file"
                required
                accept="image/jpeg,image/png,image/webp"
                className="min-h-11 text-sm file:me-3 file:min-h-11 file:rounded-md file:border file:border-border file:bg-surface file:px-3"
              />
              <span className="text-xs font-normal text-text-muted-strong">{t('vendor.product.photoHint')}</span>
            </label>
            <Translatable label={t('vendor.product.alt')} name="alt" max={200} languages={languages} hint={t('vendor.product.altHint')} />
          </Form>
        ) : null}
      </Card>

      <Card title={t('vendor.product.variants')}>
        <Table head={[t('vendor.productField.sku'), t('vendor.product.options'), t('vendor.product.variantState'), '']}>
          {p.variants.map((v) => (
            <tr key={v.uuid} data-testid="variant-row">
              <td className={td}>{v.sku ? <Ltr>{v.sku}</Ltr> : '—'}</td>
              <td className={td}>{optionsToText(v.attributes) || '—'}</td>
              <td className={td}>
                {v.is_default ? t('vendor.product.default') : null} {v.is_active ? '' : t('vendor.product.inactive')}
              </td>
              <td className={td}>
                {editable ? (
                  <div className="flex flex-wrap gap-2">
                    {!v.is_default ? (
                      <>
                        <VariantButton hidden={hidden} variant={v.uuid} action="default" label={t('vendor.product.makeDefault')} />
                        <VariantButton
                          hidden={hidden}
                          variant={v.uuid}
                          action={v.is_active ? 'deactivate' : 'activate'}
                          label={t(v.is_active ? 'vendor.product.deactivate' : 'vendor.product.activate')}
                        />
                        <VariantButton hidden={hidden} variant={v.uuid} action="delete" label={t('vendor.form.remove')} />
                      </>
                    ) : null}
                  </div>
                ) : null}
              </td>
            </tr>
          ))}
        </Table>
        {editable ? (
          <Form action={addVariant} submit={t('vendor.product.addVariant')} tone="secondary" testId="variant-form" resetOnSuccess>
            <Hidden values={hidden} />
            <Field label={t('vendor.product.options')} name="options" required max={400} hint={t('vendor.product.optionsHint')} />
            <div className="grid gap-3 sm:grid-cols-2">
              <Field label={t('vendor.productField.sku')} optional={t('vendor.field.optional')} name="sku" ltr max={64} />
              <Field label={t('vendor.product.barcode')} optional={t('vendor.field.optional')} name="barcode" ltr max={32} />
            </div>
          </Form>
        ) : null}
      </Card>

      <Card title={t('vendor.product.details')}>
        {editable && category ? (
          <Form action={updateProduct} submit={t('vendor.form.save')} testId="product-details-form">
            <Hidden values={{ ...hidden, vertical: vertical ?? 'general' }} />
            <p className="text-sm text-text-muted-strong">{t('vendor.product.inCategory', { category: p.category.name ?? p.category.slug })}</p>
            <ProductFields t={t} locale={locale} attributes={category.attributes} product={p} />
            {vertical ? <VerticalFields t={t} vertical={vertical} details={p.details} provinces={provinces} /> : null}
          </Form>
        ) : (
          <dl className="grid gap-1 text-sm">
            <dt className="text-text-muted-strong">{t('vendor.productField.category')}</dt>
            <dd>{p.category.name ?? p.category.slug}</dd>
            <dt className="text-text-muted-strong">{t('vendor.productField.brand')}</dt>
            <dd>{p.brand ?? '—'}</dd>
            <dt className="text-text-muted-strong">{t('vendor.product.updated')}</dt>
            <dd>{dateTime(p.updated_at, locale)}</dd>
            {vertical ? <VerticalSummary t={t} vertical={vertical} details={p.details} /> : null}
          </dl>
        )}
      </Card>
      <a href={href.products(locale, b.uuid)} className="text-sm text-primary-dark underline">
        {t('vendor.product.back')}
      </a>
    </>
  );
}

function VariantButton({ hidden, variant, action, label }: { hidden: Record<string, string>; variant: string; action: string; label: string }) {
  return (
    <Form action={variantAction} submit={label} tone="ghost" className="grid gap-1">
      <Hidden values={{ ...hidden, variant, action }} />
    </Form>
  );
}
