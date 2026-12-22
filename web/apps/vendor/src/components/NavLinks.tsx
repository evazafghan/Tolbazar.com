'use client';

import { usePathname } from 'next/navigation';

export interface NavGroupView {
  label: string | null;
  /** `exact`: only this very page (a business's overview is the parent of every other section). */
  items: { key: string; href: string; label: string; exact?: boolean }[];
}

export function NavLinks({ groups, label }: { groups: NavGroupView[]; label: string }) {
  const pathname = usePathname() ?? '';
  const isCurrent = (href: string, exact?: boolean) => {
    const path = href.split('?')[0] ?? href;
    return exact || path.split('/').length <= 2 ? pathname === path : pathname === path || pathname.startsWith(`${path}/`);
  };
  return (
    <nav aria-label={label} className="grid gap-4" data-testid="vendor-nav">
      {groups.map((g, i) => (
        <div key={g.label ?? i} className="grid gap-1">
          {g.label ? <p className="px-2 text-xs font-bold uppercase text-text-muted-strong">{g.label}</p> : null}
          <ul className="grid gap-0.5">
            {g.items.map((item) => (
              <li key={item.key}>
                <a
                  href={item.href}
                  data-nav={item.key}
                  aria-current={isCurrent(item.href, item.exact) ? 'page' : undefined}
                  className="flex min-h-11 items-center rounded-md px-2 text-sm hover:bg-primary-soft aria-[current=page]:bg-primary-soft aria-[current=page]:font-bold aria-[current=page]:text-primary-dark"
                >
                  {item.label}
                </a>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </nav>
  );
}
