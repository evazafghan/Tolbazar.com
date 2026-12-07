import { ApiError } from '@tolbazar/api-client';
import { formatDate } from '@tolbazar/i18n';
import { EmptyState, StatusBadge, buttonClass } from '@tolbazar/ui';
import { Package } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { statusTone } from '@/lib/orders';

export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('orders.title'), robots: { index: false } };
}

export default async function OrdersPage({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string }>;
  searchParams: Promise<{ cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const { cursor } = await searchParams;
  const { api, token } = await sessionApi(locale);
  if (!token) redirect(href.signIn(locale, href.orders(locale)));
  const page = await api.orders({ cursor: typeof cursor === 'string' ? cursor : undefined }).catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, href.orders(locale)));
    throw e;
  });

  return (
    <>
      <h1 className="text-xl font-bold">{t('orders.title')}</h1>
      {page.data.length === 0 && !cursor ? (
        <EmptyState
          icon={<Package aria-hidden="true" className="size-8" />}
          title={t('orders.empty')}
          action={
            <Link href={href.home(locale)} className={buttonClass('primary')}>
              {t('cart.startShopping')}
            </Link>
          }
        />
      ) : (
        <ul className="grid gap-3">
          {page.data.map((o) => (
            <li key={o.uuid} data-testid="order-row">
              <Link href={href.order(locale, o.uuid)} className="grid gap-2 rounded-lg bg-surface p-4 shadow-card hover:bg-primary-soft">
                <span className="flex flex-wrap items-center justify-between gap-2">
                  <bdi dir="ltr" className="font-bold">
                    {o.number}
                  </bdi>
                  <StatusBadge tone={statusTone(o.status)}>{t(`orders.status.${o.status}`)}</StatusBadge>
                </span>
                <span className="text-sm text-text-muted-strong">{t('orders.placedOn', { date: formatDate(o.placed_at, locale) })}</span>
                <span className="text-sm">{o.vendor_orders.map((v) => v.store?.name).filter(Boolean).join(' · ')}</span>
                <span className="font-bold">{o.totals.total.formatted}</span>
              </Link>
            </li>
          ))}
        </ul>
      )}
      {page.meta.next_cursor ? (
        <Link href={`${href.orders(locale)}?cursor=${encodeURIComponent(page.meta.next_cursor)}`} className={buttonClass('secondary', 'md', 'justify-self-center')}>
          {t('orders.more')}
        </Link>
      ) : null}
    </>
  );
}
