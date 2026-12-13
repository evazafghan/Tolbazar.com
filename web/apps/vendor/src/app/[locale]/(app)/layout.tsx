import type { ReactNode } from 'react';
import { Header } from '@/components/Header';
import { currentUser } from '@/lib/api';
import { routeT } from '@/lib/locale';

/** Every page after sign-in: the header (language, account, sign out) above the page. */
export default async function AppLayout({ children, params }: { children: ReactNode; params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const me = await currentUser(locale);
  return (
    <div className="min-h-dvh">
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:start-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-surface focus:p-2">
        {t('vendor.skipToContent')}
      </a>
      <Header locale={locale} t={t} who={me.name ?? me.phone} />
      {children}
    </div>
  );
}
