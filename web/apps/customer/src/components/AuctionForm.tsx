'use client';

import type { AuctionDetail, Province } from '@tolbazar/api-client';
import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';
import { AUCTION_LIMITS, DURATION_CHOICES, parseAfn } from '@/lib/auctions';
import { bffFetch, isBffError } from '@/lib/client';

export type CategoryOption = { uuid: string; name: string };

/** New auction draft. Text is saved in the language the seller is using. Amounts are whole afghani. */
export function AuctionForm({
  locale,
  categories,
  provinces,
  defaultProvince,
  draftHref,
  messages,
}: {
  locale: Locale;
  categories: CategoryOption[];
  provinces: Province[];
  defaultProvince: string;
  draftHref: string;
  messages: Pick<Messages, 'auctions' | 'error' | 'product'>;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function save(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const get = (k: string) => String(f.get(k) ?? '').trim();
    const starting = parseAfn(get('starting_price'));
    const increment = parseAfn(get('min_increment'));
    const reserve = get('reserve_price') ? parseAfn(get('reserve_price')) : null;
    if (starting === null || increment === null || (get('reserve_price') && reserve === null)) {
      setError(t('error.VALIDATION_FAILED'));
      return;
    }
    const startsAt = get('starts_at');
    setBusy(true);
    setError(null);
    try {
      const r = await bffFetch<{ data: AuctionDetail }>(locale, 'my-auctions', {
        method: 'POST',
        body: JSON.stringify({
          title: { [locale]: get('title') },
          description: { [locale]: get('description') },
          condition: get('condition'),
          category_uuid: get('category_uuid'),
          province: get('province'),
          starting_price: starting,
          reserve_price: reserve,
          min_increment: increment,
          duration_hours: Number(get('duration_hours')),
          starts_at: startsAt ? new Date(startsAt).toISOString() : null,
          allows_pickup: f.get('allows_pickup') === '1',
          allows_seller_delivery: f.get('allows_seller_delivery') === '1',
        }),
      });
      router.push(draftHref.replace('__uuid__', r.data.uuid));
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
      setBusy(false);
    }
  }

  const field = 'min-h-11 rounded-md border border-border bg-surface px-3';
  const label = 'text-sm font-medium';
  return (
    <form onSubmit={(e) => void save(e)} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
      <h2 className="text-md font-bold">{t('auctions.sell.newAuction')}</h2>
      <p className="text-xs text-text-muted-strong">{t('auctions.sell.languageHint')}</p>
      <label className="grid gap-1">
        <span className={label}>{t('auctions.sell.itemTitle')}</span>
        <input name="title" required minLength={AUCTION_LIMITS.titleMin} maxLength={AUCTION_LIMITS.titleMax} className={field} />
      </label>
      <label className="grid gap-1">
        <span className={label}>{t('auctions.sell.description')}</span>
        <textarea name="description" required minLength={AUCTION_LIMITS.descriptionMin} maxLength={AUCTION_LIMITS.descriptionMax} rows={4} className="rounded-md border border-border p-2" />
      </label>
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.category')}</span>
          <select name="category_uuid" required className={field}>
            {categories.map((c) => (
              <option key={c.uuid} value={c.uuid}>
                {c.name}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.condition')}</span>
          <select name="condition" defaultValue="used" className={field}>
            {(['new', 'used', 'refurbished'] as const).map((c) => (
              <option key={c} value={c}>
                {t(`product.condition.${c}`)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.startingPrice')}</span>
          <input name="starting_price" required inputMode="numeric" dir="ltr" className={field} />
        </label>
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.increment')}</span>
          <input name="min_increment" required inputMode="numeric" dir="ltr" defaultValue="50" className={field} />
        </label>
        <label className="grid gap-1 sm:col-span-2">
          <span className={label}>{t('auctions.sell.reservePrice')}</span>
          <input name="reserve_price" inputMode="numeric" dir="ltr" className={field} aria-describedby="reserve-hint" />
          <span id="reserve-hint" className="text-xs text-text-muted-strong">
            {t('auctions.sell.reserveHint')}
          </span>
        </label>
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.duration')}</span>
          <select name="duration_hours" defaultValue="168" className={field}>
            {DURATION_CHOICES.map((h) => (
              <option key={h} value={h}>
                {h % 24 === 0 ? t('auctions.sell.days', { count: h / 24 }) : t('auctions.sell.hours', { count: h })}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className={label}>{t('auctions.sell.province')}</span>
          <select name="province" defaultValue={defaultProvince} className={field}>
            {provinces.map((p) => (
              <option key={p.code} value={p.code}>
                {p.name}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 sm:col-span-2">
          <span className={label}>{t('auctions.sell.startsAt')}</span>
          <input name="starts_at" type="datetime-local" className={field} />
        </label>
      </div>
      <fieldset className="grid gap-1">
        <legend className={`${label} mb-1`}>{t('auctions.sell.handover')}</legend>
        <label className="flex min-h-11 items-center gap-3">
          <input type="checkbox" name="allows_pickup" value="1" defaultChecked className="size-5 accent-primary-dark" />
          {t('auctions.pickup')}
        </label>
        <label className="flex min-h-11 items-center gap-3">
          <input type="checkbox" name="allows_seller_delivery" value="1" className="size-5 accent-primary-dark" />
          {t('auctions.sellerDelivery')}
        </label>
      </fieldset>
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      <button type="submit" disabled={busy} className={buttonClass('primary', 'md', 'justify-self-start')}>
        {t('auctions.sell.saveDraft')}
      </button>
    </form>
  );
}
