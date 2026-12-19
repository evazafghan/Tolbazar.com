import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Field, Note, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { OfferFields } from '@/components/OfferFields';
import { Card, Empty, Hidden, NextPage, PageHeader, Table, td } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { orNotFound, variantLabel } from '@/lib/catalog';
import { countStock, moveStock, updateOffer } from '@/lib/catalog-actions';
import { dateTime, money, num } from '@/lib/format';
import { href, label, pickText, query, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { minorToInput } from '@/lib/text';

export const metadata: Metadata = { title: 'Stock item' };

/** One item a store sells: its price, stock movements, a counted total and the history (VENDOR_WEB.md §2.3 "Stock"). */
export default async function OfferPage({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string; store: string; offer: string }>;
  searchParams: Promise<{ cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const { business, store: storeId, offer: offerId } = await params;
  const b = await currentBusiness(locale, business);
  if (!UUID.test(storeId) || !UUID.test(offerId)) notFound();
  const sp = await searchParams;
  const cursor = typeof sp.cursor === 'string' ? sp.cursor.slice(0, 500) : undefined;
  const manage = can(b.my_role, 'inventory.manage');
  const [store, offer, moves] = await load(locale, async (api) => {
    const [s, o] = await Promise.all([orNotFound(api.store(b.uuid, storeId)), orNotFound(api.offer(b.uuid, storeId, offerId))]);
    return [s, o, await api.movements(b.uuid, s.uuid, o.uuid, { cursor })] as const;
  });
  const product = offer.product_uuid ? await load(locale, (api) => api.product(b.uuid, offer.product_uuid!).catch(() => undefined)) : undefined;
  const hidden = { locale, business: b.uuid, store: store.uuid, offer: offer.uuid };
  const inv = offer.inventory;
  const base = href.offer(locale, b.uuid, store.uuid, offer.uuid);
  const next = moves.meta.next_cursor ? `${base}${query({ cursor: moves.meta.next_cursor })}` : null;
  const closed = store.status === 'closed';

  return (
    <>
      <PageHeader title={variantLabel(product, offer.variant_uuid, locale, offer.sku ?? '—')} />
      <a href={href.stock(locale, b.uuid, store.uuid)} className="text-sm text-primary-dark underline">
        {t('vendor.stock.backTo', { store: pickText(store.name, locale) ?? store.slug })}
      </a>

      <Card title={t('vendor.stock.now')}>
        <dl className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4" data-testid="stock-summary">
          <div>
            <dt className="text-text-muted-strong">{t('vendor.stock.price')}</dt>
            <dd className="text-lg font-bold">{money(offer.current_price ?? offer.price, locale)}</dd>
          </div>
          <div>
            <dt className="text-text-muted-strong">{t('vendor.stock.onHand')}</dt>
            <dd className="text-lg font-bold" data-testid="on-hand">
              {num(inv?.on_hand, locale)}
            </dd>
          </div>
          <div>
            <dt className="text-text-muted-strong">{t('vendor.stock.reserved')}</dt>
            <dd className="text-lg font-bold">{num(inv?.reserved, locale)}</dd>
          </div>
          <div>
            <dt className="text-text-muted-strong">{t('vendor.stock.available')}</dt>
            <dd className={`text-lg font-bold ${inv?.is_low ? 'text-danger' : ''}`}>{num(inv?.available, locale)}</dd>
          </div>
        </dl>
        {offer.current_price && offer.current_price.amount !== offer.price.amount ? (
          <p className="text-sm text-text-muted-strong">{t('vendor.stock.discountActive', { price: money(offer.price, locale) })}</p>
        ) : null}
        {inv?.is_low ? <Note tone="danger">{t('vendor.stock.lowNote')}</Note> : null}
      </Card>

      {manage && !closed ? (
        <>
          <Card title={t('vendor.stock.move')}>
            <Form action={moveStock} submit={t('vendor.stock.moveSubmit')} testId="stock-move-form" resetOnSuccess>
              <Hidden values={hidden} />
              <Select
                label={t('vendor.stock.moveType')}
                name="type"
                required
                defaultValue="receive"
                options={(['receive', 'return', 'damage', 'adjust'] as const).map((v) => ({ value: v, label: t(`vendor.movement.${v}`) }))}
                hint={t('vendor.stock.moveTypeHint')}
              />
              <Field label={t('vendor.stock.qty')} name="qty" ltr required inputMode="numeric" max={9} />
              <Field label={t('vendor.stock.reason')} name="reason" max={500} hint={t('vendor.stock.reasonHint')} />
            </Form>
          </Card>
          {inv?.track_stock ? (
            <Card title={t('vendor.stock.count')}>
              <p className="text-sm text-text-muted-strong">{t('vendor.stock.countHint')}</p>
              <Form action={countStock} submit={t('vendor.stock.countSubmit')} tone="secondary" testId="stock-count-form" resetOnSuccess>
                <Hidden values={{ ...hidden, expected_version: String(inv.version) }} />
                <Field label={t('vendor.stock.counted')} name="set_on_hand" ltr required inputMode="numeric" max={9} />
                <Field label={t('vendor.stock.reason')} optional={t('vendor.field.optional')} name="reason" max={500} />
              </Form>
            </Card>
          ) : null}
          <Card title={t('vendor.stock.priceAndRules')}>
            <Form action={updateOffer} submit={t('vendor.form.save')} testId="offer-form">
              <Hidden values={hidden} />
              <OfferFields
                t={t}
                values={{
                  price: minorToInput(offer.price.amount),
                  compare: minorToInput(offer.compare_at?.amount),
                  maxPer: offer.max_per_order,
                  low: inv?.low_stock_threshold,
                  active: offer.is_active,
                  track: inv?.track_stock ?? true,
                }}
              />
            </Form>
          </Card>
        </>
      ) : null}

      <Card title={t('vendor.stock.history')}>
        {moves.data.length ? (
          <Table head={[t('vendor.stock.when'), t('vendor.stock.moveType'), t('vendor.stock.qty'), t('vendor.stock.after'), t('vendor.stock.reason')]}>
            {moves.data.map((m, i) => (
              <tr key={`${m.created_at}-${i}`} data-testid="movement-row">
                <td className={td}>{dateTime(m.created_at, locale)}</td>
                <td className={td}>{label(t, 'vendor.movement', m.type)}</td>
                <td className={td}>
                  <bdi dir="ltr">{m.qty > 0 ? `+${num(m.qty, locale)}` : num(m.qty, locale)}</bdi>
                </td>
                <td className={td}>{num(m.on_hand_after, locale)}</td>
                <td className={td}>{m.reason ? label(t, 'vendor.movementReason', m.reason) : '—'}</td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={t('vendor.stock.noHistory')} />
        )}
        <NextPage href={next} t={t} />
      </Card>
    </>
  );
}
