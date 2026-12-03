import { createTranslator, dir, isArabicScript, localeTags } from '@tolbazar/i18n';
import { tokens } from '@tolbazar/tokens';
import type { Metadata, Viewport } from 'next';
import type { ReactNode } from 'react';
import { BottomNav } from '@/components/BottomNav';
import { Header } from '@/components/Header';
import { SITE_URL, MEDIA_IS_CROSS_ORIGIN, MEDIA_ORIGIN } from '@/lib/config';
import { routeLocale } from '@/lib/locale';
import '../globals.css';

export const viewport: Viewport = { themeColor: tokens.color['primary-dark'], width: 'device-width', initialScale: 1 };

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const locale = await routeLocale(params);
  const t = createTranslator(locale);
  return {
    metadataBase: new URL(SITE_URL),
    title: { default: `${t('app.name')} | ${t('app.tagline')}`, template: `%s | ${t('app.name')}` },
    description: t('home.heroSubtitle'),
    formatDetection: { telephone: false },
  };
}

/** Pages render on first request and are then cached (ISR); the build needs no API. */
export function generateStaticParams() {
  return [];
}

export default async function LocaleLayout({ children, params }: { children: ReactNode; params: Promise<{ locale: string }> }) {
  const locale = await routeLocale(params);
  const t = createTranslator(locale);
  return (
    <html lang={localeTags[locale]} dir={dir(locale)} data-script={isArabicScript(locale) ? 'arabic' : 'latin'}>
      <head>
        {/* The one font every page of this locale needs; the rest load by unicode-range. */}
        <link
          rel="preload"
          as="font"
          type="font/woff2"
          crossOrigin=""
          href={isArabicScript(locale) ? '/fonts/vazirmatn-arabic-wght-normal.woff2' : '/fonts/inter-latin-wght-normal.woff2'}
        />
        {/* If product images come from another origin, open that connection before the LCP image. */}
        {MEDIA_IS_CROSS_ORIGIN ? <link rel="preconnect" href={MEDIA_ORIGIN} /> : null}
      </head>
      <body className="min-h-dvh pb-20 md:pb-0">
        <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:start-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-surface focus:p-2">
          {t('app.skipToContent')}
        </a>
        <Header locale={locale} t={t} />
        <main id="main" className="mx-auto grid max-w-6xl gap-6 px-4 py-4">
          {children}
        </main>
        <BottomNav
          locale={locale}
          labels={{ home: t('nav.home'), categories: t('nav.categories'), cart: t('nav.cart'), wishlist: t('nav.wishlist'), account: t('nav.account'), label: t('app.name') }}
        />
      </body>
    </html>
  );
}
