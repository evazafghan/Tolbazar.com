'use client';

import type { Province, SellerProfile } from '@tolbazar/api-client';
import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

export function SellerProfileForm({
  locale,
  provinces,
  profile,
  messages,
}: {
  locale: Locale;
  provinces: Province[];
  profile: SellerProfile | null;
  messages: Pick<Messages, 'auctions' | 'error'>;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function save(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy(true);
    setError(null);
    try {
      await bffFetch(locale, 'seller-profile', {
        method: 'PUT',
        body: JSON.stringify({ display_name: String(f.get('display_name') ?? ''), province: String(f.get('province') ?? ''), bio: String(f.get('bio') ?? '') }),
      });
      router.refresh();
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
    }
  }

  const field = 'min-h-11 rounded-md border border-border bg-surface px-3';
  return (
    <form onSubmit={(e) => void save(e)} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
      <h2 className="text-md font-bold">{t('auctions.sell.profileTitle')}</h2>
      <p className="text-sm text-text-muted-strong">{t('auctions.sell.profileHint')}</p>
      <label className="grid gap-1">
        <span className="text-sm font-medium">{t('auctions.sell.displayName')}</span>
        <input name="display_name" required minLength={2} maxLength={80} defaultValue={profile?.display_name ?? ''} className={field} />
      </label>
      <label className="grid gap-1">
        <span className="text-sm font-medium">{t('auctions.sell.province')}</span>
        <select name="province" required defaultValue={profile?.province?.code ?? 'AF-KAB'} className={field}>
          {provinces.map((p) => (
            <option key={p.code} value={p.code}>
              {p.name}
            </option>
          ))}
        </select>
      </label>
      <label className="grid gap-1">
        <span className="text-sm font-medium">{t('auctions.sell.bio')}</span>
        <textarea name="bio" maxLength={500} rows={2} defaultValue={profile?.bio ?? ''} className="rounded-md border border-border p-2" />
      </label>
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      <button type="submit" disabled={busy} className={buttonClass('primary', 'md', 'justify-self-start')}>
        {t('auctions.sell.saveProfile')}
      </button>
    </form>
  );
}
