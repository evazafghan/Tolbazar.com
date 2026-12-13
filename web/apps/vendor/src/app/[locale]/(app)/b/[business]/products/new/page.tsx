import { ApiError, type Category } from '@tolbazar/api-client';
import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { ProductFields } from '@/components/ProductFields';
import { Card, Hidden, PageHeader, inputClass, linkButton } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { createProduct } from '@/lib/catalog-actions';
import { href, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'New product' };

/** Categories as "Parent › Child", general ones only: real estate, vehicles and handicrafts need forms of their own. */
function flatten(nodes: Category[], trail: string[] = []): { slug: string; label: string }[] {
  return nodes.flatMap((c) => {
    const here = [...trail, c.name ?? c.slug];
    const self = c.vertical === 'general' ? [{ slug: c.slug, label: here.join(' › ') }] : [];
    return [...self, ...flatten(c.children, here)];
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
  const choices = flatten(tree);
  const chosen = category && category.vertical === 'general' ? category : null;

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
        <p className="text-xs text-text-muted-strong">{t('vendor.product.verticalLater')}</p>
      </Card>
      {chosen ? (
        <Card title={t('vendor.product.step2', { category: chosen.path.map((p) => p.name ?? p.slug).join(' › ') })}>
          {b.status !== 'approved' ? <Note>{t('vendor.product.reviewAfterApproval')}</Note> : null}
          <Form action={createProduct} submit={t('vendor.product.create')} testId="product-create-form">
            <Hidden values={{ locale, business: b.uuid, category_uuid: chosen.uuid }} />
            <ProductFields t={t} locale={locale} attributes={chosen.attributes} />
          </Form>
        </Card>
      ) : null}
      <a href={href.products(locale, b.uuid)} className="text-sm text-primary-dark underline">
        {t('vendor.product.back')}
      </a>
    </>
  );
}
