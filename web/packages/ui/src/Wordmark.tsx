import { cn } from './cn';

/**
 * The text wordmark "ټول بازار" in the brand font. No official logo file has been supplied,
 * so we do not draw a logo (DESIGN_SYSTEM.md §1). Replace once the owner provides one.
 */
export function Wordmark({ className, label = 'ټول بازار' }: { className?: string; label?: string }) {
  return (
    <span lang="ps" dir="rtl" className={cn('font-arabic text-xl font-bold leading-none', className)}>
      {label}
    </span>
  );
}
