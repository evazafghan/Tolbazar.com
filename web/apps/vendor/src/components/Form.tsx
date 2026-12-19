'use client';

import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useActionState, useEffect, useRef, useTransition, type FormEvent, type ReactNode } from 'react';

export interface ActionResult {
  ok: boolean;
  error?: string;
  message?: string;
  /** The first field the server or the API refused; the form marks and focuses it. */
  field?: string;
}

/**
 * A vendor form: the fields are rendered by the page (server), this wrapper runs the server action, shows the result
 * and refreshes the page's data on success. Typed values are kept after an error (no automatic form reset).
 */
export function Form({
  action,
  children,
  submit,
  tone = 'primary',
  testId,
  className = 'grid gap-4',
  resetOnSuccess = false,
}: {
  action: (prev: ActionResult, form: FormData) => Promise<ActionResult>;
  children?: ReactNode;
  submit: string;
  tone?: 'primary' | 'secondary' | 'danger' | 'ghost';
  testId?: string;
  className?: string;
  resetOnSuccess?: boolean;
}) {
  const router = useRouter();
  const ref = useRef<HTMLFormElement>(null);
  const [state, run, running] = useActionState(action, { ok: false });
  const [transitioning, startTransition] = useTransition();
  const pending = running || transitioning;

  useEffect(() => {
    const form = ref.current;
    if (!form) return;
    form.querySelectorAll('[aria-invalid=true]').forEach((el) => el.removeAttribute('aria-invalid'));
    if (state.field) {
      const el = form.querySelector<HTMLElement>(`[name="${CSS.escape(state.field)}"], [name^="${CSS.escape(state.field)}."]`);
      el?.setAttribute('aria-invalid', 'true');
      el?.focus();
    }
    if (state.ok) {
      if (resetOnSuccess) form.reset();
      router.refresh();
    }
  }, [state, router, resetOnSuccess]);

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    startTransition(() => run(data));
  };

  return (
    <form ref={ref} onSubmit={onSubmit} className={className} data-testid={testId} noValidate={false}>
      {children}
      {state.error ? (
        <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
          {state.error}
        </p>
      ) : null}
      {state.ok && state.message ? (
        <p role="status" className="text-sm font-medium text-text">
          {state.message}
        </p>
      ) : null}
      <div>
        <button
          type="submit"
          disabled={pending}
          aria-busy={pending || undefined}
          className={buttonClass(tone === 'danger' ? 'secondary' : tone, 'md', tone === 'danger' ? 'border-danger text-danger' : undefined)}
        >
          {submit}
        </button>
      </div>
    </form>
  );
}
