import { ChevronForward } from '@tolbazar/ui';
import { DayBars } from '@/components/DayBars';
import { Card, Empty, PageHeader } from '@/components/ui';
import { currentStaff, load } from '@/lib/api';
import { queueTarget } from '@/lib/areas';
import { money, num } from '@/lib/format';
import { href, routeT } from '@/lib/locale';
import type { MessageKey } from '@tolbazar/i18n';

export default async function DashboardPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  await currentStaff(locale);
  const d = await load(locale, (api) => api.dashboard());
  const waiting = d.queues.filter((q) => q.count > 0);

  return (
    <>
      <PageHeader title={t('admin.dashboard.title')} />
      <Card title={t('admin.dashboard.queues')}>
        {waiting.length === 0 ? (
          <Empty text={t('admin.dashboard.noQueues')} />
        ) : (
          <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3" data-testid="queues">
            {waiting.map((q) => {
              const target = queueTarget(q.key);
              const body = (
                <>
                  <span className="text-sm">{t(`admin.queue.${q.key}` as MessageKey)}</span>
                  <span className="flex items-center gap-1 text-xl font-bold">
                    {num(q.count, locale)}
                    {target ? <ChevronForward className="size-4 text-text-muted-strong" /> : null}
                  </span>
                </>
              );
              return (
                <li key={q.key} data-queue={q.key}>
                  {target ? (
                    <a href={href.area(locale, target.area.key, { filter: target.filter })} className="flex min-h-14 items-center justify-between gap-2 rounded-md border border-border px-3 hover:bg-primary-soft">
                      {body}
                    </a>
                  ) : (
                    <div className="flex min-h-14 items-center justify-between gap-2 rounded-md border border-border px-3">{body}</div>
                  )}
                </li>
              );
            })}
          </ul>
        )}
      </Card>
      {d.kpis ? (
        <>
          <div className="grid gap-4 sm:grid-cols-2" data-testid="kpis">
            {(['today', 'last_7_days'] as const).map((k) => (
              <Card key={k} title={k === 'today' ? t('admin.dashboard.today') : t('admin.dashboard.last7')}>
                <dl className="grid grid-cols-3 gap-2">
                  <div>
                    <dt className="text-xs text-text-muted-strong">{t('admin.dashboard.storeOrders')}</dt>
                    <dd className="text-xl font-bold">{num(d.kpis![k].store_orders, locale)}</dd>
                  </div>
                  <div>
                    <dt className="text-xs text-text-muted-strong">{t('admin.dashboard.goods')}</dt>
                    <dd className="text-xl font-bold">{money(d.kpis![k].goods, locale)}</dd>
                  </div>
                  <div>
                    <dt className="text-xs text-text-muted-strong">{t('admin.dashboard.newCustomers')}</dt>
                    <dd className="text-xl font-bold">{num(d.kpis![k].new_customers, locale)}</dd>
                  </div>
                </dl>
              </Card>
            ))}
          </div>
          <Card title={t('admin.dashboard.byDay')}>
            <DayBars
              locale={locale}
              caption={`${t('admin.dashboard.byDay')}: ${t('admin.dashboard.goods')}`}
              ordersLabel={t('admin.dashboard.storeOrders')}
              empty={t('admin.reports.noData')}
              points={d.kpis.by_day.map((p) => ({ date: p.date, value: p.goods, orders: p.store_orders }))}
            />
            <p className="text-xs text-text-muted-strong">{t('admin.dashboard.timezone')}</p>
          </Card>
        </>
      ) : null}
    </>
  );
}
