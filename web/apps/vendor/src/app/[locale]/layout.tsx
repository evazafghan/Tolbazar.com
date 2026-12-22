import { createTranslator, dir, isArabicScript, localeTags } from '@tolbazar/i18n';
import { tokens } from '@tolbazar/tokens';
import type { Metadata, Viewport } from 'next';
import type { ReactNode } from 'react';
import { routeLocale } from '@/lib/locale';
import '../globals.css';

export const viewport: Viewport = { themeColor: tokens.color['primary-dark'], width: 'device-width', initialScale: 1 };
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const t = createTranslator(await routeLocale(params));
  return { title: { default: t('vendor.title'), template: `%s | ${t('vendor.title')}` }, robots: { index: false, follow: false } };
}

export default async function LocaleLayout({ children, params }: { children: ReactNode; params: Promise<{ locale: string }> }) {
  const locale = await routeLocale(params);
  return (
    <html lang={localeTags[locale]} dir={dir(locale)} data-script={isArabicScript(locale) ? 'arabic' : 'latin'}>
      <head>
        <link
          rel="preload"
          as="font"
          type="font/woff2"
          crossOrigin=""
          href={isArabicScript(locale) ? '/fonts/vazirmatn-arabic-wght-normal.woff2' : '/fonts/inter-latin-wght-normal.woff2'}
        />
      </head>
      <body className="min-h-dvh">{children}</body>
    </html>
  );
}
