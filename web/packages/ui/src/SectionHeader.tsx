import type { ReactNode } from 'react';
import type { LinkComponent } from './Link';

export function SectionHeader({
  title,
  action,
  id,
}: {
  title: ReactNode;
  action?: { href: string; label: string; Link?: LinkComponent };
  id?: string;
}) {
  const L = action?.Link ?? 'a';
  return (
    <div className="flex items-center justify-between gap-4">
      <h2 id={id} className="text-lg font-bold">
        {title}
      </h2>
      {action ? (
        <L href={action.href} className="inline-flex min-h-11 items-center text-sm font-medium text-primary-dark">
          {action.label}
        </L>
      ) : null}
    </div>
  );
}
