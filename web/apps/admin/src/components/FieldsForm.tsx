'use client';

import { buttonClass } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useActionState, useEffect, useId, useRef, useState, startTransition, type FormEvent } from 'react';
import type { FormLabels, UiField } from '@/lib/form-ui';
import type { ActionResult } from './ActionForm';

const input = 'min-h-11 w-full rounded-md border border-border bg-surface px-3 text-sm focus:outline-2 focus:outline-primary aria-invalid:border-danger';
const LANGS = ['ps', 'fa', 'en'] as const;

/**
 * A typed staff form (a create form, or a row action with several fields: `compact`, shown in a modal dialog so a
 * wide table never clips it). It opens from a button, keeps what was
 * typed when the server refuses it (the form is submitted by hand, so React does not reset it), marks the refused
 * field, and on success resets, closes and refreshes the page. The Idempotency-Key is made per attempt.
 */
export function FieldsForm({
  action,
  hidden,
  fields,
  openLabel,
  title,
  labels,
  testId,
  idempotent = false,
  compact = false,
}: {
  action: (prev: ActionResult, form: FormData) => Promise<ActionResult>;
  hidden: Record<string, string>;
  fields: UiField[];
  openLabel: string;
  title: string;
  labels: FormLabels;
  testId: string;
  idempotent?: boolean;
  compact?: boolean;
}) {
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [state, run, pending] = useActionState(action, { ok: false });
  const formRef = useRef<HTMLFormElement>(null);
  const dialogRef = useRef<HTMLDialogElement>(null);
  const base = useId();
  useEffect(() => {
    if (open && compact && !dialogRef.current?.open) dialogRef.current?.showModal();
  }, [open, compact]);
  useEffect(() => {
    if (state.ok) {
      formRef.current?.reset();
      setOpen(false);
      router.refresh();
    } else if (state.field) {
      formRef.current?.querySelector<HTMLElement>(`[data-field="${CSS.escape(state.field)}"]`)?.focus();
    }
  }, [state, router]);

  function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    if (idempotent) data.set('idempotency_key', crypto.randomUUID());
    startTransition(() => run(data));
  }

  const status = state.ok ? (
    <p role="status" className="text-sm font-medium text-text">
      {state.message ?? labels.done}
    </p>
  ) : null;

  if (!open) {
    return (
      <div className="grid gap-1 justify-items-start">
        <button type="button" onClick={() => setOpen(true)} className={buttonClass(compact ? 'secondary' : 'primary', 'sm')} data-testid={testId}>
          {openLabel}
        </button>
        {status}
      </div>
    );
  }

  const form = (
    <form
      ref={formRef}
      onSubmit={submit}
      noValidate
      className={`grid gap-3 rounded-md p-3 ${compact ? '' : 'border border-border'}`}
      data-testid={`${testId}-form`}
      aria-labelledby={`${base}-title`}
    >
      <h2 id={`${base}-title`} className="text-base font-bold">
        {title}
      </h2>
      {Object.entries(hidden).map(([k, v]) => (
        <input key={k} type="hidden" name={k} value={v} />
      ))}
      <div className="grid gap-3 sm:grid-cols-2">
        {fields.map((f) => (
          <Field key={f.name} f={f} id={`${base}-${f.name}`} invalid={state.field === f.name} labels={labels} />
        ))}
      </div>
      {state.error ? (
        <p role="alert" className="text-sm text-danger">
          {state.error}
        </p>
      ) : null}
      <div className="flex flex-wrap gap-2">
        <button type="submit" disabled={pending} className={buttonClass('primary', 'sm')}>
          {labels.submit}
        </button>
        <button type="button" onClick={() => setOpen(false)} className={buttonClass('ghost', 'sm')}>
          {labels.cancel}
        </button>
      </div>
    </form>
  );
  if (!compact) return form;
  // Escape closes the dialog (its `close` event); the page behind stays inert while it is open.
  return (
    <dialog
      ref={dialogRef}
      onClose={() => setOpen(false)}
      aria-labelledby={`${base}-title`}
      className="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-lg bg-surface p-2 text-start text-text shadow-card backdrop:bg-text/40"
    >
      {form}
    </dialog>
  );
}

