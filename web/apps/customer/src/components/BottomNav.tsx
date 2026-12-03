'use client';

import type { Locale } from '@tolbazar/i18n/core';
import { Heart, Home, LayoutGrid, ShoppingCart, User } from 'lucide-react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { CartCount } from './CartCount';

type Labels = { home: string; categories: string; cart: string; wishlist: string; account: string; label: string };

/** Mobile bottom navigation with the raised centre cart action (DESIGN_SYSTEM.md §4). */
export function BottomNav({ locale, labels }: { locale: Locale; labels: Labels }) {
  const path = usePathname() ?? '';
  const items = [
    { href: `/${locale}`, label: labels.home, Icon: Home, exact: true },
    { href: `/${locale}/categories`, label: labels.categories, Icon: LayoutGrid },
    { href: `/${locale}/cart`, label: labels.cart, Icon: ShoppingCart, centre: true },
    { href: `/${locale}/wishlist`, label: labels.wishlist, Icon: Heart },
    { href: `/${locale}/account`, label: labels.account, Icon: User },
  ];
  return (
    <nav
      aria-label={labels.label}
      className="fixed inset-x-0 bottom-0 z-20 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden"
    >
      <ul className="mx-auto grid h-16 max-w-lg grid-cols-5">
        {items.map(({ href, label, Icon, exact, centre }) => {
          const active = exact ? path === href : path.startsWith(href);
          return (
            <li key={href} className="flex">
              <Link
                href={href}
                prefetch={false}
                aria-current={active ? 'page' : undefined}
                className="relative flex flex-1 flex-col items-center justify-center gap-0.5 text-xs text-text-muted-strong aria-[current=page]:font-bold aria-[current=page]:text-primary-dark"
              >
                {centre ? (
                  <span className="relative -mt-6 grid size-12 rotate-45 place-items-center rounded-md bg-primary-dark shadow-raised">
                    <Icon aria-hidden="true" className="size-5 -rotate-45 text-on-primary" />
                    <span className="-rotate-45">
                      <CartCount locale={locale} />
                    </span>
                  </span>
                ) : (
                  <Icon aria-hidden="true" className="size-5" />
                )}
                <span>{label}</span>
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
