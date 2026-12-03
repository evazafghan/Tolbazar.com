import { pickMessages } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { CartView } from '@/components/CartView';
import { routeT } from '@/lib/locale';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('cart.title'), robots: { index: false } };
}
export function generateStaticParams() {
  return [];
}

/** Static shell; the cart itself is per visitor and loads through the BFF. */
export default async function CartPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  return (
    <>
      <h1 className="text-xl font-bold">{t('cart.title')}</h1>
      <CartView locale={locale} messages={pickMessages(locale, ['cart', 'product', 'error', 'common'])} />
    </>
  );
}
