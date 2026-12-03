import type { ImageSet } from '@tolbazar/api-client';
import { preload } from 'react-dom';
import { cn } from './cn';

const WIDTHS = { sm: 320, md: 800, lg: 1600 } as const;

/**
 * Responsive product image: AVIF (when the server produced it) then WebP, with explicit
 * dimensions to avoid layout shift and lazy loading by default (DESIGN_SYSTEM.md §7).
 */
export function ProductImage({
  image,
  alt,
  sizes,
  className,
  priority = false,
  placeholderLabel,
}: {
  image: ImageSet | null;
  alt: string;
  sizes: string;
  className?: string;
  priority?: boolean;
  placeholderLabel: string;
}) {
  const box = cn('aspect-square w-full overflow-hidden rounded-md bg-primary-soft', className);
  if (!image) {
    return <div role="img" aria-label={placeholderLabel} className={box} />;
  }
  const set = (fmt: 'webp' | 'avif') =>
    (Object.keys(WIDTHS) as Array<keyof typeof WIDTHS>)
      .map((k) => (image[k][fmt] ? `${image[k][fmt]} ${WIDTHS[k]}w` : null))
      .filter(Boolean)
      .join(', ');
  const avif = set('avif');
  const webp = set('webp');
  if (priority) {
    // Hoisted into <head> so the LCP image starts before the scripts and competes with
    // less on slow links. `type` makes browsers skip a format they can't use; one that
    // supports AVIF picks the AVIF <source>, so it is the one preloaded.
    preload(image.md.webp, {
      as: 'image',
      fetchPriority: 'high',
      imageSizes: sizes,
      ...(avif ? { imageSrcSet: avif, type: 'image/avif' } : { imageSrcSet: webp, type: 'image/webp' }),
    });
  }
  return (
    <picture className={box}>
      {avif ? <source type="image/avif" srcSet={avif} sizes={sizes} /> : null}
      <source type="image/webp" srcSet={webp} sizes={sizes} />
      <img
        src={image.md.webp}
        alt={alt}
        width={800}
        height={800}
        loading={priority ? 'eager' : 'lazy'}
        fetchPriority={priority ? 'high' : 'auto'}
        decoding="async"
        className="h-full w-full object-cover"
      />
    </picture>
  );
}
