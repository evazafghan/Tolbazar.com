import type { ReactNode } from 'react';
import { inputClass } from './ui';

/** A labelled input (server component). `ltr` for phones, e-mail, numbers and codes. */
export function Field({
  label,
  name,
  hint,
  optional,
  type = 'text',
  defaultValue,
  required,
  ltr,
  max,
  autoComplete,
  inputMode,
  disabled,
  pattern,
}: {
  label: string;
  name: string;
  hint?: string;
  optional?: string;
  type?: 'text' | 'email' | 'tel' | 'password' | 'number' | 'time' | 'datetime-local';
  defaultValue?: string | number | null;
  required?: boolean;
  ltr?: boolean;
  max?: number;
  autoComplete?: string;
  inputMode?: 'numeric' | 'decimal' | 'tel' | 'email' | 'text';
  disabled?: boolean;
  pattern?: string;
}) {
  return (
    <label className="grid gap-1 text-sm font-medium">
      <span>
        {label} {optional ? <span className="font-normal text-text-muted-strong">({optional})</span> : null}
      </span>
      <input
        name={name}
        type={type}
        defaultValue={defaultValue ?? undefined}
        required={required}
        maxLength={max}
        dir={ltr ? 'ltr' : 'auto'}
        autoComplete={autoComplete}
        inputMode={inputMode}
        disabled={disabled}
        pattern={pattern}
        className={`${inputClass} w-full aria-[invalid=true]:border-danger disabled:bg-background disabled:text-text-muted-strong`}
      />
      {hint ? <span className="text-xs font-normal text-text-muted-strong">{hint}</span> : null}
    </label>
  );
}

export function Select({
  label,
  name,
  options,
  defaultValue,
  required,
  disabled,
  hint,
}: {
  label: string;
  name: string;
  options: { value: string; label: string }[];
  defaultValue?: string | null;
  required?: boolean;
  disabled?: boolean;
  hint?: string;
}) {
  return (
    <label className="grid gap-1 text-sm font-medium">
      {label}
      <select
        name={name}
        defaultValue={defaultValue ?? ''}
        required={required}
        disabled={disabled}
        className={`${inputClass} w-full aria-[invalid=true]:border-danger disabled:bg-background`}
      >
        {required ? null : <option value="">—</option>}
        {options.map((o) => (
          <option key={o.value} value={o.value}>
            {o.label}
          </option>
        ))}
      </select>
      {hint ? <span className="text-xs font-normal text-text-muted-strong">{hint}</span> : null}
    </label>
  );
}

/** One text per language (ps, fa, en), as the API's translatable fields take them. */
export function Translatable({
  label,
  name,
  languages,
  hint,
  max,
  required,
  values,
  multiline,
}: {
  label: string;
  name: string;
  languages: Record<'ps' | 'fa' | 'en', string>;
  hint?: string;
  max?: number;
  required?: boolean;
  /** Current texts (an edit form reads them with ?include_translations=1). */
  values?: string | Partial<Record<'ps' | 'fa' | 'en', string>> | null;
  multiline?: boolean;
}) {
  const current = (l: 'ps' | 'fa' | 'en') => (typeof values === 'string' ? (l === 'ps' ? values : '') : (values?.[l] ?? ''));
  return (
    <fieldset className="grid gap-2">
      <legend className="mb-1 text-sm font-medium">{label}</legend>
      {(['ps', 'fa', 'en'] as const).map((l) => (
        <label key={l} className="grid gap-1 text-xs text-text-muted-strong">
          {languages[l]}
          {multiline ? (
            <textarea
              name={`${name}.${l}`}
              lang={l}
              dir={l === 'en' ? 'ltr' : 'rtl'}
              maxLength={max}
              rows={3}
              defaultValue={current(l)}
              className={`${inputClass} w-full py-2 text-text aria-[invalid=true]:border-danger`}
            />
          ) : (
            <input
              name={`${name}.${l}`}
              lang={l}
              dir={l === 'en' ? 'ltr' : 'rtl'}
              maxLength={max}
              required={required && l === 'ps'}
              defaultValue={current(l)}
              className={`${inputClass} w-full text-text aria-[invalid=true]:border-danger`}
            />
          )}
        </label>
      ))}
      {hint ? <p className="text-xs text-text-muted-strong">{hint}</p> : null}
    </fieldset>
  );
}

export function Note({ children, tone = 'info' }: { children: ReactNode; tone?: 'info' | 'danger' }) {
  return (
    <p role={tone === 'danger' ? 'alert' : undefined} className={`rounded-md p-3 text-sm ${tone === 'danger' ? 'border border-danger text-danger' : 'bg-primary-soft'}`}>
      {children}
    </p>
  );
}

/** A tick box. A hidden "0" goes first, so an unticked box still says "no" (the action reads the last value). */
export function Checkbox({ label, name, defaultChecked, hint }: { label: string; name: string; defaultChecked?: boolean; hint?: string }) {
  return (
    <label className="flex min-h-11 items-start gap-3 text-sm">
      <input type="hidden" name={name} value="0" />
      <input type="checkbox" name={name} value="1" defaultChecked={defaultChecked} className="mt-1 size-5 shrink-0 accent-primary" />
      <span className="grid gap-1">
        <span className="font-medium">{label}</span>
        {hint ? <span className="text-xs text-text-muted-strong">{hint}</span> : null}
      </span>
    </label>
  );
}
