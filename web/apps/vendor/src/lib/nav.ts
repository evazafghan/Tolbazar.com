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
  ];
  return items.filter((i) => can(role, i.ability));
}
