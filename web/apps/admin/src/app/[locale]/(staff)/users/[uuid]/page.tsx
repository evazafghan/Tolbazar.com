import { ApiError, type AdminRole } from '@tolbazar/api-client';
import { notFound } from 'next/navigation';
import { ActionForm } from '@/components/ActionForm';
import { RolesForm } from '@/components/RolesForm';
import { Card, Ltr, PageHeader, Status } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { setUserRoles, suspendUser } from '@/lib/actions';
import { dateTime } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

const ADMIN_ROLES: AdminRole[] = ['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator'];

export default async function UserPage({ params }: { params: Promise<{ locale: string; uuid: string }> }) {
  const { locale, t } = await routeT(params);
  const { uuid } = await params;
  const me = await currentStaff(locale);
  // The menu hides this page from other roles; an old link or bookmark gets a clear refusal, not an error page.
  if (!can(me.permissions, 'users.manage')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  if (!/^[0-9a-f-]{36}$/i.test(uuid)) notFound();
  const user = await load(locale, (api) => api.user(uuid)).catch((e) => {
    if (e instanceof ApiError && e.status === 404) notFound();
    throw e;
  });
  const isMe = user.uuid === me.uuid;
  const labels = { confirm: t('admin.action.confirm'), cancel: t('admin.action.cancelDialog'), optional: t('admin.field.optional'), done: t('admin.area.done') };
  const rows: [string, React.ReactNode][] = [
    [t('admin.users.phone'), user.phone ? <Ltr>{user.phone}</Ltr> : '—'],
    [t('admin.users.email'), user.email ? <Ltr>{user.email}</Ltr> : '—'],
    [t('admin.users.roles'), user.roles.map((r) => label(t, 'admin.role', r)).join('، ') || '—'],
    [t('admin.users.status'), <Status key="s" t={t} value={user.status} />],
    [t('admin.users.phoneVerified'), user.phone_verified ? '✓' : '—'],
    [t('admin.users.twoFactor'), user.two_factor ? '✓' : '—'],
    [t('admin.users.lastLogin'), dateTime(user.last_login_at, locale)],
    [t('admin.users.created'), dateTime(user.created_at, locale)],
  ];

  return (
    <>
      <PageHeader title={`${user.name ?? user.email ?? user.uuid}${isMe ? ` (${t('admin.users.you')})` : ''}`}>
        {can(me.permissions, 'orders.view') ? (
          <a href={href.orders(locale, { customer: user.uuid })} className="inline-flex min-h-11 items-center text-sm font-medium text-primary-dark underline" data-testid="user-orders">
            {t('admin.nav.orders')}
          </a>
        ) : null}
      </PageHeader>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <dl className="grid gap-2" data-testid="user-details">
            {rows.map(([k, v]) => (
              <div key={k} className="flex justify-between gap-3 border-b border-border py-1">
                <dt className="text-sm text-text-muted-strong">{k}</dt>
                <dd className="text-sm font-medium">{v}</dd>
              </div>
            ))}
          </dl>
          {!isMe && (user.status === 'active' || user.status === 'suspended') ? (
            <div className="grid gap-1">
              <ActionForm
                key={user.status}
                action={suspendUser}
                testId={user.status === 'active' ? 'suspend-user' : 'reinstate-user'}
                hidden={{ locale, id: user.uuid, op: user.status === 'active' ? 'suspend' : 'reinstate' }}
                label={user.status === 'active' ? t('admin.users.suspend') : t('admin.users.reinstate')}
                tone={user.status === 'active' ? 'danger' : 'primary'}
                field={{ name: 'reason', label: t('admin.field.reason'), required: true, hint: t('admin.field.reasonHint'), multiline: true }}
                labels={labels}
              />
              {user.status === 'active' ? <p className="text-xs text-text-muted-strong">{t('admin.users.suspendHint')}</p> : null}
            </div>
          ) : null}
        </Card>
        <Card title={t('admin.users.sessions')}>
          {user.sessions.length === 0 ? (
            <p className="text-sm text-text-muted-strong">{t('admin.users.noSessions')}</p>
          ) : (
            <ul className="grid gap-2">
              {user.sessions.map((s) => (
                <li key={s.uuid} className="border-b border-border py-1 text-sm">
                  <span className="font-medium">{s.app}</span> · {s.device_name ?? '—'} · {s.platform ?? '—'}
                  <span className="block text-xs text-text-muted-strong">{t('admin.users.expires', { date: dateTime(s.expires_at, locale) })}</span>
                </li>
              ))}
            </ul>
          )}
        </Card>
        {can(me.permissions, 'roles.manage') && !isMe ? (
          <Card title={t('admin.users.adminRoles')}>
            <p className="text-sm text-text-muted-strong">{t('admin.users.adminRolesHint')}</p>
            <RolesForm
              action={setUserRoles}
              locale={locale}
              id={user.uuid}
              roles={ADMIN_ROLES.map((r) => ({ value: r, label: label(t, 'admin.role', r), checked: user.roles.includes(r) }))}
              labels={{ ...labels, save: t('admin.users.saveRoles'), reason: t('admin.field.reason'), hint: t('admin.field.reasonHint') }}
            />
          </Card>
        ) : null}
      </div>
    </>
  );
}
