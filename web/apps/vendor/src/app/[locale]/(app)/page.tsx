import { redirect } from 'next/navigation';
import { Form } from '@/components/Form';
import { Card, Empty, PageHeader, Status } from '@/components/ui';
import { answerInvitation } from '@/lib/actions';
import { load } from '@/lib/api';
import { href, label, routeT } from '@/lib/locale';

/**
 * After sign-in (VENDOR_WEB.md §2.2): nothing yet → apply; one business and no invitation → its home; otherwise
 * invitations to answer and a chooser.
 */
export default async function StartPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const [businesses, invitations] = await load(locale, (api) => Promise.all([api.businesses(), api.invitations()]));
  if (businesses.length === 0 && invitations.length === 0) redirect(href.apply(locale));
  if (businesses.length === 1 && invitations.length === 0) redirect(href.business(locale, businesses[0]!.uuid));

  return (
    <main id="main" className="mx-auto grid max-w-3xl gap-6 px-4 py-6">
      <PageHeader title={t('vendor.start.title')} />
      {invitations.length ? (
        <Card title={t('vendor.start.invitations')}>
          <ul className="grid gap-3" data-testid="invitations">
            {invitations.map((i) => (
              <li key={i.uuid} className="grid gap-2 rounded-md border border-border p-3">
                <p>
                  <span className="font-bold">{i.business.display_name}</span>{' '}
                  <span className="text-sm text-text-muted-strong">{t('vendor.start.invitedAs', { role: label(t, 'vendor.role', i.role) })}</span>
                </p>
                {i.role === 'manager' ? <p className="text-xs text-text-muted-strong">{t('vendor.start.managerNeedsPassword')}</p> : null}
                <div className="flex flex-wrap gap-2">
                  <Form action={answerInvitation} submit={t('vendor.start.accept')} className="contents" testId={`accept-${i.uuid}`}>
                    <input type="hidden" name="locale" value={locale} />
                    <input type="hidden" name="invitation" value={i.uuid} />
                    <input type="hidden" name="answer" value="accept" />
                  </Form>
                  <Form action={answerInvitation} submit={t('vendor.start.decline')} tone="ghost" className="contents">
                    <input type="hidden" name="locale" value={locale} />
                    <input type="hidden" name="invitation" value={i.uuid} />
                    <input type="hidden" name="answer" value="decline" />
                  </Form>
                </div>
              </li>
            ))}
          </ul>
        </Card>
      ) : null}
      <Card title={t('vendor.start.businesses')}>
        {businesses.length ? (
          <ul className="grid gap-2" data-testid="businesses">
            {businesses.map((b) => (
              <li key={b.uuid}>
                <a
                  href={href.business(locale, b.uuid)}
                  className="flex min-h-11 flex-wrap items-center justify-between gap-2 rounded-md border border-border p-3 hover:bg-primary-soft"
                >
                  <span>
                    <span className="font-bold">{b.display_name ?? b.legal_name}</span>{' '}
                    <span className="text-sm text-text-muted-strong">· {label(t, 'vendor.role', b.my_role)}</span>
                  </span>
                  <Status t={t} value={b.status} />
                </a>
              </li>
            ))}
          </ul>
        ) : (
          <Empty text={t('vendor.start.empty')} />
        )}
        <a href={href.apply(locale)} className="text-sm font-medium text-primary-dark underline">
          {t('vendor.start.apply')}
        </a>
      </Card>
    </main>
  );
}
