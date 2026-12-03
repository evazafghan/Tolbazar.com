import type { ComponentType, ReactNode } from 'react';

/** Apps pass their router link (e.g. next/link) so shared components stay framework-free. */
export type LinkComponent = ComponentType<{ href: string; className?: string; children?: ReactNode; prefetch?: boolean }>;
