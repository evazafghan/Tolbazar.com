'use client';

import type { Address, NewAddress, Province } from '@tolbazar/api-client';
import type { createTranslator, Locale } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { LocateFixed } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

type T = ReturnType<typeof createTranslator>;
type Geo = { lat: number; lng: number } | 'locating' | 'denied' | null;

const field = 'grid gap-1';
const input = 'min-h-11 rounded-md border border-border bg-surface px-3';

/**
 * New delivery address. The location comes from the device (browser geolocation); no maps
 * provider is involved until one is chosen (Phase 8). Stores use it for distance-based fees.
 */
export function AddressForm({
  locale,
  provinces,
  t,
  onSaved,
  onCancel,
}: {
  locale: Locale;
  provinces: Province[];
  t: T;
  onSaved: (a: Address) => void;
  onCancel?: () => void;
}) {
  const [geo, setGeo] = useState<Geo>(null);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  function locate() {
    if (!('geolocation' in navigator)) return setGeo('denied');
    setGeo('locating');
    navigator.geolocation.getCurrentPosition(
      (p) => setGeo({ lat: Number(p.coords.latitude.toFixed(6)), lng: Number(p.coords.longitude.toFixed(6)) }),
      () => setGeo('denied'),
      { enableHighAccuracy: true, timeout: 15_000, maximumAge: 60_000 },
    );
  }

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!geo || typeof geo === 'string') return setError(t('address.locationRequired'));
    const f = new FormData(e.currentTarget);
    const text = (k: string) => String(f.get(k) ?? '').trim();
    const body: NewAddress = {
      label: text('label') || null,
      recipient_name: text('recipient_name'),
      recipient_phone: text('recipient_phone'),
      province_code: text('province_code'),
      landmark: text('landmark'),
      address_line: text('address_line') || null,
      location: geo,
    };
    setSaving(true);
    setError(null);
    try {
      const { data } = await bffFetch<{ data: Address }>(locale, 'addresses', { method: 'POST', body: JSON.stringify(body) });
      onSaved(data);
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code === 'VALIDATION_FAILED' ? t('error.VALIDATION_FAILED') : t('error.generic'));
    } finally {
      setSaving(false);
    }
  }

  return (
    <form onSubmit={(e) => void submit(e)} className="grid gap-3 rounded-md border border-border p-3" aria-label={t('checkout.addAddress')}>
      <label className={field}>
        <span>{t('address.label')}</span>
        <input name="label" maxLength={40} className={input} />
      </label>
      <label className={field}>
        <span>{t('address.recipientName')}</span>
        <input name="recipient_name" required minLength={2} maxLength={120} autoComplete="name" className={input} />
      </label>
      <label className={field}>
        <span>{t('address.recipientPhone')}</span>
        <input name="recipient_phone" required type="tel" inputMode="tel" dir="ltr" autoComplete="tel" placeholder="07XX XXX XXX" className={`${input} text-start`} />
        <span className="text-sm text-text-muted-strong">{t('auth.phoneHint')}</span>
      </label>
      <label className={field}>
        <span>{t('address.province')}</span>
        <select name="province_code" required defaultValue="" className={input}>
          <option value="" disabled>
            {t('address.chooseProvince')}
          </option>
          {provinces.map((p) => (
            <option key={p.code} value={p.code}>
              {p.name}
            </option>
          ))}
        </select>
      </label>
      <label className={field}>
        <span>{t('address.landmark')}</span>
        <textarea name="landmark" required minLength={3} maxLength={500} rows={2} placeholder={t('address.landmarkHint')} className="rounded-md border border-border p-2" />
      </label>
      <label className={field}>
        <span>{t('address.addressLine')}</span>
        <input name="address_line" maxLength={500} className={input} />
      </label>
      <div className={field}>
        <span>{t('address.location')}</span>
        <button type="button" onClick={locate} disabled={geo === 'locating'} className={buttonClass('secondary', 'sm', 'justify-self-start gap-2')}>
          <LocateFixed aria-hidden="true" className="size-4" />
          {geo === 'locating' ? t('address.locating') : t('address.useLocation')}
        </button>
        <span role="status" className="text-sm text-text-muted-strong">
          {geo && typeof geo === 'object' ? t('address.locationSet') : geo === 'denied' ? t('address.locationDenied') : t('address.locationRequired')}
        </span>
      </div>
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      <div className="flex flex-wrap gap-2">
        <button type="submit" disabled={saving} className={buttonClass('primary', 'sm')}>
          {t('address.save')}
        </button>
        {onCancel ? (
          <button type="button" onClick={onCancel} className={buttonClass('ghost', 'sm')}>
            {t('address.cancel')}
          </button>
        ) : null}
      </div>
    </form>
  );
}
