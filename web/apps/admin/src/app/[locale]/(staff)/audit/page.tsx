import { buttonClass } from '@tolbazar/ui';
import { Card, Empty, Ltr, NextPage, PageHeader, Table, inputClass, td } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { dateTime, isYmd } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

function Changes({ before, after, labels }: { before: Record<string, unknown> | null; after: Record<string, unknown> | null; labels: { before: string; after: string } }) {
  if (!before && !after) return <>—</>;
  const show = (v: Record<string, unknown> | null) => (v ? JSON.stringify(v) : '—');
  return (
    <div className="grid max-w-md gap-1 text-xs">
      <span>
        <span className="text-text-muted-strong">{labels.before}: </span>
        <code dir="ltr" className="break-all">
          {show(before)}
        </code>
      </span>
      <span>
        <span className="text-text-muted-strong">{labels.after}: </span>
        <code dir="ltr" className="break-all">
          {show(after)}
        </code>
      </span>
    </div>
  );
}

export default async function AuditPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<Record<string, string | undefined>> }) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  // The menu hides this page from other roles; an old link or bookmark gets a clear refusal, not an error page.
  if (!can(me.permissions, 'audit.view')) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  const sp = await searchParams;
  const query = {
    action: sp.action?.slice(0, 100),
    actor: sp.actor && /^[0-9a-f-]{36}$/i.test(sp.actor) ? sp.actor : undefined,
    subject_type: sp.subject_type?.slice(0, 60),
    from: isYmd(sp.from) ? sp.from : undefined,
    to: isYmd(sp.to) ? sp.to : undefined,
  };
  const page = await load(locale, (api) => api.auditLogs({ ...query, cursor: sp.cursor?.slice(0, 500) }));

  return (
    <>
      <PageHeader title={t('admin.audit.title')} />
      <form method="get" role="search" className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-4 shadow-card">
        <label className="grid min-w-0 flex-1 gap-1 text-sm">
          {t('admin.audit.action')}
          <input name="action" defaultValue={query.action} placeholder={t('admin.audit.actionHint')} className={inputClass} dir="ltr" />
        </label>
        <label className="grid min-w-0 flex-1 gap-1 text-sm">
          {t('admin.audit.actor')}
          <input name="actor" defaultValue={query.actor} placeholder={t('admin.audit.actorHint')} className={inputClass} dir="ltr" />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.reports.from')}
          <input type="date" name="from" defaultValue={query.from} className={inputClass} dir="ltr" />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.reports.to')}
          <input type="date" name="to" defaultValue={query.to} className={inputClass} dir="ltr" />
        </label>
        <button type="submit" className={buttonClass('primary', 'sm')}>
          {t('admin.area.filter')}
        </button>
      </form>
      <Card>
        {page.data.length === 0 ? (
          <Empty text={t('admin.area.empty')} />
        ) : (
          <Table head={[t('admin.audit.when'), t('admin.audit.action'), t('admin.audit.actor'), t('admin.audit.subject'), t('admin.audit.changes'), t('admin.audit.ip')]}>
            {page.data.map((e, i) => (
              <tr key={`${e.at}-${i}`}>
                <td className={td}>{dateTime(e.at, locale)}</td>
                <td className={td}>
                  <code dir="ltr">{e.action}</code>
                </td>
                <td className={td}>
                  {e.actor ? (
                    <a href={href.audit(locale, { actor: e.actor.uuid })} className="text-primary-dark underline">
                      {e.actor.name ?? e.actor.uuid}
                    </a>
                  ) : (
                    t('admin.audit.system')
                  )}
                  {e.actor_role ? <span className="block text-xs text-text-muted-strong">{label(t, 'admin.role', e.actor_role)}</span> : null}
                </td>
                <td className={td}>{e.subject_type ? <code dir="ltr">{e.subject_type}</code> : '—'}</td>
                <td className={td}>
                  <Changes before={e.before} after={e.after} labels={{ before: t('admin.audit.before'), after: t('admin.audit.after') }} />
                </td>
                <td className={td}>{e.ip ? <Ltr>{e.ip}</Ltr> : '—'}</td>
              </tr>
            ))}
          </Table>
        )}
        <NextPage t={t} href={page.meta.next_cursor ? href.audit(locale, { ...query, cursor: page.meta.next_cursor }) : null} />
      </Card>
    </>
  );
}
