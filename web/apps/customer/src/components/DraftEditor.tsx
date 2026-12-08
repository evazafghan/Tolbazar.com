'use client';

import type { AuctionDetail } from '@tolbazar/api-client';
import { createTranslator, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { ImagePlus, Trash2 } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { useRef, useState } from 'react';
import { AUCTION_LIMITS } from '@/lib/auctions';
import { bffFetch, isBffError } from '@/lib/client';

/** A seller's own auction: photos while it is a draft, then send for review or cancel. */
export function DraftEditor({ locale, auction: a, messages }: { locale: Locale; auction: AuctionDetail; messages: Pick<Messages, 'auctions' | 'error'> }) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const file = useRef<HTMLInputElement>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const draft = a.status === 'draft';
  const cancellable = ['draft', 'pending_review', 'scheduled', 'live'].includes(a.status) && a.bid_count === 0;

  async function run(fn: () => Promise<unknown>) {
    setBusy(true);
    setError(null);
    try {
      await fn();
    } catch (err) {
      const code = isBffError(err) ? err.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
      router.refresh();
    }
  }

  async function upload(files: FileList | null) {
    const f = files?.[0];
    if (!f) return;
    const body = new FormData();
    body.append('image', f, f.name);
    await run(async () => {
      const res = await fetch(`/bff/my-auctions/${a.uuid}/images?locale=${locale}`, { method: 'POST', body, headers: { Accept: 'application/json' } });
      if (!res.ok) throw Object.assign(new Error('upload'), { status: res.status, problem: await res.json().catch(() => ({})) });
    });
    if (file.current) file.current.value = '';
  }

  return (
    <div className="grid gap-4">
      <section className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
        <h2 className="text-md font-bold">{t('auctions.sell.photos')}</h2>
        <p className="text-sm text-text-muted-strong">{t('auctions.sell.photosHint', { max: formatNumber(AUCTION_LIMITS.maxPhotos, locale) })}</p>
        <ul className="grid grid-cols-3 gap-2 sm:grid-cols-4">
          {a.images.map((img) => (
            <li key={img.uuid} className="relative">
              {/* eslint-disable-next-line @next/next/no-img-element -- server-made WebP variants */}
              <img src={img.urls.sm.webp} alt="" width={img.width} height={img.height} className="aspect-square w-full rounded-md object-cover" />
              {draft ? (
                <button
                  type="button"
                  disabled={busy}
                  onClick={() => void run(() => bffFetch(locale, `my-auctions/${a.uuid}/images/${img.uuid}`, { method: 'DELETE' }))}
                  className="absolute end-1 top-1 grid size-11 place-items-center rounded-md bg-surface/90 text-danger"
                  aria-label={t('auctions.sell.removePhoto')}
                >
                  <Trash2 aria-hidden="true" className="size-5" />
                </button>
              ) : null}
            </li>
          ))}
        </ul>
        {draft && a.images.length < AUCTION_LIMITS.maxPhotos ? (
          <label className={buttonClass('secondary', 'sm', 'cursor-pointer justify-self-start')}>
            <ImagePlus aria-hidden="true" className="size-5" />
            {t('auctions.sell.addPhoto')}
            <input ref={file} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" disabled={busy} onChange={(e) => void upload(e.target.files)} data-testid="photo-input" />
          </label>
        ) : null}
      </section>

      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
      <div className="flex flex-wrap gap-2">
        {draft ? (
          <button type="button" disabled={busy} onClick={() => void run(() => bffFetch(locale, `my-auctions/${a.uuid}/submit`, { method: 'POST' }))} className={buttonClass('primary', 'md')}>
            {t('auctions.sell.submit')}
          </button>
        ) : null}
        {cancellable ? (
          <button type="button" disabled={busy} onClick={() => void run(() => bffFetch(locale, `my-auctions/${a.uuid}/cancel`, { method: 'POST' }))} className={buttonClass('ghost', 'md')}>
            {t('auctions.sell.cancel')}
          </button>
        ) : null}
      </div>
      {draft ? <p className="text-sm text-text-muted-strong">{t('auctions.sell.submitHint')}</p> : null}
    </div>
  );
}
