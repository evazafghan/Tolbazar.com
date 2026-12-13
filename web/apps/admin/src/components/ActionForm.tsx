'use client';

import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useActionState, useEffect, useId, useState, type ReactNode } from 'react';

export interface ActionResult {
  ok: boolean;
  error?: string;
  message?: string;
  /** The first field the server or the API refused. */
  field?: string;
}

/**
 * One staff action. Without a field it submits straight away; with a field (a reason, a note…) it first opens an
 * inline form. Hidden inputs carry what the server action needs; the server re-checks everything.
 */
export function ActionForm({
  action,
  hidden,
  label,
  tone = 'secondary',
  field,
  labels,
  testId,
}: {
  action: (prev: ActionResult, form: FormData) => Promise<ActionResult>;
  hidden: Record<string, string>;
  label: string;
  tone?: 'primary' | 'secondary' | 'danger';
  field?: { name: string; label: string; required: boolean; hint?: string; multiline?: boolean; ltr?: boolean };
  labels: { confirm: string; cancel: string; optional: string; done: string };
  testId?: string;
}) {
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [state, run, pending] = useActionState(action, { ok: false });
  const id = useId();
  useEffect(() => {
    if (state.ok) {
      setOpen(false);
      router.refresh();
    }
  }, [state, router]);

  const inputs: ReactNode = Object.entries(hidden).map(([k, v]) => <input key={k} type="hidden" name={k} value={v} />);
  const feedback = (
    <>
      {state.error ? (
        <p role="alert" className="text-xs text-danger">
          {state.error}
        </p>
      ) : null}
      {state.ok ? (
        <p role="status" className="text-xs font-medium text-text">
          {state.message ?? labels.done}
        </p>
      ) : null}
    </>
  );

  if (!field) {
    return (
      <form action={run} className="grid gap-1" data-testid={testId}>
        {inputs}
        <button type="submit" disabled={pending} className={buttonClass(tone, 'sm')}>
          {label}
        </button>
        {feedback}
      </form>
    );
  }
  if (!open) {
    return (
      <div className="grid gap-1">
        <button
          type="button"
          onClick={() => setOpen(true)}
          className={buttonClass(tone === 'danger' ? 'secondary' : tone, 'sm', tone === 'danger' ? 'border-danger text-danger' : undefined)}
          data-testid={testId}
        >
          {label}
        </button>
        {feedback}
      </div>
    );
  }
  const Input = field.multiline ? 'textarea' : 'input';
  return (
    <form action={run} className="grid min-w-56 gap-2 rounded-md border border-border p-2" data-testid={testId ? `${testId}-form` : undefined}>
      {inputs}
      <label htmlFor={id} className="text-xs font-medium">
        {field.label} {field.required ? null : <span className="text-text-muted-strong">{labels.optional}</span>}
      </label>
      <Input
        id={id}
        name={field.name}
        required={field.required}
        minLength={field.required ? 5 : undefined}
        maxLength={field.name === 'resolution' ? 2000 : 500}
        dir={field.ltr ? 'ltr' : 'auto'}
        className="min-h-11 rounded-md border border-border bg-surface px-2 py-1 text-sm"
      />
      {field.hint ? <p className="text-xs text-text-muted-strong">{field.hint}</p> : null}
      <div className="flex flex-wrap gap-2">
        <button type="submit" disabled={pending} className={buttonClass(tone === 'secondary' ? 'primary' : tone, 'sm')}>
          {labels.confirm}
        </button>
        <button type="button" onClick={() => setOpen(false)} className={buttonClass('ghost', 'sm')}>
          {labels.cancel}
        </button>
      </div>
      {feedback}
    </form>
  );
}
