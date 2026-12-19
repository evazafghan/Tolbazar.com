import { ApiError, type Category } from '@tolbazar/api-client';
import type { Translator } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { ProductFields } from '@/components/ProductFields';
import { VerticalFields } from '@/components/VerticalFields';
import { Card, Hidden, PageHeader, inputClass, linkButton } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { createProduct } from '@/lib/catalog-actions';
import { href, label, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { isVertical } from '@/lib/verticals';

export const metadata: Metadata = { title: 'New product' };

/**
 * Categories as "Parent › Child": general ones, and property, vehicle and handicraft ones (saying so: their form
 * asks for more). Other verticals (grocery, food) are not offered on this site yet.
 */
function flatten(t: Translator, nodes: Category[], trail: string[] = []): { slug: string; label: string }[] {
  return nodes.flatMap((c) => {
    const here = [...trail, c.name ?? c.slug];
    const kind = isVertical(c.vertical) ? ` (${label(t, 'vendor.vertical', c.vertical)})` : '';
    const self = c.vertical === 'general' || isVertical(c.vertical) ? [{ slug: c.slug, label: here.join(' › ') + kind }] : [];
    return [...self, ...flatten(t, c.children, here)];
  });
}

/** Step 1: choose the category (its attributes shape the form). Step 2: the product's details. */
export default async function NewProduct({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string }>;
  searchParams: Promise<{ category?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  if (!can(b.my_role, 'catalog.manage')) notFound();
  const slug = typeof (await searchParams).category === 'string' ? (await searchParams).category!.slice(0, 80) : '';
  const [tree, category] = await load(locale, async (api) => {
    const all = await api.categoryTree();
    if (!slug) return [all, null] as const;
    try {
      return [all, await api.category(slug)] as const;
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) return [all, null] as const;
      throw e;
    }
  });
  const choices = flatten(t, tree);
  const chosen = category && (category.vertical === 'general' || isVertical(category.vertical)) ? category : null;
  const vertical = chosen && isVertical(chosen.vertical) ? chosen.vertical : null;
  const provinces = vertical === 'vehicles' || vertical === 'handicrafts' ? await load(locale, (api) => api.provinces()) : [];

  return (
    <>
      <PageHeader title={t('vendor.product.new')} />
      <Card title={t('vendor.product.step1')}>
        <form method="get" className="flex flex-wrap items-end gap-3">
          <label className="grid min-w-0 flex-1 gap-1 text-sm font-medium">
            {t('vendor.productField.category')}
            <select name="category" defaultValue={chosen?.slug ?? ''} required className={`${inputClass} w-full`}>
              <option value="">—</option>
              {choices.map((c) => (
                <option key={c.slug} value={c.slug}>
                  {c.label}
                </option>
              ))}
            </select>
          </label>
          <button type="submit" className={linkButton}>
            {t('vendor.product.chooseCategory')}
          </button>
        </form>
      </Card>
      {chosen ? (
        <Card title={t('vendor.product.step2', { category: chosen.path.map((p) => p.name ?? p.slug).join(' › ') })}>
          {b.status !== 'approved' ? <Note>{t('vendor.product.reviewAfterApproval')}</Note> : null}
          <Form action={createProduct} submit={t('vendor.product.create')} testId="product-create-form">
            <Hidden values={{ locale, business: b.uuid, category_uuid: chosen.uuid, vertical: vertical ?? 'general' }} />
            <ProductFields t={t} locale={locale} attributes={chosen.attributes} />
            {vertical ? <VerticalFields t={t} vertical={vertical} provinces={provinces} /> : null}
          </Form>
        </Card>
      ) : null}
      <a href={href.products(locale, b.uuid)} className="text-sm text-primary-dark underline">
        {t('vendor.product.back')}
      </a>
    </>
  );
}
