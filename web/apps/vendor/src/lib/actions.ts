'use server';

import { ApiError, type BusinessInput } from '@tolbazar/api-client';
import { createTranslator, isLocale, type Locale, type MessageKey } from '@tolbazar/i18n';
import { redirect } from 'next/navigation';
import type { ActionResult } from '@/components/Form';
import { UUID, vendorApi } from './api';
import { href, problemMessage } from './locale';
import { clearSession } from './session';
import { normalizeDigits } from './text';

const BUSINESS_TYPES = ['sole_trader', 'company', 'cooperative', 'ngo'] as const;
const DOCUMENT_TYPES = ['business_licence', 'tax_certificate', 'national_id', 'other'] as const;
const MAX_DOCUMENT_BYTES = 10 * 1024 * 1024;

function localeOf(form: FormData): Locale {
  const l = form.get('locale');
  return isLocale(l) ? l : 'ps';
}
const text = (form: FormData, name: string, max: number) => {
  const v = form.get(name);
  return typeof v === 'string' ? v.trim().slice(0, max) : '';
};
const fail = (locale: Locale, code: string, field?: string): ActionResult => ({
  ok: false,
  error: problemMessage(createTranslator(locale), code),
  field,
});

/**
 * Runs one API call and turns the outcome into a form result. A validation problem names its fields: the form marks
 * the first one, and the message is the field's own code when the site knows it (e.g. PASSWORD_INCORRECT).
 */
async function attempt(locale: Locale, fn: () => Promise<unknown>, done: MessageKey = 'vendor.form.saved'): Promise<ActionResult> {
  const t = createTranslator(locale);
  try {
    await fn();
    return { ok: true, message: t(done) };
  } catch (e) {
    if (e instanceof ApiError) {
      if (e.status === 401) redirect(href.signIn(locale, true));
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

/** Business details from the apply / details form. Empty optional fields are left out (kept as they are). */
function businessBody(form: FormData, creating: boolean): { body: BusinessInput } | { field: string } {
  const body: BusinessInput = {};
  const legal = text(form, 'legal_name', 200);
  if (legal) body.legal_name = legal;
  else if (creating) return { field: 'legal_name' };

  const display: Record<string, string> = {};
  for (const l of ['ps', 'fa', 'en'] as const) {
    const v = text(form, `display_name.${l}`, 120);
    if (v) display[l] = v;
  }
  if (Object.keys(display).length) body.display_name = display;
  else if (creating) return { field: 'display_name' };

  const type = text(form, 'type', 20);
  if (type) {
    if (!(BUSINESS_TYPES as readonly string[]).includes(type)) return { field: 'type' };
    body.type = type as BusinessInput['type'];
  } else if (creating) return { field: 'type' };

  const phone = normalizeDigits(text(form, 'phone', 32));
  if (phone) body.phone = phone;
  else if (creating) return { field: 'phone' };

  const province = text(form, 'province_code', 8);
  if (province) body.province_code = province;
  else if (creating) return { field: 'province_code' };

  for (const [name, max] of [['licence_number', 64], ['tax_number', 64], ['email', 254], ['address_text', 500]] as const) {
    const v = name === 'email' ? text(form, name, max) : normalizeDigits(text(form, name, max));
    if (v) body[name] = v;
  }
  return { body };
}

/** Apply: creates the business as a draft with me as owner, then opens its details page for documents. */
export async function applyForBusiness(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const built = businessBody(form, true);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  let created: string | undefined;
  const result = await attempt(locale, async () => {
    created = (await (await vendorApi(locale)).createBusiness(built.body)).uuid;
  });
  if (created) redirect(href.details(locale, created));
  return result;
}

export async function updateBusiness(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const b = text(form, 'business', 36);
  if (!UUID.test(b)) return fail(locale, 'NOT_FOUND');
  const built = businessBody(form, false);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  if (Object.keys(built.body).length === 0) return { ok: true, message: createTranslator(locale)('vendor.form.saved') };
  return attempt(locale, async () => (await vendorApi(locale)).updateBusiness(b, built.body));
}

/** A verification document (PDF or image, max 10 MB: the API checks the content, not the name). */
export async function uploadDocument(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const b = text(form, 'business', 36);
  const type = text(form, 'type', 30);
  const file = form.get('file');
  if (!UUID.test(b)) return fail(locale, 'NOT_FOUND');
  if (!(DOCUMENT_TYPES as readonly string[]).includes(type)) return fail(locale, 'VALIDATION_FAILED', 'type');
  if (!(file instanceof File) || file.size === 0) return fail(locale, 'VALIDATION_FAILED', 'file');
  if (file.size > MAX_DOCUMENT_BYTES) return fail(locale, 'FILE_TOO_LARGE', 'file');
  const upload = new FormData();
  upload.set('type', type);
  upload.set('file', file, file.name.slice(-120));
  return attempt(locale, async () => (await vendorApi(locale)).uploadDocument(b, upload), 'vendor.business.uploaded');
}

export async function submitBusiness(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const b = text(form, 'business', 36);
  if (!UUID.test(b)) return fail(locale, 'NOT_FOUND');
  return attempt(locale, async () => (await vendorApi(locale)).submitBusiness(b), 'vendor.business.submitted');
}

/** Accept opens the business; decline stays on the start page. */
export async function answerInvitation(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const id = text(form, 'invitation', 36);
  const accept = text(form, 'answer', 10) === 'accept';
  if (!UUID.test(id)) return fail(locale, 'NOT_FOUND');
  let joined: string | undefined;
  const result = await attempt(locale, async () => {
    const api = await vendorApi(locale);
    if (accept) joined = (await api.acceptInvitation(id)).business_uuid;
    else await api.declineInvitation(id);
  });
  if (joined) redirect(href.business(locale, joined));
  return result;
}

/** Sets a first password (applicants, invited managers) or changes it (needs the current one). */
export async function savePassword(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const password = typeof form.get('password') === 'string' ? (form.get('password') as string).slice(0, 200) : '';
  const confirmation = typeof form.get('password_confirmation') === 'string' ? (form.get('password_confirmation') as string).slice(0, 200) : '';
  const current = typeof form.get('current_password') === 'string' ? (form.get('current_password') as string).slice(0, 200) : '';
  if (password.length < 10) return fail(locale, 'PASSWORD_TOO_WEAK', 'password');
  if (password !== confirmation) return fail(locale, 'PASSWORD_MISMATCH', 'password_confirmation');
  return attempt(
    locale,
    async () =>
      (await vendorApi(locale)).setPassword({ password, password_confirmation: confirmation, ...(current ? { current_password: current } : {}) }),
    'vendor.account.passwordSaved',
  );
}

export async function saveName(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const name = text(form, 'name', 120);
  return attempt(locale, async () => (await vendorApi(locale)).updateMe({ name: name || null }));
}

/** Signs out on every device (all tokens revoked), then here. */
export async function signOutEverywhere(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const result = await attempt(locale, async () => (await vendorApi(locale)).logoutAll());
  if (!result.ok) return result;
  await clearSession();
  redirect(href.signIn(locale));
}
