import type { Listing } from '@tolbazar/api-client';
import type { Locale, Translator } from '@tolbazar/i18n';
import { ProductCard } from '@tolbazar/ui';
import Link from 'next/link';
import { href } from '@/lib/locale';

export function cardLabels(t: Translator) {
  return {
    outOfStock: t('product.outOfStock'),
    lowStock: t('product.lowStock'),
    placeholderImage: t('common.demoImage'),
    discount: (percent: number) => t('product.discount', { percent }),
  };
}

/** Responsive product grid. The first `eager` cards load eagerly (above the fold). */
export function ProductGrid({ listings, locale, t, eager = 0 }: { listings: Listing[]; locale: Locale; t: Translator; eager?: number }) {
  const labels = cardLabels(t);
  return (
    <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
      {listings.map((l, i) => (
        <li key={l.offer_uuid}>
          <ProductCard listing={l} href={href.product(locale, l.product.uuid)} labels={labels} Link={Link} priority={i < eager} className="h-full" />
        </li>
      ))}
    </ul>
  );
}
