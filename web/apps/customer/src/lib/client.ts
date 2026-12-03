'use client';

import type { Cart, Problem } from '@tolbazar/api-client';
import type { Locale } from '@tolbazar/i18n/core';

/** Calls our own BFF (same origin; cookies are sent automatically). */
export async function bffFetch<T>(locale: Locale, path: string, init: RequestInit = {}): Promise<T> {
  const sep = path.includes('?') ? '&' : '?';
  const res = await fetch(`/bff/${path}${sep}locale=${locale}`, {
    ...init,
    headers: { Accept: 'application/json', ...(init.body ? { 'Content-Type': 'application/json' } : {}), ...init.headers },
  });
  if (res.status === 204) return undefined as T;
  const json = (await res.json().catch(() => null)) as unknown;
  if (!res.ok) throw Object.assign(new Error('BFF error'), { status: res.status, problem: (json ?? {}) as Partial<Problem> });
  return json as T;
}

export type BffError = Error & { status: number; problem: Partial<Problem> };
export const isBffError = (e: unknown): e is BffError => e instanceof Error && 'status' in e;

/** Tells the header badge that the cart changed (BFF also updates the tb_cart_count cookie). */
export function announceCart(cart: Cart) {
  window.dispatchEvent(new CustomEvent('tb:cart', { detail: cart.item_count }));
}

export function readCartCountCookie(): number {
  const m = document.cookie.match(/(?:^|;\s*)tb_cart_count=(\d+)/);
  return m ? Number(m[1]) : 0;
}
