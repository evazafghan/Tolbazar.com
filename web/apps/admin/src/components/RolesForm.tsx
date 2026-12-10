'use client';

import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useActionState, useEffect } from 'react';
import type { ActionResult } from './ActionForm';

export function RolesForm({
  action,
  locale,
  id,
  roles,
  labels,
}: {
  action: (prev: ActionResult, form: FormData) => Promise<ActionResult>;
  locale: string;
  id: string;
  roles: { value: string; label: string; checked: boolean }[];
  labels: { save: string; reason: string; hint: string; done: string };
}) {
  const router = useRouter();
  const [state, run, pending] = useActionState(action, { ok: false });
  useEffect(() => {
    if (state.ok) router.refresh();
  }, [state, router]);
  return (
    <form action={run} className="grid gap-3" data-testid="roles-form">
      <input type="hidden" name="locale" value={locale} />
      <input type="hidden" name="id" value={id} />
      <fieldset className="grid gap-1">
        {roles.map((r) => (
          <label key={r.value} className="flex min-h-11 items-center gap-2 text-sm">
            <input type="checkbox" name="roles" value={r.value} defaultChecked={r.checked} className="size-5" />
            {r.label}
          </label>
        ))}
      </fieldset>
      <label className="grid gap-1 text-sm">
        {labels.reason}
        <textarea name="reason" required minLength={5} maxLength={500} className="min-h-11 rounded-md border border-border bg-surface px-2 py-1 text-sm" />
        <span className="text-xs text-text-muted-strong">{labels.hint}</span>
      </label>
      <button type="submit" disabled={pending} className={buttonClass('primary', 'sm', 'self-start')}>
        {labels.save}
      </button>
      {state.error ? (
        <p role="alert" className="text-sm text-danger">
          {state.error}
        </p>
      ) : null}
      {state.ok ? (
        <p role="status" className="text-sm font-medium">
          {state.message ?? labels.done}
        </p>
      ) : null}
    </form>
  );
}
