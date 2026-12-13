import { CheckCircle2, Circle } from 'lucide-react';
import { Note } from '@/components/Field';
import { Card, PageHeader } from '@/components/ui';
import { currentBusiness, load } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';

/** Business home: where the application stands and what is still needed before selling. */
export default async function BusinessHome({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const docs = can(b.my_role, 'documents.view') ? await load(locale, (api) => api.documents(b.uuid)) : null;
  const steps = [
    ...(docs ? [{ key: 'documents', done: docs.some((d) => d.status !== 'rejected') }] : []),
    { key: 'submitted', done: b.status !== 'draft' && b.status !== 'rejected' },
    { key: 'approved', done: b.status === 'approved' },
  ];
  return (
    <>
      <PageHeader title={t('vendor.home.title')} />
      <Card title={t('vendor.home.statusTitle')}>
        <p data-testid="status-explained">{t(`vendor.home.status.${b.status}`)}</p>
        {b.status_reason && (b.status === 'rejected' || b.status === 'suspended') ? (
          <Note tone="danger">{t('vendor.home.reason', { reason: b.status_reason })}</Note>
        ) : null}
        {b.status !== 'approved' ? (
          <ol className="grid gap-2" data-testid="checklist">
            {steps.map((s) => (
              <li key={s.key} className="flex items-center gap-2 text-sm">
                {s.done ? (
                  <CheckCircle2 aria-hidden="true" className="size-5 text-primary-dark" />
                ) : (
                  <Circle aria-hidden="true" className="size-5 text-text-muted-strong" />
                )}
                <span>{t(`vendor.home.step.${s.key}` as Parameters<typeof t>[0])}</span>
                <span className="sr-only">{s.done ? t('vendor.home.done') : t('vendor.home.todo')}</span>
              </li>
            ))}
          </ol>
        ) : null}
        {b.status === 'draft' || b.status === 'rejected' ? (
          <a href={href.details(locale, b.uuid)} className="text-sm font-medium text-primary-dark underline">
            {t('vendor.home.continue')}
          </a>
        ) : null}
      </Card>
    </>
  );
}
