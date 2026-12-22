import type { Metadata } from 'next';
import { Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { StoreFields } from '@/components/StoreFields';
import { Card, Empty, Hidden, PageHeader, Status, Table, td } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { createStore } from '@/lib/catalog-actions';
import { href, joinList, label, pickText, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Stores' };

/** The business's stores (branches) and a new one (VENDOR_WEB.md §2.3 "Stores"). */
export default async function Stores({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const manage = can(b.my_role, 'stores.manage');
  const mayCreate = manage && b.status !== 'suspended' && b.status !== 'rejected';
  const [stores, provinces] = await load(locale, (api) => Promise.all([api.stores(b.uuid), mayCreate ? api.provinces() : Promise.resolve([])]));
  return (
    <>
      <PageHeader title={t('vendor.store.title')} />
      <Card>
        {stores.length ? (
          <Table head={[t('vendor.storeField.name'), t('vendor.store.status'), t('vendor.field.province'), t('vendor.storeField.fulfilment'), '']}>
            {stores.map((s) => (
              <tr key={s.uuid} data-testid="store-row">
                <td className={td}>
                  <a href={href.store(locale, b.uuid, s.uuid)} className="font-medium text-primary-dark underline">
                    {pickText(s.name, locale) ?? s.slug}
                  </a>
                </td>
                <td className={td}>
                  <Status t={t} value={s.status} prefix="vendor.storeStatus" />
                </td>
                <td className={td}>{s.province?.name ?? '—'}</td>
                <td className={td}>{joinList(t, s.fulfillment_methods.map((m) => label(t, 'vendor.fulfilment', m))) || '—'}</td>
                <td className={td}>
                  <a href={href.stock(locale, b.uuid, s.uuid)} className="text-primary-dark underline">
                    {t('vendor.stock.title')}
                  </a>
                </td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty text={t('vendor.store.none')} />
        )}
      </Card>
      {mayCreate ? (
        <Card title={t('vendor.store.new')}>
          {b.status !== 'approved' ? <Note>{t('vendor.store.draftUntilApproved')}</Note> : null}
          <Form action={createStore} submit={t('vendor.store.create')} testId="store-create-form">
            <Hidden values={{ locale, business: b.uuid }} />
            <StoreFields t={t} provinces={provinces} />
          </Form>
        </Card>
      ) : null}
    </>
  );
}
