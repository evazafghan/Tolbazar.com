import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Field, Note, Select } from '@/components/Field';
import { OfferFields } from '@/components/OfferFields';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, NextPage, PageHeader, Status, Table, linkButton, td } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { allOffers, allProducts, orNotFound, variantLabel } from '@/lib/catalog';
import { createOffer } from '@/lib/catalog-actions';
import { money, num } from '@/lib/format';
import { href, pickText, query, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Stock and prices' };

/** What a store sells, at what price and how many are left (VENDOR_WEB.md §2.3 "Stock"). */
export default async function Stock({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string; store: string }>;
  searchParams: Promise<{ low?: string; cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const { business, store: storeId } = await params;
  const b = await currentBusiness(locale, business);
  if (!UUID.test(storeId)) notFound();
  const sp = await searchParams;
  const low = sp.low === '1';
  const cursor = typeof sp.cursor === 'string' ? sp.cursor.slice(0, 500) : undefined;
  const manage = can(b.my_role, 'inventory.manage');
  const [store, page, products, everyOffer] = await load(locale, async (api) => {
    const s = await orNotFound(api.store(b.uuid, storeId));
    return Promise.all([
      s,
      api.offers(b.uuid, s.uuid, { low_stock: low ? 1 : undefined, cursor, limit: 50 }),
      allProducts(api, b.uuid),
      manage ? allOffers(api, b.uuid, s.uuid) : Promise.resolve([]),
    ]);
  });
  const byUuid = new Map(products.map((p) => [p.uuid, p]));
  const base = href.stock(locale, b.uuid, store.uuid);
  const next = page.meta.next_cursor ? `${base}${query({ low: low ? 1 : undefined, cursor: page.meta.next_cursor })}` : null;
  const offered = new Set(everyOffer.map((o) => o.variant_uuid));
  // Variants this store could start selling (drafts too: they go on sale once approved).
  const sellable = products
    .filter((p) => p.status !== 'archived' && p.status !== 'rejected')
    .flatMap((p) => p.variants.filter((v) => v.is_active && !offered.has(v.uuid)).map((v) => ({ value: v.uuid, label: variantLabel(p, v.uuid, locale, v.uuid) })));
  const closed = store.status === 'closed';

  return (
    <>
      <PageHeader title={t('vendor.stock.titleFor', { store: pickText(store.name, locale) ?? store.slug })}>
        <a href={href.store(locale, b.uuid, store.uuid)} className="text-sm font-medium text-primary-dark underline">
          {t('vendor.stock.storeSettings')}
        </a>
      </PageHeader>
      <Card>
        <div className="flex flex-wrap gap-3">
          <a href={base} aria-current={!low ? 'page' : undefined} className={`${linkButton} aria-[current=page]:border-primary`}>
            {t('vendor.stock.all')}
          </a>
          <a href={`${base}?low=1`} aria-current={low ? 'page' : undefined} className={`${linkButton} aria-[current=page]:border-primary`} data-testid="low-stock-filter">
            {t('vendor.stock.lowOnly')}
          </a>
        </div>
        {page.data.length ? (
          <Table head={[t('vendor.stock.item'), t('vendor.stock.price'), t('vendor.stock.available'), t('vendor.stock.onSale'), '']}>
            {page.data.map((o) => {
              const p = o.product_uuid ? byUuid.get(o.product_uuid) : undefined;
              const discounted = o.current_price && o.current_price.amount !== o.price.amount;
              return (
                <tr key={o.uuid} data-testid="offer-row">
                  <td className={td}>
                    {variantLabel(p, o.variant_uuid, locale, o.sku ?? '—')}
                    {o.product_status && o.product_status !== 'approved' ? (
                      <p className="mt-1">
                        <Status t={t} value={o.product_status} prefix="vendor.productStatus" />
                      </p>
                    ) : null}
                  </td>
                  <td className={td}>
                    {discounted ? (
                      <>
                        <span>{money(o.current_price, locale)}</span>{' '}
                        <s className="text-xs text-text-muted-strong">{money(o.price, locale)}</s>
                      </>
                    ) : (
                      money(o.price, locale)
                    )}
                  </td>
                  <td className={td}>
                    {o.inventory?.track_stock === false ? (
                      t('vendor.stock.notTracked')
                    ) : (
                      <span className={o.inventory?.is_low ? 'font-bold text-danger' : undefined}>
                        {num(o.inventory?.available, locale)}
                        {o.inventory?.is_low ? ` · ${t('vendor.stock.low')}` : ''}
                      </span>
                    )}
                  </td>
                  <td className={td}>{o.is_active ? t('vendor.yes') : t('vendor.no')}</td>
                  <td className={td}>
                    <a href={href.offer(locale, b.uuid, store.uuid, o.uuid)} className="text-primary-dark underline">
                      {manage ? t('vendor.stock.manage') : t('vendor.stock.view')}
                    </a>
                  </td>
                </tr>
              );
            })}
          </Table>
        ) : (
          <Empty text={low ? t('vendor.stock.noneLow') : t('vendor.stock.none')} />
        )}
        <NextPage href={next} t={t} />
      </Card>

      {manage && !closed ? (
        <Card title={t('vendor.stock.add')}>
          {sellable.length ? (
            <Form action={createOffer} submit={t('vendor.stock.addSubmit')} testId="offer-create-form">
              <Hidden values={{ locale, business: b.uuid, store: store.uuid }} />
              <Select label={t('vendor.stock.item')} name="variant_uuid" required options={sellable} />
              <OfferFields t={t} />
              <Field label={t('vendor.stock.initialStock')} name="initial_stock" ltr inputMode="numeric" max={9} defaultValue="0" />
            </Form>
          ) : (
            <Note>
              {t('vendor.stock.nothingToAdd')}{' '}
              <a href={href.products(locale, b.uuid)} className="underline">
                {t('vendor.nav.products')}
              </a>
            </Note>
          )}
        </Card>
      ) : null}
    </>
  );
}
