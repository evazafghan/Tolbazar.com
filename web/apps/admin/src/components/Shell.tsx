import type { AdminMe } from '@tolbazar/api-client';
import type { Locale, Translator } from '@tolbazar/i18n';
import { Wordmark } from '@tolbazar/ui';
import { LogOut, Menu } from 'lucide-react';
import type { ReactNode } from 'react';
import { signOut } from '@/app/[locale]/signin/actions';
import { label } from '@/lib/locale';
import { navigation } from '@/lib/nav';
import { LanguageSwitcher } from './LanguageSwitcher';
import { NavLinks } from './NavLinks';

/** Staff layout: header, permission-filtered navigation (sidebar on wide screens, a menu on phones). */
export function Shell({ locale, t, me, children }: { locale: Locale; t: Translator; me: AdminMe; children: ReactNode }) {
  const groups = navigation(locale, me.permissions).map((g) => ({
    label: g.label ? t(g.label) : null,
    items: g.items.map((i) => ({ key: i.key, href: i.href, label: t(i.label) })),
  }));
  const nav = <NavLinks groups={groups} label={t('admin.nav.label')} />;
  return (
    <div className="min-h-dvh">
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:start-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-surface focus:p-2">
        {t('admin.skipToContent')}
      </a>
      <header className="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-surface px-4 py-2">
        <div className="flex items-center gap-3">
          <details className="relative md:hidden" data-testid="nav-menu">
            <summary className="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 rounded-md px-2 text-sm font-medium">
              <Menu aria-hidden="true" className="size-5" />
              {t('admin.nav.menu')}
            </summary>
            <div className="absolute start-0 z-40 mt-1 w-72 max-w-[calc(100vw-2rem)] rounded-lg bg-surface p-2 shadow-raised">{nav}</div>
          </details>
          <a href={`/${locale}`} className="flex items-center gap-2">
            <Wordmark className="text-primary-dark" />
            <span className="text-sm text-text-muted-strong">{t('admin.title')}</span>
          </a>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <LanguageSwitcher locale={locale} label={t('lang.label')} names={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }} />
          <span className="text-sm" data-testid="staff-identity">
            <span className="font-medium">{me.name ?? me.email ?? me.phone}</span>
            <span className="text-text-muted-strong"> · {me.roles.map((r) => label(t, 'admin.role', r)).join('، ')}</span>
          </span>
          <form action={signOut}>
            <input type="hidden" name="locale" value={locale} />
            <button type="submit" className="inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-sm hover:bg-primary-soft">
              <LogOut aria-hidden="true" className="size-4 rtl:-scale-x-100" />
              {t('admin.signin.signOut')}
            </button>
          </form>
        </div>
      </header>
      <div className="mx-auto flex max-w-7xl gap-6 px-4 py-4">
        <aside className="hidden w-56 shrink-0 md:block">{nav}</aside>
        <main id="main" className="grid min-w-0 flex-1 content-start gap-6">
          {children}
        </main>
      </div>
    </div>
  );
}
