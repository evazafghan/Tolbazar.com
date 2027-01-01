'use client';

import type { Address, Coupon, FulfillmentMethod, Order, Province, Quote, QuoteGroup } from '@tolbazar/api-client';
import { createTranslator, formatNumber, type Locale, type Messages } from '@tolbazar/i18n/core';
import { EmptyState, ErrorState, ProductCardSkeleton, StatusBadge, buttonClass } from '@tolbazar/ui';
import { ShoppingCart } from 'lucide-react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useCallback, useEffect, useRef, useState } from 'react';
import { AddressForm } from '@/components/AddressForm';
import { bffFetch, isBffError } from '@/lib/client';

type CheckoutMessages = Pick<Messages, 'checkout' | 'address' | 'cart' | 'error' | 'common' | 'auth'>;
type T = ReturnType<typeof createTranslator>;

/** Errors after which the quote is stale: re-price and let the customer look again. */
const REQUOTE = new Set(['QUOTE_EXPIRED', 'PRICE_CHANGED', 'STOCK_CHANGED', 'QUOTE_ALREADY_PLACED', 'QUOTE_NOT_FOUND', 'QUOTE_NOT_PLACEABLE']);
const COUPON_ISSUES = new Set(['COUPON_NOT_FOUND', 'COUPON_USED', 'COUPON_EXPIRED', 'COUPON_CURRENCY', 'COUPON_MIN_ORDER']);

export function etaText(t: T, locale: Locale, eta: { min: number; max: number } | null): string | null {
  if (!eta) return null;
  const hours = eta.min >= 60;
  const [min, max] = hours ? [Math.max(1, Math.round(eta.min / 60)), Math.max(1, Math.round(eta.max / 60))] : [eta.min, eta.max];
  const n = (v: number) => formatNumber(v, locale);
  if (min === max) return hours ? t('checkout.etaHoursExact', { min: n(min) }) : t('checkout.etaExact', { min: n(min) });
  return hours ? t('checkout.etaHours', { min: n(min), max: n(max) }) : t('checkout.eta', { min: n(min), max: n(max) });
}

