'use client';

import { formatNumber, type Locale } from '@tolbazar/i18n/core';
import { useEffect, useState } from 'react';
import { readCartCountCookie } from '@/lib/client';

/** Badge with the cart's item count, from the tb_cart_count cookie (no API call). */
export function CartCount({ locale }: { locale: Locale }) {
  const [count, setCount] = useState(0);
  useEffect(() => {
    setCount(readCartCountCookie());
    const onCart = (e: Event) => setCount(Number((e as CustomEvent<number>).detail));
    window.addEventListener('tb:cart', onCart);
    return () => window.removeEventListener('tb:cart', onCart);
  }, []);
  if (count <= 0) return null;
  return (
    <span
      data-testid="cart-count"
      className="absolute -top-1 -end-1 grid min-w-5 place-items-center rounded-pill bg-danger px-1 text-xs font-bold leading-none text-on-primary"
    >
      {formatNumber(Math.min(count, 99), locale)}
    </span>
  );
}
