'use client';

import type { Cart } from '@tolbazar/api-client';
import type { Locale } from '@tolbazar/i18n/core';
import { Button } from '@tolbazar/ui';
import { Check, ShoppingCart } from 'lucide-react';
import { useState } from 'react';
import { announceCart, bffFetch, isBffError } from '@/lib/client';

type Labels = { add: string; added: string; outOfStock: string; errors: Record<string, string>; generic: string };

export function AddToCart({ locale, offer, inStock, labels }: { locale: Locale; offer: string; inStock: boolean; labels: Labels }) {
  const [state, setState] = useState<'idle' | 'busy' | 'added'>('idle');
  const [error, setError] = useState<string | null>(null);

  async function add() {
    setState('busy');
    setError(null);
    try {
      const { data } = await bffFetch<{ data: Cart }>(locale, 'cart/add', { method: 'POST', body: JSON.stringify({ offer, qty: 1 }) });
      announceCart(data);
      setState('added');
    } catch (e) {
      const code = isBffError(e) ? e.problem.code : undefined;
      setError((code && labels.errors[code]) || labels.generic);
      setState('idle');
    }
  }

  return (
    <div className="flex flex-col gap-1">
      <Button onClick={add} disabled={!inStock || state === 'busy'} aria-live="polite" className="w-full">
        {state === 'added' ? <Check aria-hidden="true" className="size-5" /> : <ShoppingCart aria-hidden="true" className="size-5" />}
        {!inStock ? labels.outOfStock : state === 'added' ? labels.added : labels.add}
      </Button>
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
    </div>
  );
}