export function CheckoutView({
  locale,
  initialAddresses,
  provinces,
  coupons,
  messages,
}: {
  locale: Locale;
  initialAddresses: Address[];
  provinces: Province[];
  /** The customer's usable Stars coupons. */
  coupons: Coupon[];
  messages: CheckoutMessages;
}) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [addresses, setAddresses] = useState(initialAddresses);
  const [addressId, setAddressId] = useState<string | null>(
    (initialAddresses.find((a) => a.is_default) ?? initialAddresses[0])?.uuid ?? null,
  );
  const [choices, setChoices] = useState<Record<string, FulfillmentMethod>>({});
  const [couponId, setCouponId] = useState<string | null>(null);
  const [quote, setQuote] = useState<Quote | null>(null);
  const [state, setState] = useState<'loading' | 'ready' | 'empty' | 'failed'>('loading');
  const [notice, setNotice] = useState<string | null>(null);
  const [adding, setAdding] = useState(initialAddresses.length === 0);
  const [note, setNote] = useState('');
  const [placing, setPlacing] = useState(false);
  // A new price is on its way (the customer changed a choice): the quote on screen is not the one
  // that would be placed, so "Place order" waits for it.
  const [quoting, setQuoting] = useState(false);
  const seq = useRef(0);

  const errorText = useCallback(
    (code: string | undefined) => (code && code in messages.error ? t(`error.${code}` as never) : t('error.generic')),
    [messages.error, t],
  );

  const requote = useCallback(
    async (addr: string | null, picks: Record<string, FulfillmentMethod>, coupon: string | null) => {
      const mine = ++seq.current;
      setState((s) => (s === 'ready' ? s : 'loading'));
      setQuoting(true);
      try {
        const { data } = await bffFetch<{ data: Quote }>(locale, 'checkout/quote', {
          method: 'POST',
          body: JSON.stringify({ address_id: addr, fulfillment: Object.entries(picks).map(([store, method]) => ({ store, method })), coupon }),
        });
        if (mine !== seq.current) return; // a newer request is on its way
        setQuote(data);
        setState('ready');
        setQuoting(false);
      } catch (e) {
        if (mine !== seq.current) return;
        setQuoting(false);
        if (isBffError(e) && e.status === 401) return router.replace(`/${locale}/signin?next=${encodeURIComponent(`/${locale}/checkout`)}`);
        if (isBffError(e) && e.problem.code === 'CART_EMPTY') return setState('empty');
        setState('failed');
      }
    },
    [locale, router],
  );

  useEffect(() => void requote(addressId, choices, couponId), [requote, addressId, choices, couponId]);

  // Re-price shortly before the quote expires so "Place order" never uses a stale one.
  useEffect(() => {
    if (!quote) return;
    const ms = new Date(quote.expires_at).getTime() - Date.now() - 30_000;
    const id = window.setTimeout(() => void requote(addressId, choices, couponId), Math.max(ms, 5_000));
    return () => window.clearTimeout(id);
  }, [quote, requote, addressId, choices, couponId]);

  function chooseAddress(uuid: string | null) {
    setNotice(null);
    setAddressId(uuid);
    setChoices({}); // let each store's default method apply for the new address
  }

  async function place() {
    if (!quote?.placeable || quoting) return;
    setPlacing(true);
    setNotice(null);
    try {
      const { data } = await bffFetch<{ data: Order }>(locale, 'orders', {
        method: 'POST',
        // One key per quote: a retry or double submit replays the first result.
        headers: { 'Idempotency-Key': `checkout-${quote.quote_id}` },
        body: JSON.stringify({ quote_id: quote.quote_id, note: note.trim() || null }),
      });
      window.dispatchEvent(new CustomEvent('tb:cart', { detail: 0 }));
      router.push(`/${locale}/orders/${data.uuid}?placed=1`);
    } catch (e) {
      const code = isBffError(e) ? e.problem.code : undefined;
      setNotice(code && REQUOTE.has(code) ? t('checkout.changed') : errorText(code));
      if (code && REQUOTE.has(code)) void requote(addressId, choices, couponId);
      setPlacing(false);
    }
  }

  if (state === 'failed') {
    return (
      <ErrorState
        title={t('error.title')}
        hint={t('error.generic')}
        action={
          <button type="button" className={buttonClass('secondary')} onClick={() => void requote(addressId, choices, couponId)}>
            {t('common.retry')}
          </button>
        }
      />
    );
  }
  if (state === 'empty') {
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
  if (!quote) {
    return (
      <div className="grid gap-3" aria-busy="true" aria-label={t('common.loading')}>
        <ProductCardSkeleton />
      </div>
    );
  }

  return (
    <div className="grid gap-4 lg:grid-cols-[1fr_20rem] lg:items-start">
      <div className="grid gap-4">
        {notice ? (
          <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm">
            {notice}
          </p>
        ) : null}

        <fieldset className="grid gap-2 rounded-lg bg-surface p-4 shadow-card">
          <legend className="float-start mb-2 w-full text-md font-bold">{t('checkout.deliverTo')}</legend>
          {addresses.map((a) => (
            <label key={a.uuid} className="flex min-h-11 cursor-pointer items-start gap-3 rounded-md p-2 hover:bg-primary-soft">
              <input type="radio" name="address" className="mt-1 size-5 accent-primary-dark" checked={addressId === a.uuid} onChange={() => chooseAddress(a.uuid)} />
              <span className="grid">
                <span className="font-medium">{a.label || a.recipient_name}</span>
                <span className="text-sm text-text-muted-strong">
                  {a.landmark}
                  {a.province ? ` · ${a.province.name}` : ''}
                </span>
              </span>
            </label>
          ))}
          <label className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md p-2 hover:bg-primary-soft">
            <input type="radio" name="address" className="size-5 accent-primary-dark" checked={addressId === null} onChange={() => chooseAddress(null)} />
            <span>{t('checkout.noAddress')}</span>
          </label>
          {adding ? (
            <AddressForm
              locale={locale}
              provinces={provinces}
              t={t}
              onCancel={addresses.length ? () => setAdding(false) : undefined}
              onSaved={(a) => {
                setAddresses((list) => [...list, a]);
                setAdding(false);
                chooseAddress(a.uuid);
              }}
            />
          ) : (
            <button type="button" className={buttonClass('ghost', 'sm', 'justify-self-start')} onClick={() => setAdding(true)}>
              {t('checkout.addAddress')}
            </button>
          )}
        </fieldset>

        {quote.groups.map((g, gi) => (
          <StoreGroup
            key={g.store.uuid}
            group={g}
            index={gi}
            t={t}
            locale={locale}
            selected={choices[g.store.uuid] ?? g.fulfillment.method}
            onChoose={(method) => {
              setNotice(null);
              setChoices((c) => ({ ...c, [g.store.uuid]: method }));
            }}
          />
        ))}

        {coupons.length > 0 || quote.coupon ? (
          <fieldset className="grid gap-1 rounded-lg bg-surface p-4 shadow-card" data-testid="checkout-coupons">
            <legend className="float-start mb-2 w-full text-md font-bold">{t('checkout.coupon')}</legend>
            {[null, ...coupons].map((c) => (
              <label key={c?.uuid ?? 'none'} className="flex min-h-11 cursor-pointer items-start gap-3 rounded-md p-2 hover:bg-primary-soft">
                <input
                  type="radio"
                  name="coupon"
                  className="mt-1 size-5 accent-primary-dark"
                  checked={couponId === (c?.uuid ?? null)}
                  onChange={() => {
                    setNotice(null);
                    setCouponId(c?.uuid ?? null);
                  }}
                />
                {c ? (
                  <span className="grid">
                    <span className="font-medium">{t('checkout.couponOption', { name: c.name ?? c.code, amount: c.value.formatted })}</span>
                    <bdi dir="ltr" className="justify-self-start text-sm text-text-muted-strong">
                      {c.code}
                    </bdi>
                  </span>
                ) : (
                  <span>{t('checkout.noCoupon')}</span>
                )}
              </label>
            ))}
            {quote.coupon?.issue ? (
              <p role="alert" className="text-sm text-danger">
                {t(`checkout.issue.${quote.coupon.issue}`, {
                  amount: coupons.find((c) => c.uuid === quote.coupon?.uuid)?.min_order.formatted ?? '',
                })}
              </p>
            ) : null}
          </fieldset>
        ) : null}

        <label className="grid gap-1 rounded-lg bg-surface p-4 shadow-card">
          <span className="font-medium">{t('checkout.note')}</span>
          <textarea value={note} onChange={(e) => setNote(e.target.value)} maxLength={500} rows={2} className="rounded-md border border-border p-2" />
        </label>
      </div>

      <aside
        className={`sticky top-4 grid gap-3 rounded-lg bg-surface p-4 shadow-card ${quoting ? 'opacity-60' : ''}`}
        aria-label={t('checkout.total')}
        aria-busy={quoting}
        data-testid="checkout-summary"
      >
        <Row label={t('checkout.subtotal')} value={quote.totals.subtotal.formatted} />
        <Row
          label={t('checkout.deliveryFee')}
          value={quote.totals.delivery_fee.amount === 0 ? t('checkout.free') : quote.totals.delivery_fee.formatted}
        />
        {quote.totals.stars_discount.amount > 0 ? (
          <div className="flex items-center justify-between" data-testid="checkout-stars-discount">
            <span>{t('checkout.starsDiscount')}</span>
            <span className="font-medium">
              <bdi dir="ltr">−</bdi>
              {quote.totals.stars_discount.formatted}
            </span>
          </div>
        ) : null}
        <div className="flex items-center justify-between border-t border-border pt-3 text-lg">
          <span className="font-bold">{t('checkout.total')}</span>
          <span data-testid="checkout-total" className="font-bold">
            {quote.totals.total.formatted}
          </span>
        </div>
        {quote.totals.vendor_savings.amount > 0 ? (
          <p className="text-sm text-success">{t('checkout.savings', { amount: quote.totals.vendor_savings.formatted })}</p>
        ) : null}
        <div className="grid gap-1 border-t border-border pt-3">
          <span className="font-medium">{t('checkout.payment')}</span>
          <span className="text-sm">{t('checkout.cod')}</span>
          <span className="text-sm text-text-muted-strong">{t('checkout.codHint')}</span>
        </div>
        {!quote.placeable && !quote.issues.includes('CART_EMPTY') && quote.issues.some((i) => !COUPON_ISSUES.has(i)) ? (
          <Link href={`/${locale}/cart`} className="text-sm text-primary-dark underline">
            {t('checkout.fixInCart')}
          </Link>
        ) : null}
        <button
          type="button"
          onClick={() => void place()}
          disabled={!quote.placeable || placing || quoting}
          aria-busy={placing}
          className={buttonClass('primary', 'md', 'w-full')}
        >
          {placing ? t('checkout.placing') : t('checkout.place')}
        </button>
      </aside>
    </div>
  );
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-center justify-between">
      <span>{label}</span>
      <span className="font-medium">{value}</span>
    </div>
  );
}

