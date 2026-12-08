import type { Locale, Translator } from '@tolbazar/i18n';
import { Wordmark } from '@tolbazar/ui';
import { Gavel, Heart, Search, ShoppingCart, User } from 'lucide-react';
import Link from 'next/link';
import { Suspense } from 'react';
import { href } from '@/lib/locale';
import { CartCount } from './CartCount';
import { LanguageSwitcher } from './LanguageSwitcher';

/** App bar (primary-dark) with search. Static: per-visitor bits are small client islands. */
export function Header({ locale, t, query = '' }: { locale: Locale; t: Translator; query?: string }) {
  const icon = 'relative grid size-11 place-items-center rounded-md text-on-primary hover:bg-primary';
  return (
    <header className="bg-primary-dark text-on-primary">
      <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-2">
        <Link href={href.home(locale)} className="flex min-h-11 items-center" aria-label={t('app.name')}>
          <Wordmark className="text-on-primary" />
        </Link>
        <form role="search" action={`/${locale}/search`} className="order-last flex w-full grow md:order-none md:w-auto">
          <label htmlFor="q" className="sr-only">
            {t('search.placeholder')}
          </label>
          <input
            id="q"
            name="q"
            type="search"
            defaultValue={query}
            placeholder={t('search.placeholder')}
            maxLength={100}
            className="min-h-11 w-full rounded-s-md border-0 bg-surface px-3 text-text placeholder:text-text-muted-strong"
          />
          <button type="submit" className="grid min-h-11 place-items-center rounded-e-md bg-primary px-3" aria-label={t('nav.search')}>
            <Search aria-hidden="true" className="size-5" />
          </button>
        </form>
        <div className="ms-auto flex items-center gap-1">
          <Suspense>
            <LanguageSwitcher locale={locale} label={t('lang.label')} names={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }} />
          </Suspense>
          <Link href={href.auctions(locale)} prefetch={false} className={icon} aria-label={t('nav.auctions')}>
            <Gavel aria-hidden="true" className="size-5" />
          </Link>
          <Link href={href.wishlist(locale)} prefetch={false} className={`${icon} max-md:hidden`} aria-label={t('nav.wishlist')}>
            <Heart aria-hidden="true" className="size-5" />
          </Link>
          <Link href={href.account(locale)} prefetch={false} className={`${icon} max-md:hidden`} aria-label={t('nav.account')}>
            <User aria-hidden="true" className="size-5" />
          </Link>
          <Link href={href.cart(locale)} prefetch={false} className={`${icon} max-md:hidden`} aria-label={t('nav.cart')}>
            <ShoppingCart aria-hidden="true" className="size-5" />
            <CartCount locale={locale} />
          </Link>
        </div>
      </div>
    </header>
  );
}
