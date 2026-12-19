import type { BusinessRole } from '@tolbazar/api-client';
import type { Locale, MessageKey } from '@tolbazar/i18n';
import { href } from './locale';
import { can, type Ability } from './roles';

export interface NavItem {
  key: string;
  label: MessageKey;
  href: string;
  ability: Ability;
}

/** A business's sections, shown only to roles that may use them (the API checks again). */
export function businessNav(locale: Locale, business: string, role: BusinessRole | undefined): NavItem[] {
  const items: NavItem[] = [
    { key: 'home', label: 'vendor.nav.home', href: href.business(locale, business), ability: 'business.view' },
    { key: 'business', label: 'vendor.nav.business', href: href.details(locale, business), ability: 'business.view' },
    { key: 'orders', label: 'vendor.nav.orders', href: href.orders(locale, business), ability: 'orders.view' },
    { key: 'deliveries', label: 'vendor.nav.deliveries', href: href.deliveries(locale, business), ability: 'orders.view' },
    { key: 'stores', label: 'vendor.nav.stores', href: href.stores(locale, business), ability: 'stores.view' },
    { key: 'products', label: 'vendor.nav.products', href: href.products(locale, business), ability: 'catalog.view' },
    { key: 'discounts', label: 'vendor.nav.discounts', href: href.discounts(locale, business), ability: 'discounts.view' },
    { key: 'drivers', label: 'vendor.nav.drivers', href: href.drivers(locale, business), ability: 'delivery.drivers.manage' },
    { key: 'ratings', label: 'vendor.nav.ratings', href: href.ratings(locale, business), ability: 'ratings.view' },
    { key: 'money', label: 'vendor.nav.money', href: href.money(locale, business), ability: 'finance.view' },
    { key: 'team', label: 'vendor.nav.team', href: href.team(locale, business), ability: 'members.view' },
  ];
  return items.filter((i) => can(role, i.ability));
}