function StoreGroup({
  group: g,
  index,
  t,
  locale,
  selected,
  onChoose,
}: {
  group: QuoteGroup;
  index: number;
  t: T;
  locale: Locale;
  /** The customer's pick, shown at once while the re-quote is on its way. */
  selected: FulfillmentMethod | null;
  onChoose: (m: FulfillmentMethod) => void;
}) {
  const f = g.fulfillment;
  return (
    <section aria-labelledby={`co-store-${index}`} data-testid="checkout-store" className="grid gap-3 rounded-lg bg-surface p-4 shadow-card">
      <h2 id={`co-store-${index}`} className="text-md font-bold">
        {g.store.name}
      </h2>
      <ul className="grid gap-1 text-sm">
        {g.items.map((i) => (
          <li key={i.offer_uuid} className="flex justify-between gap-3">
            <span className="line-clamp-1">
              {i.name} × {formatNumber(i.qty, locale)}
            </span>
            <span className="shrink-0">{i.line_total.formatted}</span>
          </li>
        ))}
      </ul>
      <fieldset className="grid gap-1">
        <legend className="float-start mb-1 w-full text-sm font-medium">{t('checkout.howToReceive')}</legend>
        {f.options.map((o) => {
          const eta = etaText(t, locale, o.eta_minutes);
          return (
            <label
              key={o.method}
              className={`flex min-h-11 items-start gap-3 rounded-md p-2 ${o.available ? 'cursor-pointer hover:bg-primary-soft' : 'text-text-muted-strong'}`}
            >
              <input
                type="radio"
                name={`method-${g.store.uuid}`}
                className="mt-1 size-5 accent-primary-dark"
                disabled={!o.available}
                checked={selected === o.method}
                onChange={() => onChoose(o.method)}
              />
              <span className="grid flex-1">
                <span className="flex justify-between gap-2">
                  <span className="font-medium">{t(`checkout.method.${o.method}`)}</span>
                  {o.available && o.fee ? <span>{o.fee.amount === 0 ? t('checkout.free') : o.fee.formatted}</span> : null}
                </span>
                <span className="text-sm text-text-muted-strong">
                  {o.available ? [eta, o.distance_km != null ? t('checkout.distance', { km: formatNumber(o.distance_km, locale) }) : null].filter(Boolean).join(' · ') : o.reason ? t(`checkout.reason.${o.reason}`) : null}
                </span>
              </span>
            </label>
          );
        })}
      </fieldset>
      {f.pickup?.address ? <p className="text-sm">{t('checkout.pickupAt', { address: f.pickup.address })}</p> : null}
      {f.pickup?.instructions ? <p className="text-sm text-text-muted-strong">{f.pickup.instructions}</p> : null}
      {g.issues.map((issue) => (
        <StatusBadge key={issue} tone="danger">
          {issue === 'BELOW_MIN_ORDER' ? t('checkout.issue.BELOW_MIN_ORDER', { amount: g.min_order.formatted }) : t(`checkout.issue.${issue}`)}
        </StatusBadge>
      ))}
      <div className="flex items-center justify-between border-t border-border pt-3 text-sm">
        <span>{t('checkout.total')}</span>
        <span className="font-bold">{g.total.formatted}</span>
      </div>
    </section>
  );
}
