import { ApiError, type FinanceReport, type SalesReport } from '@tolbazar/api-client';
import type { Locale, MessageKey, Translator } from '@tolbazar/i18n';
import { buttonClass } from '@tolbazar/ui';
import { Card, Empty, PageHeader, Table, inputClass, td } from '@/components/ui';
import { can, currentStaff, load } from '@/lib/api';
import { day, isYmd, kabulRange, money, num } from '@/lib/format';
import { href, label, problemMessage, routeT } from '@/lib/locale';

type Figures = SalesReport['totals'];
const FIGS = ['store_orders', 'orders', 'cancelled', 'goods', 'completed_goods', 'delivery_fees', 'discounts'] as const;
const fig = (f: Figures, k: (typeof FIGS)[number], locale: Locale) => (typeof f[k] === 'number' ? num(f[k] as number, locale) : money(f[k] as Figures['goods'], locale));

function FigureTable({ rows, first, t, locale }: { rows: { key: string; name: string; f: Figures }[]; first: string; t: Translator; locale: Locale }) {
  if (rows.length === 0) return <Empty text={t('admin.reports.noData')} />;
  return (
    <Table head={[first, ...FIGS.map((k) => t(`admin.reports.figure.${k}` as MessageKey))]}>
      {rows.map((r) => (
        <tr key={r.key}>
          <th scope="row" className={`${td} text-start font-medium`}>
            {r.name}
          </th>
          {FIGS.map((k) => (
            <td key={k} className={`${td} tabular-nums`}>
              {fig(r.f, k, locale)}
            </td>
          ))}
        </tr>
      ))}
    </Table>
  );
}

function Sales({ r, t, locale }: { r: SalesReport; t: Translator; locale: Locale }) {
  return (
    <>
      <Card title={t('admin.reports.totals')}>
        <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4" data-testid="sales-totals">
          {FIGS.map((k) => (
            <div key={k}>
              <dt className="text-xs text-text-muted-strong">{t(`admin.reports.figure.${k}` as MessageKey)}</dt>
              <dd className="text-lg font-bold tabular-nums">{fig(r.totals, k, locale)}</dd>
            </div>
          ))}
        </dl>
      </Card>
      <Card title={t('admin.reports.byDay')}>
        <FigureTable t={t} locale={locale} first={t('admin.reports.date')} rows={r.by_day.filter((d) => d.store_orders > 0).map((d) => ({ key: d.date, name: day(d.date, locale), f: d }))} />
      </Card>
      <Card title={t('admin.reports.byProvince')}>
        <FigureTable t={t} locale={locale} first={t('admin.reports.province')} rows={r.by_province.map((p) => ({ key: p.province?.code ?? 'pickup', name: p.province?.name ?? t('admin.reports.pickup'), f: p }))} />
      </Card>
      <Card title={t('admin.reports.topStores')}>
        <FigureTable t={t} locale={locale} first={t('admin.reports.store')} rows={r.top_stores.map((s, i) => ({ key: s.store?.uuid ?? String(i), name: s.store?.name ?? '—', f: s }))} />
      </Card>
      <Card title={t('admin.reports.byPaymentMethod')}>
        <FigureTable
          t={t}
          locale={locale}
          first={t('admin.reports.paymentMethod')}
          rows={r.by_payment_method.map((p) => ({ key: p.payment_method, name: label(t, 'checkout', p.payment_method), f: p }))}
        />
      </Card>
    </>
  );
}

