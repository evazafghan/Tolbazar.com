'use client';

import type { Locale } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { bffFetch } from '@/lib/client';

export function SignOutButton({ locale, label }: { locale: Locale; label: string }) {
  const router = useRouter();
  return (
    <button
      type="button"
      className={buttonClass('secondary')}
      onClick={async () => {
        await bffFetch(locale, 'auth/logout', { method: 'POST' }).catch(() => undefined);
        window.dispatchEvent(new CustomEvent('tb:cart', { detail: 0 }));
        router.replace(`/${locale}`);
        router.refresh();
      }}
    >
      {label}
    </button>
  );
}
