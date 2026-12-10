import { ApiError } from '@tolbazar/api-client';
import type { Locale, MessageKey, Translator } from '@tolbazar/i18n';
import { buttonClass } from '@tolbazar/ui';
import { notFound } from 'next/navigation';
import { randomUUID } from 'node:crypto';
import { ActionForm } from '@/components/ActionForm';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, td } from '@/components/ui';
import { runAreaAction } from '@/lib/actions';
import { can, currentStaff, load } from '@/lib/api';
import { at, findArea, listUrl, type Column } from '@/lib/areas';
import { dateTime, money, num, percentBps, type MoneyValue } from '@/lib/format';
import { href, problemMessage, routeT } from '@/lib/locale';

function Cell({ col, row, t, locale }: { col: Column; row: unknown; t: Translator; locale: Locale }) {
  const v = at(row, col.path);
  if (v === null || v === undefined || v === '') return <>—</>;
  switch (col.kind) {
    case 'money':
      return <span className="tabular-nums">{money(v as MoneyValue, locale)}</span>;
    case 'date':
      return <>{dateTime(String(v), locale)}</>;
    case 'status':
      return <Status t={t} value={String(v)} prefix={col.labels} />;
    case 'number':
      return <span className="tabular-nums">{num(Number(v), locale)}</span>;
    case 'bps':
      return <span className="tabular-nums">{percentBps(Number(v), locale)}</span>;
    case 'mono':
      return <Ltr>{String(v)}</Ltr>;
    case 'translatable': {
      if (typeof v === 'object') {
        const m = v as Record<string, string>;
        return <>{m[locale] ?? m.en ?? Object.values(m)[0] ?? '—'}</>;
      }
      return <>{String(v)}</>;
    }
    default:
      return <span className="line-clamp-3 max-w-xs whitespace-normal">{String(v)}</span>;
  }
}

export default async function AreaPage({ params, searchParams }: { params: Promise<{ locale: string; area: string }>; searchParams: Promise<Record<string, string | undefined>> }) {
  const { locale, t } = await routeT(params);
  const { area: key } = await params;
  const area = findArea(key);
  if (!area) notFound();
  const me = await currentStaff(locale);
  if (!can(me.permissions, area.permission)) {
    return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  }
  const sp = await searchParams;
  const { url, filter } = listUrl(area, sp.filter, sp.cursor?.slice(0, 500));
  let page: { data: unknown[]; meta?: { next_cursor?: string | null } };
  try {
    page = await load(locale, (api) => api.get<{ data: unknown[]; meta?: { next_cursor?: string | null } }>(url));
  } catch (e) {
    if (e instanceof ApiError && e.status === 403) return <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
    throw e;
  }
  const statusPath = area.statusPath ?? 'status';
  const labels = { confirm: t('admin.action.confirm'), cancel: t('admin.action.cancelDialog'), optional: t('admin.field.optional'), done: t('admin.area.done') };
  const actions = area.actions.filter((a) => can(me.permissions, a.permission));
  const next = page.meta?.next_cursor ?? null;

  return (
    <>
      <PageHeader title={t(`admin.area.${area.title}` as MessageKey)} />
      {area.filters.length > 1 ? (
        <nav aria-label={t('admin.area.filter')} className="flex flex-wrap gap-1" data-testid="area-filters">
          {area.filters.map((f) => (
            <a
              key={f.key}
              href={href.area(locale, area.key, { filter: f.key })}
              aria-current={f.key === filter?.key ? 'page' : undefined}
              className={buttonClass(f.key === filter?.key ? 'primary' : 'ghost', 'sm')}
            >
              {t(`admin.status.${f.label}` as MessageKey)}
            </a>
          ))}
        </nav>
      ) : null}
      <Card>
        {page.data.length === 0 ? (
          <Empty text={t('admin.area.empty')} />
        ) : (
          <Table head={[...area.columns.map((c) => t(`admin.col.${c.label}` as MessageKey)), actions.length ? '' : null].filter((h) => h !== null)}>
            {page.data.map((row) => {
              const id = String(at(row, 'uuid') ?? '');
              const state = String(at(row, statusPath) ?? '');
              const available = actions.filter((a) => !a.when || a.when.includes(state));
              return (
                <tr key={id} data-row={id}>
                  {area.columns.map((c) => (
                    <td key={c.path} className={td}>
                      <Cell col={c} row={row} t={t} locale={locale} />
                    </td>
                  ))}
                  {actions.length ? (
                    <td className={td}>
                      <div className="flex flex-wrap gap-2">
                        {available.map((a) => (
                          <ActionForm
                            key={a.key}
                            action={runAreaAction}
                            testId={`action-${a.key}`}
                            hidden={{ locale, area: area.key, action: a.key, id, ...(a.idempotent ? { idempotency_key: randomUUID() } : {}) }}
                            label={t(`admin.action.${a.label}` as MessageKey)}
                            tone={a.tone ?? (a.key === 'approve' || a.key === 'pay' ? 'primary' : 'secondary')}
                            field={
                              a.field
                                ? {
                                    name: a.field,
                                    label: t(`admin.field.${a.field}` as MessageKey),
                                    required: !!a.required,
                                    hint: a.required ? t('admin.field.reasonHint') : undefined,
                                    multiline: a.field !== 'reference' && a.field !== 'driver',
                                    ltr: a.field === 'reference' || a.field === 'driver',
                                  }
                                : undefined
                            }
                            labels={labels}
                          />
                        ))}
                      </div>
                    </td>
                  ) : null}
                </tr>
              );
            })}
          </Table>
        )}
        <NextPage t={t} href={next && area.paged ? href.area(locale, area.key, { filter: filter?.key, cursor: next }) : null} />
      </Card>
    </>
  );
}
