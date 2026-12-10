import type { MessageKey, Translator } from '@tolbazar/i18n';
import type { FormField } from './forms';
import { label } from './locale';

/** What the client form needs to draw a field: plain, translated, serialisable (no RegExp). */
export interface UiField {
  name: string;
  kind: FormField['kind'];
  label: string;
  required: boolean;
  hint?: string;
  options?: { value: string; label: string }[];
  max?: number;
  checked?: boolean;
}

export interface FormLabels {
  cancel: string;
  optional: string;
  done: string;
  submit: string;
  afn: string;
  percent: string;
  languages: Record<'ps' | 'fa' | 'en', string>;
}

export function uiFields(fields: readonly FormField[], t: Translator): UiField[] {
  return fields.map((f) => ({
    name: f.name,
    kind: f.kind,
    label: t(`admin.field.${f.label}` as MessageKey),
    required: !!f.required,
    hint: f.hint ? t(`admin.hint.${f.hint}` as MessageKey) : undefined,
    options: f.options?.map((o) => ({ value: o, label: label(t, f.optionLabels ?? 'admin.opt', o) })),
    max: f.max,
    checked: f.checked,
  }));
}

export function formLabels(t: Translator): FormLabels {
  return {
    cancel: t('admin.action.cancelDialog'),
    optional: t('admin.field.optional'),
    done: t('admin.area.done'),
    submit: t('admin.form.submit'),
    afn: t('admin.form.afn'),
    percent: t('admin.form.percent'),
    languages: { ps: t('admin.form.lang_ps'), fa: t('admin.form.lang_fa'), en: t('admin.form.lang_en') },
  };
}
