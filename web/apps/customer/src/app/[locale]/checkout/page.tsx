import { ApiError, type Address, type Coupon, type Province } from '@tolbazar/api-client';
import { pickMessages } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { redirect } from 'next/navigation';
import { CheckoutView } from '@/components/CheckoutView';
import { catalogApi, sessionApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('checkout.title'), robots: { index: false } };
}

/** Checkout needs an account: guests sign in first and come back here (their cart is merged). */
export default async function CheckoutPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const { api, token } = await sessionApi(locale);
  if (!token) redirect(href.signIn(locale, href.checkout(locale)));
  let addresses: Address[];
  let coupons: Coupon[];
  try {
    [addresses, coupons] = await Promise.all([api.addresses(), api.coupons('usable')]);
  } catch (e) {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, href.checkout(locale)));
    throw e;
  }
  const provinces: Province[] = await catalogApi(locale).provinces().catch(() => []);
  return (
    <>
      <h1 className="text-xl font-bold">{t('checkout.title')}</h1>
      <CheckoutView
        locale={locale}
        initialAddresses={addresses}
        provinces={provinces}
        coupons={coupons}
        messages={pickMessages(locale, ['checkout', 'address', 'cart', 'error', 'common', 'auth'])}
      />
    </>
  );
}
