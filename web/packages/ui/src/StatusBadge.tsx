import type { ReactNode } from 'react';
import { cn } from './cn';

type Tone = 'success' | 'pending' | 'danger' | 'info' | 'neutral';
const dot: Record<Tone, string> = {
  success: 'bg-success',
  pending: 'bg-pending',
  danger: 'bg-danger',
  info: 'bg-info',
  neutral: 'bg-nav-inactive',
};

/** Coloured dot + `text` label: white on the status colours is below AA (contrast tests). */
export function StatusBadge({ tone, children, className }: { tone: Tone; children: ReactNode; className?: string }) {
  return (
    <span className={cn('inline-flex items-center gap-1 text-xs font-medium text-text', className)}>
      <span aria-hidden="true" className={cn('size-2 shrink-0 rounded-pill', dot[tone])} />
      {children}
    </span>
  );
}
