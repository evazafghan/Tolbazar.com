import 'server-only';
import { ApiError } from '@tolbazar/api-client';
import { createTranslator, isLocale, type Locale, type MessageKey, type Translator } from '@tolbazar/i18n';
import { redirect } from 'next/navigation';
import type { ActionResult } from '@/components/Form';
import { href, joinList, problemMessage } from './locale';
import { normalizeDigits } from './text';

/** Shared by the server-action files (a 'use server' file may export only actions). */
export function localeOf(form: FormData): Locale {
  const l = form.get('locale');
  return isLocale(l) ? l : 'ps';
}
export const text = (form: FormData, name: string, max: number) => {
  const v = form.get(name);
  return typeof v === 'string' ? v.trim().slice(0, max) : '';
};
export const fail = (locale: Locale, code: string, field?: string): ActionResult => ({
  ok: false,
  error: problemMessage(createTranslator(locale), code),
  field,
});

/**
 * Runs one API call and turns the outcome into a form result. A validation problem names its fields: the form marks
 * the first one, and the message is the field's own code when the site knows it (e.g. PASSWORD_INCORRECT).
 */
export async function attempt(
  locale: Locale,
  fn: () => Promise<unknown>,
  done: MessageKey = 'vendor.form.saved',
  /** Turns a problem's extra fields (e.g. what a store still needs) into a fuller message. */
  explain?: (e: ApiError, t: Translator) => string | undefined,
): Promise<ActionResult> {
  const t = createTranslator(locale);
  try {
    await fn();
    return { ok: true, message: t(done) };
  } catch (e) {
    if (e instanceof ApiError) {
      if (e.status === 401) redirect(href.signIn(locale, true));
      const explained = explain?.(e, t);
      if (explained) return { ok: false, error: explained };
      const errors = (e.problem as { errors?: Record<string, unknown> }).errors;
      const [key, codes] = errors && typeof errors === 'object' ? (Object.entries(errors)[0] ?? []) : [];
      const fieldCode = Array.isArray(codes) && typeof codes[0] === 'string' ? codes[0] : undefined;
      const specific = fieldCode ? t(`vendor.error.${fieldCode}` as MessageKey) : undefined;
      return {
        ok: false,
        error: specific && specific !== `vendor.error.${fieldCode}` ? specific : problemMessage(t, e.code, e.problem),
        field: typeof key === 'string' ? key : undefined,
      };
    }
    console.error('vendor action failed', e);
    return { ok: false, error: t('error.generic') };
  }
}


/** A checkbox: forms send a hidden "0" before it, so an unticked box is an explicit false. */
export const bool = (form: FormData, name: string) => form.getAll(name).includes('1');
/** Whole number from a field (Pashto/Dari digits allowed); '' → undefined, invalid → NaN. */
export function int(form: FormData, name: string): number | undefined {
  const v = normalizeDigits(text(form, name, 20)).replace(/[,\s٬،]/g, '');
  if (v === '') return undefined;
  return /^-?\d{1,12}$/.test(v) ? Number(v) : Number.NaN;
}
/** One text per language (`name.ps`, `name.fa`, `name.en`); empty languages are left out. */
export function translations(form: FormData, name: string, max: number): Partial<Record<'ps' | 'fa' | 'en', string>> {
  const out: Partial<Record<'ps' | 'fa' | 'en', string>> = {};
  for (const l of ['ps', 'fa', 'en'] as const) {
    const v = text(form, `${name}.${l}`, max);
    if (v) out[l] = v;
  }
  return out;
}

/** "Still needed: a, b" for a problem that lists what is `missing` (STORE_NOT_READY, PRODUCT_NOT_READY). */
export function missingExplainer(code: string, prefix: string) {
  return (e: ApiError, t: Translator): string | undefined => {
    if (e.code !== code) return undefined;
    const missing = (e.problem as { missing?: unknown }).missing;
    if (!Array.isArray(missing) || missing.length === 0) return undefined;
    const items = missing.map((m) => {
      const key = `${prefix}.${String(m)}`;
      const text = t(key as MessageKey);
      return text === key ? String(m) : text;
    });
    return `${problemMessage(t, code)} ${t('vendor.form.stillNeeded', { items: joinList(t, items) })}`;
  };
}
