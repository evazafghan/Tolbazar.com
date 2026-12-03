import type { ReactNode } from 'react';
import { cn } from './cn';

export function EmptyState({ title, hint, action, icon }: { title: string; hint?: string; action?: ReactNode; icon?: ReactNode }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-lg bg-surface px-6 py-10 text-center shadow-card">
      {icon ? <div className="grid size-16 place-items-center rounded-pill bg-primary-soft text-primary-dark">{icon}</div> : null}
      <p className="text-lg font-bold">{title}</p>
      {hint ? <p className="text-sm text-text-muted-strong">{hint}</p> : null}
      {action}
    </div>
  );
}

export function ErrorState({ title, hint, action }: { title: string; hint?: string; action?: ReactNode }) {
  return (
    <div role="alert" className="flex flex-col items-center gap-3 rounded-lg border border-danger bg-surface px-6 py-8 text-center">
      <p className="text-lg font-bold">{title}</p>
      {hint ? <p className="text-sm text-text-muted-strong">{hint}</p> : null}
      {action}
    </div>
  );
}

/** Skeletons instead of spinners (DESIGN_SYSTEM.md §7). */
export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden="true" className={cn('animate-pulse rounded-md bg-border', className)} />;
}

export function ProductCardSkeleton() {
  return (
    <div aria-hidden="true" className="flex flex-col gap-2 rounded-lg bg-surface p-2 shadow-card">
      <Skeleton className="aspect-square w-full" />
      <Skeleton className="h-4 w-3/4" />
      <Skeleton className="h-3 w-1/2" />
      <Skeleton className="h-5 w-1/3" />
    </div>
  );
}
