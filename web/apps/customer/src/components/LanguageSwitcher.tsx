'use client';

import { locales, type Locale } from '@tolbazar/i18n/core';
import { Languages } from 'lucide-react';
import { usePathname, useSearchParams } from 'next/navigation';

/** Links to the same page in each locale and remembers the choice (tb_locale cookie). */
export function LanguageSwitcher({ locale, label, names }: { locale: Locale; label: string; names: Record<Locale, string> }) {
  const pathname = usePathname() ?? `/${locale}`;
  const search = useSearchParams();
  const rest = pathname.replace(/^\/(ps|fa|en)(?=\/|$)/, '');
  const qs = search?.toString();
  return (
    <nav aria-label={label} className="flex items-center gap-1">
      <Languages aria-hidden="true" className="size-4 text-on-primary" />
      {locales.map((l) => (
        <a
          key={l}
          href={`/${l}${rest}${qs ? `?${qs}` : ''}`}
          lang={l === 'en' ? 'en' : l}
          hrefLang={l}
          aria-current={l === locale ? 'true' : undefined}
          onClick={() => {
            document.cookie = `tb_locale=${l}; path=/; max-age=31536000; samesite=lax`;
          }}
          className="inline-flex min-h-11 items-center rounded-sm px-2 text-sm text-on-primary aria-[current]:font-bold aria-[current]:underline"
        >
          {names[l]}
        </a>
      ))}
    </nav>
  );
}
