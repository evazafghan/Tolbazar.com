'use client';

import type { Locale } from '@tolbazar/i18n/core';
import { Heart } from 'lucide-react';
import { usePathname, useRouter } from 'next/navigation';
import { useState } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

/** Saves an offer; guests are sent to sign in and brought back. */
export function WishlistButton({
  locale,
  offer,
  initialSaved = false,
  labels,
}: {
  locale: Locale;
  offer: string;
  initialSaved?: boolean;
  labels: { save: string; saved: string; remove: string };
}) {
  const [saved, setSaved] = useState(initialSaved);
  const [busy, setBusy] = useState(false);
  const router = useRouter();
  const path = usePathname();

  async function toggle() {
    setBusy(true);
    try {
      await bffFetch(locale, `wishlist/${offer}`, { method: saved ? 'DELETE' : 'PUT' });
      setSaved(!saved);
      router.refresh();
    } catch (e) {
      if (isBffError(e) && e.status === 401) router.push(`/${locale}/signin?next=${encodeURIComponent(path ?? `/${locale}`)}`);
    } finally {
      setBusy(false);
    }
  }

  return (
    <button
      type="button"
      onClick={toggle}
      disabled={busy}
      aria-pressed={saved}
      aria-label={saved ? labels.remove : labels.save}
      className="inline-flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-primary-dark hover:bg-primary-soft"
    >
      <Heart aria-hidden="true" className={saved ? 'size-5 fill-danger text-danger' : 'size-5'} />
      {saved ? labels.saved : labels.save}
    </button>
  );
}
