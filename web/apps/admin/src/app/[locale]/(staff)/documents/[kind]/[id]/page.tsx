import { ApiError } from '@tolbazar/api-client';
import type { MessageKey } from '@tolbazar/i18n';
import { notFound } from 'next/navigation';
import { ActionForm } from '@/components/ActionForm';
import { Card, Empty, Ltr, PageHeader, Status, Table, td } from '@/components/ui';
import { reviewDocument } from '@/lib/actions';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime, num } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

interface Doc {
  uuid: string;
  type: string;
  status: string;
  original_name?: string | null;
  mime_type: string;
  size_bytes: number;
  notes?: string | null;
  created_at: string;
}
interface Owner {
  uuid: string;
  status: string;
  documents: Doc[];
  display_name?: string | Record<string, string>;
  legal_name?: string;
  user?: { name?: string | null } | null;
}

const KINDS = {
  business: { permission: 'businesses.review', path: (id: string) => `/admin/businesses/${id}`, area: 'businesses' },
  driver: { permission: 'drivers.review', path: (id: string) => `/admin/drivers/${id}`, area: 'drivers' },
} as const;

/** A business's or driver's uploaded documents: open each one and approve or reject it (ADMIN_DASHBOARD.md §2.3). */
export default async function DocumentsPage({ params }: { params: Promise<{ locale: string; kind: string; id: string }> }) {
  const { locale, t } = await routeT(params);
  const { kind, id } = await params;
  if ((kind !== 'business' && kind !== 'driver') || !/^[0-9a-f-]{36}$/i.test(id)) notFound();
  const conf = KINDS[kind];
  const me = await currentStaff(locale);
  if (!can(me.permissions, conf.permission)) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  const owner = await load(locale, (api) => api.get<{ data: Owner }>(conf.path(id)))
    .then((r) => r.data)
    .catch((e) => {
      if (e instanceof ApiError && e.status === 404) notFound();
      throw e;
    });
  const name =
    kind === 'business'
      ? typeof owner.display_name === 'object' && owner.display_name
        ? (owner.display_name[locale] ?? owner.display_name.en ?? owner.legal_name)
        : (owner.display_name ?? owner.legal_name)
      : owner.user?.name;
  const labels = {
    confirm: t('admin.action.confirm'),
    cancel: t('admin.action.cancelDialog'),
    optional: t('admin.field.optional'),
    done: t('admin.area.done'),
  };

  return (
    <>
      <PageHeader title={`${t('admin.documents.title')}: ${name ?? owner.uuid}`}>
        <a href={href.area(locale, conf.area)} className="inline-flex min-h-11 items-center text-sm font-medium text-primary-dark underline">
          {t(`admin.area.${conf.area}` as MessageKey)}
        </a>
      </PageHeader>
      <p className="text-sm">
        {t('admin.col.status')}: <Status t={t} value={owner.status} />
      </p>
      <Card>
        {owner.documents.length === 0 ? (
          <Empty text={t('admin.documents.none')} />
        ) : (
          <Table head={[t('admin.col.type'), t('admin.documents.file'), t('admin.col.created'), t('admin.col.note'), t('admin.col.status'), '']}>
            {owner.documents.map((d) => (
              <tr key={d.uuid} data-row={d.uuid}>
                <td className={td}>{label(t, 'admin.doc', d.type)}</td>
                <td className={td}>
                  <a
                    href={href.documentFile(kind, owner.uuid, d.uuid)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-primary-dark underline"
                    data-testid="document-file"
                  >
                    {d.original_name ? <Ltr>{d.original_name}</Ltr> : t('admin.documents.view')}
                  </a>
                  <span className="ms-2 text-xs text-text-muted-strong">
                    <Ltr>{d.mime_type}</Ltr> · {num(Math.ceil(d.size_bytes / 1024), locale)} KB
                  </span>
                </td>
                <td className={td}>{dateTime(d.created_at, locale)}</td>
                <td className={td}>{d.notes ?? '—'}</td>
                <td className={td}>
                  <Status t={t} value={d.status} />
                </td>
                <td className={td}>
                  <div className="flex flex-wrap gap-2">
                    {d.status !== 'approved' ? (
                      <ActionForm
                        action={reviewDocument}
                        testId="document-approve"
                        hidden={{ locale, kind, owner: owner.uuid, doc: d.uuid, status: 'approved' }}
                        label={t('admin.action.approve')}
                        tone="primary"
                        labels={labels}
                      />
                    ) : null}
                    {d.status !== 'rejected' ? (
                      <ActionForm
                        action={reviewDocument}
                        testId="document-reject"
                        hidden={{ locale, kind, owner: owner.uuid, doc: d.uuid, status: 'rejected' }}
                        label={t('admin.action.reject')}
                        tone="danger"
                        field={
                          kind === 'business'
                            ? { name: 'notes', label: t('admin.field.notes'), required: true, hint: t('admin.field.reasonHint'), multiline: true }
                            : undefined
                        }
                        labels={labels}
                      />
                    ) : null}
                  </div>
                </td>
              </tr>
            ))}
          </Table>
        )}
      </Card>
    </>
  );
}
