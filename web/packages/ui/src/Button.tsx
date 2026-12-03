import type { AnchorHTMLAttributes, ButtonHTMLAttributes, ReactNode } from 'react';
import { cn } from './cn';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger';
type Size = 'md' | 'sm';

const variants: Record<Variant, string> = {
  // White on primary-dark is ~5:1, so body-size labels are AA (DESIGN_SYSTEM.md §3).
  primary: 'bg-primary-dark text-on-primary hover:bg-primary disabled:bg-nav-inactive',
  secondary: 'bg-surface text-primary-dark border border-primary-dark hover:bg-primary-soft disabled:text-text-muted-strong',
  ghost: 'bg-transparent text-text hover:bg-primary-soft',
  danger: 'bg-danger text-on-primary hover:opacity-90',
};
const sizes: Record<Size, string> = {
  md: 'min-h-11 px-4 text-md',
  sm: 'min-h-11 px-3 text-sm',
};

export function buttonClass(variant: Variant = 'primary', size: Size = 'md', extra?: string): string {
  return cn(
    'inline-flex items-center justify-center gap-2 rounded-md font-medium transition-colors duration-fast disabled:cursor-not-allowed',
    variants[variant],
    sizes[size],
    extra,
  );
}

export function Button({
  variant,
  size,
  className,
  ...rest
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: Variant; size?: Size }) {
  return <button type="button" className={buttonClass(variant, size, className)} {...rest} />;
}

/** A link styled as a button (pass a framework Link via `as` if needed). */
export function ButtonLink({
  variant,
  size,
  className,
  children,
  ...rest
}: AnchorHTMLAttributes<HTMLAnchorElement> & { variant?: Variant; size?: Size; children: ReactNode }) {
  return (
    <a className={buttonClass(variant, size, className)} {...rest}>
      {children}
    </a>
  );
}
