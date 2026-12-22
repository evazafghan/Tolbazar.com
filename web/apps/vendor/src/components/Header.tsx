import type { Locale, Translator } from '@tolbazar/i18n';
import { Wordmark } from '@tolbazar/ui';
import { LogOut, UserRound } from 'lucide-react';
import { signOut } from '@/app/[locale]/signin/actions';
import { href } from '@/lib/locale';
import { LanguageSwitcher } from './LanguageSwitcher';
import { Ltr } from './ui';

export function Header({ locale, t, who }: { locale: Locale; t: Translator; who: string }) {
  return (
    <header className="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-surface px-4 py-2">
      <a href={href.start(locale)} className="flex items-center gap-2">
        <Wordmark className="text-primary-dark" />
        <span className="text-sm text-text-muted-strong">{t('vendor.forSellers')}</span>
      </a>
      <div className="flex flex-wrap items-center gap-1">
        <LanguageSwitcher locale={locale} label={t('lang.label')} names={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }} />
        <a href={href.account(locale)} className="inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-sm hover:bg-primary-soft" data-testid="account-link">
          <UserRound aria-hidden="true" className="size-4" />
          <span className="sr-only">{t('vendor.account.title')}: </span>
          <Ltr>{who}</Ltr>
        </a>
        <form action={signOut}>
          <input type="hidden" name="locale" value={locale} />
          <button type="submit" className="inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-sm hover:bg-primary-soft">
            <LogOut aria-hidden="true" className="size-4 rtl:-scale-x-100" />
            {t('vendor.signin.signOut')}
          </button>
        </form>
      </div>
    </header>
  );
}
