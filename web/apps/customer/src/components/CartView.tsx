'use client';

import type { Cart, CartIssue } from '@tolbazar/api-client';
import { createTranslator, formatMoney, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { EmptyState, ErrorState, PriceText, ProductCardSkeleton, ProductImage, QuantityStepper, StatusBadge, buttonClass } from '@tolbazar/ui';
import { ShoppingCart } from 'lucide-react';
import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { announceCart, bffFetch, isBffError } from '@/lib/client';

type CartMessages = Pick<Messages, 'cart' | 'product' | 'error' | 'common'>;

export function CartView({ locale, messages }: { locale: Locale; messages: CartMessages }) {
  const t = createTranslator(locale, messages);
  const [cart, setCart] = useState<Cart | null>(null);
  const [failed, setFailed] = useState(false);
  const [busy, setBusy] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const load = useCallback(async () => {
    setFailed(false);
    try {
      const { data } = await bffFetch<{ data: Cart }>(locale, 'cart');
      setCart(data);
      announceCart(data);
    } catch {
      setFailed(true);
    }
  }, [locale]);
  useEffect(() => void load(), [load]);

  async function mutate(key: string, path: string, init: RequestInit) {
    setBusy(key);
    setNotice(null);
    try {
      const { data } = await bffFetch<{ data: Cart }>(locale, path, init);
      setCart(data);
      announceCart(data);
    } catch (e) {
      const code = isBffError(e) ? e.problem.code : undefined;
      setNotice(code && code in messages.error ? t(`error.${code}` as never) : t('error.generic'));
      void load();
    } finally {
      setBusy(null);
    }
  }
  const setQty = (offer: string, qty: number) =>
    mutate(offer, `cart/items/${offer}`, qty <= 0 ? { method: 'DELETE' } : { method: 'PUT', body: JSON.stringify({ qty }) });

  const issueText = (i: CartIssue) =>
    i.code === 'INSUFFICIENT_STOCK'
      ? t('cart.issue.INSUFFICIENT_STOCK', { available: i.available })
      : i.code === 'QUANTITY_LIMIT'
        ? t('cart.issue.QUANTITY_LIMIT', { max: i.max_per_order })
        : t('cart.issue.UNAVAILABLE');

  if (failed) {
    return (
      <ErrorState
        title={t('error.title')}
        hint={t('error.generic')}
        action={
          <button type="button" className={buttonClass('secondary')} onClick={() => void load()}>
            {t('common.retry')}
          </button>
        }
      />
    );
  }
  if (!cart) {
    return (
      <div className="grid gap-3" aria-busy="true" aria-label={t('common.loading')}>
        <ProductCardSkeleton />
      </div>
    );
  }
  if (cart.groups.length === 0) {
    return (
      <EmptyState
        icon={<ShoppingCart aria-hidden="true" className="size-8" />}
        title={t('cart.empty')}
        hint={t('cart.emptyHint')}
        action={
          <Link href={`/${locale}`} className={buttonClass('primary')}>
            {t('cart.startShopping')}
          </Link>
        }
      />
    );
  }

  const stepperLabels = { increase: t('cart.increase'), decrease: t('cart.decrease'), remove: t('cart.remove'), quantity: t('product.quantity') };
  return (
    <div className="grid gap-4 lg:grid-cols-[1fr_20rem] lg:items-start">
      <div className="grid gap-4">
        {notice ? (
          <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm">
            {notice}
          </p>
        ) : null}
        {cart.groups.map((g, gi) => (
          <section key={g.store?.uuid ?? gi} aria-labelledby={`store-${gi}`} className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
            <h2 id={`store-${gi}`} className="text-md font-bold">
              {g.store ? (
                <Link href={`/${locale}/s/${g.store.slug}`} className="hover:underline">
                  {g.store.name}
                </Link>
              ) : null}
            </h2>
            <ul className="grid gap-3">
              {g.items.map((item) => (
                <li key={item.offer_uuid} data-testid="cart-line" className="grid grid-cols-[4.5rem_1fr] gap-3 border-t border-border pt-3 first:border-0 first:pt-0">
                  <ProductImage
                    image={item.listing?.product.image ?? null}
                    alt=""
                    sizes="72px"
                    placeholderLabel={t('common.demoImage')}
                  />
                  <div className="grid gap-1">
                    {item.listing ? (
                      <Link href={`/${locale}/p/${item.listing.product.uuid}`} className="line-clamp-2 text-sm font-medium hover:underline">
                        {item.listing.product.name}
                      </Link>
                    ) : (
                      <span className="text-sm text-text-muted-strong">{t('cart.issue.UNAVAILABLE')}</span>
                    )}
                    {item.unit_price ? <PriceText current={item.unit_price} compareAt={item.listing?.price.compare_at ?? null} /> : null}
                    {item.issues.map((i) => (
                      <StatusBadge key={i.code} tone="danger">
                        {issueText(i)}
                      </StatusBadge>
                    ))}
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <QuantityStepper
                        value={item.qty}
                        display={formatNumber(item.qty, locale)}
                        max={item.listing?.max_per_order ?? null}
                        disabled={busy !== null}
                        onChange={(q) => void setQty(item.offer_uuid, q)}
                        labels={stepperLabels}
                      />
                      {item.line_total ? <span className="font-bold">{item.line_total.formatted}</span> : null}
                    </div>
                  </div>
                </li>
              ))}
            </ul>
            <div className="flex items-center justify-between border-t border-border pt-3">
              <span>{t('cart.subtotal')}</span>
              <span className="font-bold">{g.subtotal.formatted}</span>
            </div>
            {!g.meets_min_order && g.min_order ? (
              <p className="text-sm text-text-muted-strong">
                {t('cart.minOrderNotMet', {
                  amount: formatMoney(g.min_order.amount - g.subtotal.amount, g.min_order.currency, locale),
                })}
              </p>
            ) : null}
          </section>
        ))}
        <button type="button" onClick={() => void mutate('clear', 'cart/items', { method: 'DELETE' })} disabled={busy !== null} className={buttonClass('ghost', 'sm', 'justify-self-start')}>
          {t('cart.clear')}
        </button>
      </div>
      <aside className="sticky top-4 grid gap-3 rounded-lg bg-surface p-4 shadow-card" aria-label={t('cart.total')}>
        <div className="flex items-center justify-between text-sm text-text-muted-strong">
          <span>{t('cart.items', { count: cart.item_count })}</span>
        </div>
        <div className="flex items-center justify-between text-lg">
          <span className="font-bold">{t('cart.total')}</span>
          <span data-testid="cart-total" className="font-bold">
            {cart.subtotal.formatted}
          </span>
        </div>
        {cart.has_issues ? <p className="text-sm text-danger">{t('cart.fixIssues')}</p> : null}
        {/* Guests are sent to sign in by the checkout page and brought back (the cart is merged). */}
        {cart.has_issues || cart.groups.some((g) => !g.meets_min_order) ? (
          <button type="button" disabled className={buttonClass('primary', 'md', 'w-full')}>
            {t('cart.checkout')}
          </button>
        ) : (
          <Link href={`/${locale}/checkout`} className={buttonClass('primary', 'md', 'w-full')}>
            {t('cart.checkout')}
          </Link>
        )}
      </aside>
    </div>
  );
}
