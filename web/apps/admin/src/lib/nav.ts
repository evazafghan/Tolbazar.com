import type { Locale, MessageKey } from '@tolbazar/i18n';
import { AREAS, type AreaGroup } from './areas';
import { href } from './locale';

export interface NavItem {
  key: string;
  label: MessageKey;
  href: string;
  permission: string;
}
export interface NavGroup {
  label: MessageKey | null;
  items: NavItem[];
}

/** Sections, each behind the permission its API needs; the API enforces it again (ADMIN_DASHBOARD.md §1). */
export function navigation(locale: Locale, permissions: readonly string[]): NavGroup[] {
  const main: NavItem[] = [
    { key: 'dashboard', label: 'admin.nav.dashboard', href: href.dashboard(locale), permission: 'dashboard.view' },
    { key: 'reports', label: 'admin.nav.reports', href: href.reports(locale), permission: 'reports.view' },
    { key: 'orders', label: 'admin.nav.orders', href: href.orders(locale), permission: 'orders.view' },
    { key: 'users', label: 'admin.nav.users', href: href.users(locale), permission: 'users.manage' },
    { key: 'audit', label: 'admin.nav.audit', href: href.audit(locale), permission: 'audit.view' },
  ];
  const group = (g: AreaGroup): NavItem[] =>
    AREAS.filter((a) => a.group === g).map((a) => ({
      key: a.key,
      label: `admin.area.${a.title}` as MessageKey,
      href: href.area(locale, a.key),
      permission: a.permission,
    }));
  const stars = [
    ...group('stars'),
    { key: 'stars-wallet', label: 'admin.area.starsWallet' as MessageKey, href: href.wallet(locale), permission: 'stars.manage' },
  ];
  const allowed = (items: NavItem[]) => items.filter((i) => permissions.includes(i.permission));
  // Finance staff without reports.view still reach the finance report.
  if (!permissions.includes('reports.view') && permissions.includes('finance.view')) {
    main[1] = { key: 'reports', label: 'admin.nav.reports', href: href.reports(locale, { tab: 'finance' }), permission: 'finance.view' };
  }
  const groups: NavGroup[] = [
    { label: null, items: allowed(main) },
    { label: 'admin.nav.groupReview', items: allowed(group('review')) },
    { label: 'admin.nav.groupMoney', items: allowed(group('money')) },
    { label: 'admin.nav.groupStars', items: allowed(stars) },
    { label: 'admin.nav.groupSetup', items: allowed(group('setup')) },
  ];
  return groups.filter((g) => g.items.length > 0);
}
