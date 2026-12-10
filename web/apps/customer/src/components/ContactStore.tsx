'use client';

import type { ProductContact } from '@tolbazar/api-client';
import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { buttonClass } from '@tolbazar/ui';
import { Phone } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

/** Enquiry-only listings (real estate, vehicles): the store's phone, for signed-in customers. */
export function ContactStore({ locale, product, messages }: { locale: Locale; product: string; messages: Pick<Messages, 'vertical' | 'error'> }) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [stores, setStores] = useState<ProductContact['stores'] | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function load() {
    setBusy(true);
    setError(null);
    try {
      setStores((await bffFetch<{ data: ProductContact }>(locale, `products/${product}/contact`)).data.stores);
    } catch (e) {
      if (isBffError(e) && e.status === 401) return router.push(`/${locale}/signin?next=${encodeURIComponent(`/${locale}/p/${product}`)}`);
      const code = isBffError(e) ? e.problem.code : undefined;
      setError(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="grid gap-2" data-testid="contact-store">
      <p className="text-sm">{t('vertical.enquiry')}</p>
      {stores === null ? (
        <button type="button" onClick={() => void load()} disabled={busy} aria-busy={busy} className={buttonClass('primary', 'md')}>
          <Phone aria-hidden="true" className="size-4" />
          {busy ? t('vertical.contactLoading') : t('vertical.contact')}
        </button>
      ) : (
        <ul className="grid gap-2">
          {stores.map((s) =>
            s.phone ? (
              <li key={s.uuid}>
                <a href={`tel:${s.phone}`} className={buttonClass('primary', 'md', 'w-full')}>
                  <Phone aria-hidden="true" className="size-4" />
                  {t('vertical.call', { store: s.name ?? '' })}
                  <bdi dir="ltr">{s.phone}</bdi>
                </a>
              </li>
            ) : (
              <li key={s.uuid} className="text-sm text-text-muted-strong">
                {t('vertical.noPhone')}
              </li>
            ),
          )}
        </ul>
      )}
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
    </div>
  );
}
