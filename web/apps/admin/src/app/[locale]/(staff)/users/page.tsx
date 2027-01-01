import type { UserStatus } from '@tolbazar/api-client';
import { buttonClass } from '@tolbazar/ui';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, inputClass, td } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

const ROLES = ['admin', 'admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator', 'customer', 'vendor', 'driver'];
const STATUSES: UserStatus[] = ['active', 'suspended', 'banned', 'pending_deletion'];

export default async function UsersPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<Record<string, string | undefined>> }) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  // The menu hides this page from other roles; an old link or bookmark gets a clear refusal, not an error page.
  if (!can(me.permissions, 'users.manage')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  const sp = await searchParams;
  const q = sp.q?.slice(0, 100);
  const role = ROLES.includes(sp.role ?? '') ? sp.role : undefined;
  const status = STATUSES.includes(sp.status as UserStatus) ? (sp.status as UserStatus) : undefined;
  const page = await load(locale, (api) => api.users({ q, role, status, cursor: sp.cursor?.slice(0, 500) }));
  const roleLabel = (r: string) => (r === 'admin' ? t('admin.users.staff') : label(t, 'admin.role', r));

  return (
    <>
      <PageHeader title={t('admin.users.title')} />
      <form method="get" role="search" className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-4 shadow-card">
        <label className="grid min-w-0 flex-1 gap-1 text-sm">
          {t('admin.users.search')}
          <input type="search" name="q" defaultValue={q} placeholder={t('admin.users.searchHint')} className={inputClass} />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.users.role')}
          <select name="role" defaultValue={role ?? ''} className={inputClass}>
            <option value="">{t('admin.users.anyRole')}</option>
            {ROLES.map((r) => (
              <option key={r} value={r}>
                {roleLabel(r)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.users.status')}
          <select name="status" defaultValue={status ?? ''} className={inputClass}>
            <option value="">{t('admin.users.anyStatus')}</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {label(t, 'admin.users', `status_${s}`)}
              </option>
            ))}
          </select>
        </label>
        <button type="submit" className={buttonClass('primary', 'sm')}>
          {t('admin.users.search')}
        </button>
      </form>
      <Card>
        {page.data.length === 0 ? (
          <Empty text={t('admin.area.empty')} />
        ) : (
          <Table head={[t('admin.users.name'), t('admin.users.phone'), t('admin.users.roles'), t('admin.users.status'), t('admin.users.lastLogin')]}>
            {page.data.map((u) => (
              <tr key={u.uuid} data-user={u.uuid}>
                <td className={td}>
                  <a href={href.user(locale, u.uuid)} className="font-medium text-primary-dark underline">
                    {u.name ?? u.email ?? u.uuid}
                  </a>
                </td>
                <td className={td}>{u.phone ? <Ltr>{u.phone}</Ltr> : '—'}</td>
                <td className={td}>{u.roles.map(roleLabel).join('، ')}</td>
                <td className={td}>
                  <Status t={t} value={u.status} />
                </td>
                <td className={td}>{dateTime(u.last_login_at, locale)}</td>
              </tr>
            ))}
          </Table>
        )}
        <NextPage t={t} href={page.meta.next_cursor ? href.users(locale, { q, role, status, cursor: page.meta.next_cursor }) : null} />
      </Card>
    </>
  );
}
