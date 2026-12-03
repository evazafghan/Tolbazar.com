import type { Money } from '@tolbazar/api-client';
import { cn } from './cn';

/** Whole-percent discount from integer minor units (no float money). */
export function discountPercent(current: Money, compareAt: Money | null): number | null {
  if (!compareAt || compareAt.amount <= current.amount || compareAt.amount <= 0) return null;
  return Math.floor(((compareAt.amount - current.amount) * 100) / compareAt.amount);
}

/**
 * A price as formatted by the API for the request locale. Strings come from the server,
 * so web and mobile show identical amounts.
 */
export function PriceText({
  current,
  compareAt = null,
  discountLabel,
  size = 'md',
  className,
}: {
  current: Money;
  compareAt?: Money | null;
  /** e.g. t('product.discount', { percent }) — omitted when there is no discount. */
  discountLabel?: (percent: number) => string;
  size?: 'md' | 'lg';
  className?: string;
}) {
  const pct = discountPercent(current, compareAt);
  return (
    <span className={cn('inline-flex flex-wrap items-baseline gap-x-2', className)}>
      <span className={cn('font-bold text-text', size === 'lg' ? 'text-xl' : 'text-md')}>{current.formatted}</span>
      {pct !== null && compareAt ? (
        <>
          <s className="text-sm text-text-muted-strong">{compareAt.formatted}</s>
          {discountLabel ? (
            <span className="rounded-sm bg-danger px-1 text-xs font-bold text-on-primary">{discountLabel(pct)}</span>
          ) : null}
        </>
      ) : null}
    </span>
  );
}
