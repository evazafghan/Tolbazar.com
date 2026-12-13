import type { Metadata } from 'next';
import { BusinessFields } from '@/components/BusinessFields';
import { Note, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Empty, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { submitBusiness, updateBusiness, uploadDocument } from '@/lib/actions';
import { currentBusiness, load } from '@/lib/api';
import { dateTime } from '@/lib/format';
import { href, label, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

export const metadata: Metadata = { title: 'Business' };

const DOC_TYPES = ['business_licence', 'tax_certificate', 'national_id', 'other'] as const;

/** Business details, verification documents and the application (VENDOR_WEB.md §2.3 "Apply"). */
export default async function BusinessDetails({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const role = b.my_role;
  const [provinces, docs] = await load(locale, (api) =>
    Promise.all([can(role, 'business.update') ? api.provinces() : Promise.resolve([]), can(role, 'documents.view') ? api.documents(b.uuid) : Promise.resolve(null)]),
  );
  const legalLocked = b.status === 'pending_review' || b.status === 'approved' || b.status === 'suspended';
  const canSubmit = can(role, 'business.submit') && (b.status === 'draft' || b.status === 'rejected');
  const hidden = (
    <>
      <input type="hidden" name="locale" value={locale} />
      <input type="hidden" name="business" value={b.uuid} />
    </>
  );

  return (
    <>
      <PageHeader title={t('vendor.business.title')} />
      {b.status_reason && (b.status === 'rejected' || b.status === 'suspended') ? (
        <Note tone="danger">{t('vendor.home.reason', { reason: b.status_reason })}</Note>
      ) : null}

      {docs ? (
        <Card title={t('vendor.business.documents')}>
          {docs.length ? (
            <Table head={[t('vendor.field.doc_type'), t('vendor.business.file'), t('vendor.business.docStatus'), t('vendor.business.uploadedAt')]}>
              {docs.map((d) => (
                <tr key={d.uuid} data-testid="document-row">
                  <td className={td}>{label(t, 'vendor.doctype', d.type)}</td>
                  <td className={td}>
                    <a href={href.documentFile(b.uuid, d.uuid)} target="_blank" rel="noopener" className="text-primary-dark underline">
                      <Ltr>{d.original_name ?? t('vendor.business.view')}</Ltr>
                    </a>
                  </td>
                  <td className={td}>
                    <Status t={t} value={d.status} />
                    {d.notes ? <p className="mt-1 text-xs text-text-muted-strong">{t('vendor.business.reviewerNote', { note: d.notes })}</p> : null}
                  </td>
                  <td className={td}>{dateTime(d.created_at, locale)}</td>
                </tr>
              ))}
            </Table>
          ) : (
            <Empty text={t('vendor.business.noDocuments')} />
          )}
          {can(role, 'documents.manage') && b.status !== 'suspended' ? (
            <Form action={uploadDocument} submit={t('vendor.business.upload')} tone="secondary" testId="upload-form" resetOnSuccess>
              {hidden}
              <Select
                label={t('vendor.field.doc_type')}
                name="type"
                required
                options={DOC_TYPES.map((v) => ({ value: v, label: label(t, 'vendor.doctype', v) }))}
              />
              <label className="grid gap-1 text-sm font-medium">
                {t('vendor.field.file')}
                <input
                  name="file"
                  type="file"
                  required
                  accept="application/pdf,image/jpeg,image/png,image/webp"
                  className="min-h-11 text-sm file:me-3 file:min-h-11 file:rounded-md file:border file:border-border file:bg-surface file:px-3"
                />
                <span className="text-xs font-normal text-text-muted-strong">{t('vendor.field.file_hint')}</span>
              </label>
            </Form>
          ) : null}
        </Card>
      ) : null}

      {canSubmit ? (
        <Card title={t('vendor.business.submitTitle')}>
          <p className="text-sm">{t(b.status === 'rejected' ? 'vendor.business.resubmitHint' : 'vendor.business.submitHint')}</p>
          <Form action={submitBusiness} submit={t('vendor.business.submit')} testId="submit-form">
            {hidden}
          </Form>
        </Card>
      ) : null}

      <Card title={t('vendor.business.details')}>
        {can(role, 'business.update') ? (
          <Form action={updateBusiness} submit={t('vendor.form.save')} testId="details-form">
            {hidden}
            {legalLocked && role === 'owner' ? <Note>{t('vendor.business.legalLocked')}</Note> : null}
            <BusinessFields t={t} provinces={provinces} business={b} legalEditable={role === 'owner' && !legalLocked} />
          </Form>
        ) : (
          <dl className="grid gap-2 text-sm">
            <dt className="text-text-muted-strong">{t('vendor.field.legal_name')}</dt>
            <dd>{b.legal_name}</dd>
            <dt className="text-text-muted-strong">{t('vendor.field.province')}</dt>
            <dd>{b.province?.name ?? '—'}</dd>
          </dl>
        )}
      </Card>
    </>
  );
}
