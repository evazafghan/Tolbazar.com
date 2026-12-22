import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { Field, Select } from '@/components/Field';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, Ltr, PageHeader, Status } from '@/components/ui';
import { currentBusiness, currentUser, load } from '@/lib/api';
import { dateTime } from '@/lib/format';
import { label, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { inviteMember, removeMember, updateMember } from '@/lib/team-actions';

export const metadata: Metadata = { title: 'Team' };

/**
 * The business's members and open invitations. Owners manage managers and staff; managers manage staff only (the
 * API refuses anything else with VENDOR_ROLE_FORBIDDEN). Owners are never changed here.
 */
export default async function Team({ params }: { params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  // Staff never see this section (the API would answer 403): the same 404 as an unknown page.
  if (!can(b.my_role, 'members.view')) notFound();
  const [me, members] = await Promise.all([currentUser(locale), load(locale, (api) => api.members(b.uuid))]);
  const manage = can(b.my_role, 'members.manage');
  const roles = (b.my_role === 'owner' ? (['manager', 'staff'] as const) : (['staff'] as const)).map((r) => ({ value: r, label: label(t, 'vendor.role', r) }));
  const mayChange = (role: string, mine: boolean) => manage && !mine && role !== 'owner' && (b.my_role === 'owner' || role === 'staff');

  return (
    <>
      <PageHeader title={t('vendor.team.title')} />
      <p className="max-w-prose text-sm text-text-muted-strong">{t('vendor.team.intro')}</p>

      <Card>
        {members.length ? (
          <ul className="grid gap-3">
            {members.map((m) => {
              const mine = m.user?.uuid === me.uuid;
              return (
                <li key={m.uuid} className="grid gap-3 rounded-md border border-border p-3" data-testid="member-row">
                  <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                    <span className="font-bold" dir="auto">
                      {m.user?.name ?? t('vendor.team.noName')} {mine ? t('vendor.team.you') : null}
                    </span>
                    {m.user?.phone ? <Ltr>{m.user.phone}</Ltr> : null}
                    <span>{label(t, 'vendor.role', m.role)}</span>
                    <Status t={t} value={m.status} prefix="vendor.memberStatus" />
                    {m.joined_at ? (
                      <span className="text-text-muted-strong">
                        {t('vendor.team.since')}: {dateTime(m.joined_at, locale)}
                      </span>
                    ) : null}
                  </div>
                  {mayChange(m.role, mine) ? (
                    <div className="flex flex-wrap items-end gap-3">
                      {b.my_role === 'owner' ? (
                        <Form action={updateMember} submit={t('vendor.team.changeRole')} tone="secondary" testId="member-role-form" className="flex flex-wrap items-end gap-2">
                          <Hidden values={{ locale, business: b.uuid, member: m.uuid }} />
                          <Select label={t('vendor.team.role')} name="role" required defaultValue={m.role} options={roles} />
                        </Form>
                      ) : null}
                      <Form
                        action={removeMember}
                        submit={m.status === 'invited' ? t('vendor.team.cancelInvite') : t('vendor.team.remove')}
                        tone="danger"
                        testId="member-remove-form"
                      >
                        <Hidden values={{ locale, business: b.uuid, member: m.uuid }} />
                      </Form>
                    </div>
                  ) : null}
                </li>
              );
            })}
          </ul>
        ) : (
          <Empty text={t('vendor.team.title')} />
        )}
      </Card>

      {manage ? (
        <Card title={t('vendor.team.invite')}>
          <Form action={inviteMember} submit={t('vendor.team.send')} testId="member-invite-form" className="grid max-w-md gap-3" resetOnSuccess>
            <Hidden values={{ locale, business: b.uuid }} />
            <Field label={t('vendor.team.phone')} name="phone" type="tel" required ltr inputMode="tel" autoComplete="off" max={32} hint={t('vendor.team.inviteHint')} />
            <Select label={t('vendor.team.role')} name="role" required defaultValue="staff" options={roles} />
          </Form>
        </Card>
      ) : null}
    </>
  );
}
