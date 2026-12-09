import { ApiError } from '@tolbazar/api-client';
import type { Metadata } from 'next';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { buttonClass } from '@tolbazar/ui';
import { SignOutButton } from '@/components/SignOutButton';
import { sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

/** Reads the query string or the visitor's session, so it renders per request (API data is still cached). */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('nav.account'), robots: { index: false } };
}

export default async function AccountPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const { api, token } = await sessionApi(locale);
  if (!token) redirect(href.signIn(locale, href.account(locale)));
  const me = await api.me().catch((e) => {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, href.account(locale)));
    throw e;
  });
  return (
    <section className="grid max-w-md gap-4 rounded-lg bg-surface p-5 shadow-card">
      <h1 className="text-xl font-bold">{t('nav.account')}</h1>
      <p>
        {t('auth.signedInAs', { phone: '' })}
        <bdi dir="ltr" className="font-medium">
          {me.phone}
        </bdi>
      </p>
      <Link href={href.orders(locale)} className={buttonClass('secondary', 'md', 'justify-self-start')}>
        {t('orders.title')}
      </Link>
      <Link href={href.stars(locale)} className={buttonClass('secondary', 'md', 'justify-self-start')} data-testid="account-stars">
        {t('stars.title')}
      </Link>
      <Link href={href.ratings(locale)} className={buttonClass('secondary', 'md', 'justify-self-start')} data-testid="account-ratings">
        {t('nav.ratings')}
      </Link>
      <Link href={href.myAuctions(locale)} className={buttonClass('secondary', 'md', 'justify-self-start')}>
        {t('auctions.my.title')}
      </Link>
      <Link href={href.sell(locale)} className={buttonClass('secondary', 'md', 'justify-self-start')}>
        {t('auctions.sell.cta')}
      </Link>
      <SignOutButton locale={locale} label={t('auth.signOut')} />
    </section>
  );
}
