import type { ReactNode } from 'react';
import { NavLinks } from '@/components/NavLinks';
import { Status } from '@/components/ui';
import { currentBusiness } from '@/lib/api';
import { href, label, routeT } from '@/lib/locale';
import { businessNav } from '@/lib/nav';

/** A business's pages: its name, my role and the sections my role may use. Not my business → 404. */
export default async function BusinessLayout({ children, params }: { children: ReactNode; params: Promise<{ locale: string; business: string }> }) {
  const { locale, t } = await routeT(params);
  const { business } = await params;
  const b = await currentBusiness(locale, business);
  const groups = [{ label: null, items: businessNav(locale, b.uuid, b.my_role).map((i) => ({ key: i.key, href: i.href, label: t(i.label), exact: i.key === 'home' })) }];
  return (
    <div className="mx-auto grid max-w-6xl gap-4 px-4 py-4 md:grid-cols-[14rem_1fr]">
      <aside className="grid content-start gap-3">
        <div className="grid gap-1">
          <p className="font-bold" data-testid="business-name">
            {b.display_name ?? b.legal_name}
          </p>
          <p className="flex flex-wrap items-center gap-2 text-sm text-text-muted-strong">
            {label(t, 'vendor.role', b.my_role)} <Status t={t} value={b.status} />
          </p>
          <a href={href.start(locale)} className="text-xs text-primary-dark underline">
            {t('vendor.nav.switch')}
          </a>
        </div>
        <NavLinks groups={groups} label={t('vendor.nav.label')} />
      </aside>
      <main id="main" className="grid min-w-0 content-start gap-6">
        {children}
      </main>
    </div>
  );
}
