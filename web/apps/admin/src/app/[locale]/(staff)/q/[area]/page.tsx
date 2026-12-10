import { ApiError } from '@tolbazar/api-client';
import type { Locale, MessageKey, Translator } from '@tolbazar/i18n';
import { buttonClass } from '@tolbazar/ui';
import { notFound } from 'next/navigation';
import { randomUUID } from 'node:crypto';
import { ActionForm } from '@/components/ActionForm';
import { FieldsForm } from '@/components/FieldsForm';
import { Card, Empty, Ltr, NextPage, PageHeader, Status, Table, td } from '@/components/ui';
import { runAreaAction, runAreaCreate } from '@/lib/actions';
import { can, currentStaff, load } from '@/lib/api';
import { actionId, at, findArea, listUrl, offered, type Column } from '@/lib/areas';
import { formLabels, uiFields } from '@/lib/form-ui';
import { dateTime, money, num, percentBps, type MoneyValue } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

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
    case 'active':
      return <Status t={t} value={v === true ? 'active' : 'inactive'} />;
    case 'list':
      return <>{Array.isArray(v) ? v.map((x) => label(t, col.labels ?? 'admin.opt', String(x))).join('، ') : String(v)}</>;
    case 'wallet':
      return (
        <a href={href.wallet(locale, String(v))} className="text-primary-dark underline">
          <Ltr>{String(v)}</Ltr>
        </a>
      );
    case 'lines': {
      const lines = Array.isArray(v) ? (v as { account: string; debit: MoneyValue; credit: MoneyValue }[]) : [];
      return (
        <ul className="grid gap-0.5 text-xs">
          {lines.map((l, i) => (
            <li key={i} className="flex flex-wrap gap-2">
              <Ltr>{l.account}</Ltr>
              <span className="tabular-nums">
                {l.debit.amount ? `${t('admin.col.debit')} ${money(l.debit, locale)}` : `${t('admin.col.credit')} ${money(l.credit, locale)}`}
              </span>
            </li>
          ))}
        </ul>
      );
    }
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
  const last = page.data.length > 0 ? String(at(page.data[page.data.length - 1], 'uuid') ?? '') : '';
  const next = area.pageBy === 'before' ? (page.data.length >= (area.pageSize ?? 50) && last ? last : null) : (page.meta?.next_cursor ?? null);
  const create = area.create && can(me.permissions, area.create.permission) ? area.create : null;
  const fLabels = formLabels(t);
  const docsLabel = t('admin.documents.open');

  return (
    <>
      <PageHeader title={t(`admin.area.${area.title}` as MessageKey)} />
      {create ? (
        <FieldsForm
          action={runAreaCreate}
          hidden={{ locale, _area: area.key }}
          fields={uiFields(create.fields, t)}
          openLabel={t(`admin.create.${create.label}` as MessageKey)}
          title={t(`admin.create.${create.label}` as MessageKey)}
          labels={fLabels}
          testId="create"
          idempotent={!!create.idempotent}
        />
      ) : null}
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
          <Table
            head={[...area.columns.map((c) => t(`admin.col.${c.label}` as MessageKey)), area.detail ? '' : null, actions.length ? '' : null].filter(
              (h) => h !== null,
            )}
          >
            {page.data.map((row, index) => {
              const id = String(at(row, 'uuid') ?? '');
              const available = actions.filter((a) => offered(a, row, statusPath));
              return (
                <tr key={id || index} data-row={id || undefined}>
                  {area.columns.map((c) => (
                    <td key={c.path} className={td}>
                      <Cell col={c} row={row} t={t} locale={locale} />
                    </td>
                  ))}
                  {area.detail ? (
                    <td className={td}>
                      <a
                        href={href.documents(locale, area.detail, id)}
                        className="text-sm font-medium text-primary-dark underline"
                        data-testid="documents-link"
                      >
                        {docsLabel}
                      </a>
                    </td>
                  ) : null}
                  {actions.length ? (
                    <td className={td}>
                      <div className="flex flex-wrap gap-2">
                        {available.map((a) =>
                          a.form ? (
                            <FieldsForm
                              key={a.key}
                              action={runAreaAction}
                              hidden={{ locale, _area: area.key, _action: a.key, _id: actionId(a, row) }}
                              fields={uiFields(a.form, t)}
                              openLabel={t(`admin.action.${a.label}` as MessageKey)}
                              title={t(`admin.action.${a.label}` as MessageKey)}
                              labels={fLabels}
                              testId={`action-${a.key}`}
                              idempotent={!!a.idempotent}
                              compact
                            />
                          ) : (
                            <ActionForm
                              key={a.key}
                              action={runAreaAction}
                              testId={`action-${a.key}`}
                              hidden={{
                                locale,
                                _area: area.key,
                                _action: a.key,
                                _id: actionId(a, row),
                                ...(a.idempotent ? { idempotency_key: randomUUID() } : {}),
                              }}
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
                          ),
                        )}
                      </div>
                    </td>
                  ) : null}
                </tr>
              );
            })}
          </Table>
        )}
        <NextPage t={t} href={next && (area.paged || area.pageBy) ? href.area(locale, area.key, { filter: filter?.key, cursor: next }) : null} />
      </Card>
    </>
  );
}