function Field({ f, id, invalid, labels }: { f: UiField; id: string; invalid: boolean; labels: FormLabels }) {
  const hintId = f.hint ? `${id}-hint` : undefined;
  const caption = (
    <>
      {f.label} {f.required ? null : <span className="font-normal text-text-muted-strong">{labels.optional}</span>}
    </>
  );
  const hint = f.hint ? (
    <p id={hintId} className="text-xs text-text-muted-strong">
      {f.hint}
    </p>
  ) : null;
  const common = { 'aria-invalid': invalid || undefined, 'aria-describedby': hintId, 'data-field': f.name };
  const wide = f.kind === 'textarea' || f.kind === 'json' || f.kind === 'options' || f.kind === 'uuids' || f.kind === 'translatable';

  if (f.kind === 'boolean') {
    return (
      <div className="flex items-center gap-2 self-end">
        <input id={id} name={f.name} type="checkbox" defaultChecked={f.checked} className="size-5" {...common} />
        <label htmlFor={id} className="text-sm font-medium">
          {f.label}
        </label>
        {hint}
      </div>
    );
  }
  if (f.kind === 'translatable') {
    return (
      <fieldset className="grid gap-2 sm:col-span-2" aria-describedby={hintId}>
        <legend className="mb-1 text-sm font-medium">{caption}</legend>
        <div className="grid gap-2 sm:grid-cols-3">
          {LANGS.map((l, i) => (
            <label key={l} className="grid gap-1 text-xs">
              {labels.languages[l]}
              <input
                name={`${f.name}.${l}`}
                lang={l}
                dir={l === 'en' ? 'ltr' : 'rtl'}
                maxLength={f.max}
                className={input}
                aria-invalid={invalid || undefined}
                data-field={i === 0 ? f.name : undefined}
              />
            </label>
          ))}
        </div>
        {hint}
      </fieldset>
    );
  }

  let control;
  switch (f.kind) {
    case 'select':
      control = (
        <select id={id} name={f.name} required={f.required} defaultValue={f.required ? f.options?.[0]?.value : ''} className={input} {...common}>
          {f.required ? null : <option value="">—</option>}
          {f.options?.map((o) => (
            <option key={o.value} value={o.value}>
              {o.label}
            </option>
          ))}
        </select>
      );
      break;
    case 'textarea':
    case 'json':
    case 'options':
    case 'uuids':
      control = (
        <textarea
          id={id}
          name={f.name}
          required={f.required}
          maxLength={f.kind === 'textarea' ? f.max : undefined}
          rows={f.kind === 'json' ? 6 : 3}
          dir={f.kind === 'textarea' || f.kind === 'options' ? 'auto' : 'ltr'}
          className={`${input} py-2 ${f.kind === 'json' ? 'font-mono text-xs' : ''}`}
          {...common}
        />
      );
      break;
    case 'datetime':
      control = <input id={id} name={f.name} type="datetime-local" required={f.required} dir="ltr" className={input} {...common} />;
      break;
    case 'money':
    case 'percent':
      control = (
        <div className="flex items-center gap-2">
          <input id={id} name={f.name} inputMode="decimal" required={f.required} dir="ltr" className={input} autoComplete="off" {...common} />
          <span className="text-sm text-text-muted-strong">{f.kind === 'money' ? labels.afn : labels.percent}</span>
        </div>
      );
      break;
    case 'int':
      control = <input id={id} name={f.name} inputMode="numeric" required={f.required} dir="ltr" className={input} autoComplete="off" {...common} />;
      break;
    default:
      control = (
        <input
          id={id}
          name={f.name}
          required={f.required}
          maxLength={f.max}
          dir={f.kind === 'uuid' || f.kind === 'text' ? 'ltr' : 'auto'}
          className={`${input} ${f.kind === 'uuid' ? 'font-mono text-xs' : ''}`}
          autoComplete="off"
          spellCheck={false}
          {...common}
        />
      );
  }
  return (
    <div className={`grid content-start gap-1 ${wide ? 'sm:col-span-2' : ''}`}>
      <label htmlFor={id} className="text-sm font-medium">
        {caption}
      </label>
      {control}
      {hint}
    </div>
  );
}
