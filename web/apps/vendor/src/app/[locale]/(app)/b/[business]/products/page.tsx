import type { Metadata } from 'next';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, inputClass, linkButton, td } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { dateTime } from '@/lib/format';
import { href, label, pickText, query, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Products' };

const STATUSES = ['draft', 'pending_review', 'approved', 'rejected', 'archived'] as const;

/** The business's products with their review status (VENDOR_WEB.md §2.3 "Products"). */
export default async function Products({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string }>;
  searchParams: Promise<{ status?: string; q?: string; cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const sp = await searchParams;
  const status = (STATUSES as readonly string[]).includes(sp.status ?? '') ? sp.status : undefined;
  const q = typeof sp.q === 'string' ? sp.q.trim().slice(0, 100) : '';
  const cursor = typeof sp.cursor === 'string' ? sp.cursor.slice(0, 500) : undefined;
  const page = await load(locale, (api) => api.products(b.uuid, { status, q: q || undefined, cursor, limit: 25 }));
  const next = page.meta.next_cursor ? `${href.products(locale, b.uuid)}${query({ status, q, cursor: page.meta.next_cursor })}` : null;
  const mayCreate = can(b.my_role, 'catalog.manage') && b.status !== 'suspended' && b.status !== 'rejected';

  return (
    <>
      <PageHeader title={t('vendor.product.title')}>
        {mayCreate ? (
          <a href={href.newProduct(locale, b.uuid)} className={linkButton} data-testid="new-product">
            {t('vendor.product.new')}
          </a>
        ) : null}
      </PageHeader>
      <Card>
        <form method="get" className="flex flex-wrap items-end gap-3" role="search">
          <label className="grid gap-1 text-sm font-medium">
            {t('vendor.product.search')}
            <input name="q" defaultValue={q} maxLength={100} className={inputClass} dir="auto" />
          </label>
          <label className="grid gap-1 text-sm font-medium">
            {t('vendor.product.status')}
            <select name="status" defaultValue={status ?? ''} className={inputClass}>
              <option value="">{t('vendor.product.allStatuses')}</option>
              {STATUSES.map((s) => (
                <option key={s} value={s}>
                  {label(t, 'vendor.productStatus', s)}
                </option>
              ))}
            </select>
          </label>
          <button type="submit" className={linkButton}>
            {t('vendor.product.filter')}
          </button>
        </form>
        {page.data.length ? (
          <Table head={['', t('vendor.productField.name'), t('vendor.product.status'), t('vendor.productField.category'), t('vendor.product.variants'), t('vendor.product.updated')]}>
            {page.data.map((p) => (
              <tr key={p.uuid} data-testid="product-row">
                <td className={td}>
                  {p.images[0] ? (
                    // eslint-disable-next-line @next/next/no-img-element -- resized by the API already
                    <img src={p.images[0].urls.sm.webp} alt="" width={48} height={48} className="size-12 rounded-md object-cover" loading="lazy" />
                  ) : (
                    <span className="block size-12 rounded-md bg-background" aria-hidden="true" />
                  )}
                </td>
                <td className={td}>
                  <a href={href.product(locale, b.uuid, p.uuid)} className="font-medium text-primary-dark underline">
                    {pickText(p.name, locale) ?? p.slug}
                  </a>
                  {p.variants[0]?.sku ? (
                    <p className="text-xs text-text-muted-strong">
                      <Ltr>{p.variants[0].sku}</Ltr>
                    </p>
                  ) : null}
                </td>
                <td className={td}>
                  <Status t={t} value={p.status} prefix="vendor.productStatus" />
                </td>
                <td className={td}>{p.category.name ?? p.category.slug}</td>
                <td className={td}>{p.variants.length}</td>
                <td className={td}>{dateTime(p.updated_at, locale)}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={q || status ? t('vendor.product.noneFound') : t('vendor.product.none')} />
        )}
        <NextPage href={next} t={t} />
      </Card>
    </>
  );
}
