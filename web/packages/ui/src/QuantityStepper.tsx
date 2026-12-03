'use client';

import { Minus, Plus, Trash2 } from 'lucide-react';
import { cn } from './cn';

export interface QuantityStepperLabels {
  increase: string;
  decrease: string;
  remove: string;
  quantity: string;
}

/** − qty + with a trash icon at 1. Formatting of the number is done by the caller. */
export function QuantityStepper({
  value,
  display,
  max,
  disabled,
  onChange,
  labels,
  className,
}: {
  value: number;
  display: string;
  max?: number | null;
  disabled?: boolean;
  onChange: (qty: number) => void;
  labels: QuantityStepperLabels;
  className?: string;
}) {
  const btn =
    'grid size-11 place-items-center rounded-md text-primary-dark hover:bg-primary-soft disabled:text-nav-inactive disabled:hover:bg-transparent';
  return (
    <div role="group" aria-label={labels.quantity} className={cn('inline-flex items-center rounded-md border border-border bg-surface', className)}>
      <button
        type="button"
        className={btn}
        disabled={disabled}
        onClick={() => onChange(value - 1)}
        aria-label={value <= 1 ? labels.remove : labels.decrease}
      >
        {value <= 1 ? <Trash2 aria-hidden="true" className="size-4" /> : <Minus aria-hidden="true" className="size-4" />}
      </button>
      <output aria-live="polite" className="min-w-8 text-center font-bold">
        {display}
      </output>
      <button
        type="button"
        className={btn}
        disabled={disabled || (max != null && value >= max)}
        onClick={() => onChange(value + 1)}
        aria-label={labels.increase}
      >
        <Plus aria-hidden="true" className="size-4" />
      </button>
    </div>
  );
}
