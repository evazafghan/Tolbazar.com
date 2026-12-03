import type { Listing } from '@tolbazar/api-client';
import { cn } from './cn';
import type { LinkComponent } from './Link';
import { PriceText } from './PriceText';
import { ProductImage } from './ProductImage';
import { StatusBadge } from './StatusBadge';

export interface ProductCardLabels {
  outOfStock: string;
  lowStock: string;
  placeholderImage: string;
  discount: (percent: number) => string;
}

export function ProductCard({
  listing,
  href,
  labels,
  Link,
  priority,
  className,
}: {
  listing: Listing;
  href: string;
  labels: ProductCardLabels;
  Link?: LinkComponent;
  priority?: boolean;
  className?: string;
}) {
  const L = Link ?? 'a';
  const name = listing.product.name ?? '';
  return (
    <article className={cn('relative flex flex-col gap-2 rounded-lg bg-surface p-2 shadow-card', className)}>
      <ProductImage
        image={listing.product.image}
        alt={name}
        sizes="(min-width: 1024px) 220px, (min-width: 640px) 30vw, 45vw"
        priority={priority}
        placeholderLabel={labels.placeholderImage}
      />
      <h3 className="line-clamp-2 min-h-[2lh] text-sm font-medium">
        {/* The stretched link makes the whole card clickable with one tab stop. */}
        <L href={href} className="after:absolute after:inset-0 after:content-['']">
          {name}
        </L>
      </h3>
      <p className="truncate text-xs text-text-muted-strong">{listing.store.name}</p>
      <PriceText current={listing.price.current} compareAt={listing.price.compare_at} discountLabel={labels.discount} />
      {!listing.in_stock ? (
        <StatusBadge tone="danger">{labels.outOfStock}</StatusBadge>
      ) : listing.low_stock ? (
        <StatusBadge tone="pending">{labels.lowStock}</StatusBadge>
      ) : null}
    </article>
  );
}