function Finance({ r, t, locale }: { r: FinanceReport; t: Translator; locale: Locale }) {
  const rows = (entries: [string, string][]) => (
    <dl className="grid gap-2 sm:grid-cols-2">
      {entries.map(([k, v]) => (
        <div key={k} className="flex justify-between gap-3 border-b border-border py-1">
          <dt className="text-sm">{k}</dt>
          <dd className="font-medium tabular-nums">{v}</dd>
        </div>
      ))}
    </dl>
  );
  const f = (k: string, vars?: Record<string, number>) => t(`admin.reports.fin.${k}` as MessageKey, vars);
  const entries = Object.values(r.period.entries).reduce((a, b) => a + b, 0);
  return (
    <div className="grid gap-4" data-testid="finance-report">
      <Card title={t('admin.reports.period')}>
        {rows([
          [f('commission'), money(r.period.commission, locale)],
          [f('stars_promotions'), money(r.period.stars_promotions, locale)],
          [f('refunded_delivery_fees'), money(r.period.refunded_delivery_fees, locale)],
          [f('entries'), num(entries, locale)],
        ])}
      </Card>
      <Card title={t('admin.reports.balances')}>
        {rows(Object.entries(r.balances).map(([k, v]) => [f(k), money(v, locale)]))}
      </Card>
      <Card title={t('admin.reports.pending')}>
        {rows([
          [f('vendor_payouts', { count: r.pending.vendor_payouts_count }), money(r.pending.vendor_payouts, locale)],
          [f('driver_payouts', { count: r.pending.driver_payouts_count }), money(r.pending.driver_payouts, locale)],
          [f('open_reconciliations'), num(r.pending.open_reconciliations, locale)],
        ])}
      </Card>
    </div>
  );
}

export default async function ReportsPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<Record<string, string | undefined>> }) {
  const { locale, t } = await routeT(params);
  const me = await currentStaff(locale);
  const sp = await searchParams;
  const canSales = can(me.permissions, 'reports.view');
  const canFinance = can(me.permissions, 'finance.view');
  const tab = sp.tab === 'finance' && canFinance ? 'finance' : canSales ? 'sales' : canFinance ? 'finance' : null;
  const def = kabulRange(30);
  const range = { from: isYmd(sp.from) ? sp.from : def.from, to: isYmd(sp.to) ? sp.to : def.to };

  let body: React.ReactNode = null;
  if (tab) {
    try {
      body =
        tab === 'sales' ? (
          <Sales r={await load(locale, (api) => api.salesReport(range))} t={t} locale={locale} />
        ) : (
          <Finance r={await load(locale, (api) => api.financeReport(range))} t={t} locale={locale} />
        );
    } catch (e) {
      if (!(e instanceof ApiError) || e.status >= 500) throw e;
      body = (
        <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm">
          {problemMessage(t, e.code)}
        </p>
      );
    }
  } else {
    body = <p role="alert">{problemMessage(t, 'FORBIDDEN')}</p>;
  }

  return (
    <>
      <PageHeader title={t('admin.reports.title')}>
        <nav className="flex gap-1" aria-label={t('admin.reports.title')}>
          {canSales ? (
            <a href={href.reports(locale, { ...range, tab: 'sales' })} aria-current={tab === 'sales' ? 'page' : undefined} className={buttonClass(tab === 'sales' ? 'primary' : 'ghost', 'sm')}>
              {t('admin.reports.sales')}
            </a>
          ) : null}
          {canFinance ? (
            <a href={href.reports(locale, { ...range, tab: 'finance' })} aria-current={tab === 'finance' ? 'page' : undefined} className={buttonClass(tab === 'finance' ? 'primary' : 'ghost', 'sm')}>
              {t('admin.reports.finance')}
            </a>
          ) : null}
        </nav>
      </PageHeader>
      <form method="get" className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-4 shadow-card">
        <input type="hidden" name="tab" value={tab ?? ''} />
        <label className="grid gap-1 text-sm">
          {t('admin.reports.from')}
          <input type="date" name="from" defaultValue={range.from} className={inputClass} dir="ltr" />
        </label>
        <label className="grid gap-1 text-sm">
          {t('admin.reports.to')}
          <input type="date" name="to" defaultValue={range.to} className={inputClass} dir="ltr" />
        </label>
        <button type="submit" className={buttonClass('primary', 'sm')}>
          {t('admin.reports.apply')}
        </button>
        {tab === 'sales' ? (
          <a href={href.salesCsv(locale, range.from, range.to)} className={buttonClass('secondary', 'sm')} data-testid="sales-csv">
            {t('admin.reports.downloadCsv')}
          </a>
        ) : null}
      </form>
      <p className="text-sm text-text-muted-strong">{t('admin.reports.range', { from: range.from, to: range.to })}</p>
      {body}
    </>
  );
}
