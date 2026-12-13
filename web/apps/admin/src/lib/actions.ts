'use server';

import { ApiError, type AdminRole } from '@tolbazar/api-client';
import { createTranslator, isLocale, type Locale } from '@tolbazar/i18n';
import type { ActionResult } from '@/components/ActionForm';
import { adminApi } from './api';
import { actionPath, findAction, findArea, type FieldName } from './areas';
import { buildBody, type FormField } from './forms';
import { problemMessage } from './locale';

const ROLES: readonly AdminRole[] = ['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator'];
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
const LIMITS: Record<FieldName, number> = { reason: 500, note: 500, notes: 1000, reference: 120, resolution: 2000, driver: 36 };

function localeOf(form: FormData): Locale {
  const l = form.get('locale');
  return isLocale(l) ? l : 'ps';
}
const text = (form: FormData, name: string, max: number) => {
  const v = form.get(name);
  return typeof v === 'string' ? v.trim().slice(0, max) : '';
};

async function attempt(locale: Locale, fn: () => Promise<unknown>): Promise<ActionResult> {
  const t = createTranslator(locale);
  try {
    await fn();
    return { ok: true, message: t('admin.area.done') };
  } catch (e) {
    if (e instanceof ApiError) {
      // A validation problem names its fields; the form marks the first one.
      const errors = (e.problem as { errors?: Record<string, unknown> }).errors;
      const field = errors && typeof errors === 'object' ? Object.keys(errors)[0]?.split('.')[0] : undefined;
      return { ok: false, error: problemMessage(t, e.code), field };
    }
    console.error('admin action failed', e);
    return { ok: false, error: t('error.generic') };
  }
}

/**
 * Runs one action from the area registry. Area and action names come from the form, but the API path, body fields
 * and headers come only from the registry; the row id must be a UUID. The API checks permissions again.
 */
export async function runAreaAction(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const found = findAction(text(form, '_area', 40), text(form, '_action', 40));
  const id = text(form, '_id', 36);
  if (!found || !UUID.test(id)) return { ok: false, error: createTranslator(locale)('error.generic') };
  const { action } = found;
  const key = text(form, 'idempotency_key', 64);
  const headers: Record<string, string> = action.idempotent && UUID.test(key) ? { 'Idempotency-Key': key } : {};
  if (action.form) {
    const built = fromForm(locale, action.form, form, action.extra);
    if (!built.ok) return built.result;
    return attempt(locale, async () => (await adminApi(locale)).post(actionPath(action, id), built.body, headers));
  }
  const body: Record<string, string | boolean> = { ...action.extra };
  if (action.field) {
    const value = text(form, action.field, LIMITS[action.field]);
    if (action.required && !value) return { ok: false, error: problemMessage(createTranslator(locale), 'VALIDATION_FAILED') };
    if (value) body[action.field] = value;
  }
  return attempt(locale, async () => {
    const api = await adminApi(locale);
    return action.method === 'PATCH' ? api.patch(actionPath(action, id), body) : api.post(actionPath(action, id), body, headers);
  });
}

function fromForm(
  locale: Locale,
  fields: readonly FormField[],
  form: FormData,
  extra: Record<string, unknown> = {},
): { ok: true; body: Record<string, unknown> } | { ok: false; result: ActionResult } {
  const built = buildBody(fields, (name) => text(form, name, 20000), extra);
  if (built.ok) return built;
  const t = createTranslator(locale);
  return { ok: false, result: { ok: false, error: problemMessage(t, 'VALIDATION_FAILED'), field: built.field } };
}

/**
 * Runs an area's create form. As with row actions, the path and fields come only from the registry; the form
 * supplies values. The Idempotency-Key is made in the browser per attempt, so a double submit posts once.
 */
export async function runAreaCreate(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const create = findArea(text(form, '_area', 40))?.create;
  if (!create) return { ok: false, error: createTranslator(locale)('error.generic') };
  const built = fromForm(locale, create.fields, form);
  if (!built.ok) return built.result;
  const key = text(form, 'idempotency_key', 64);
  if (create.idempotent && !UUID.test(key)) return { ok: false, error: createTranslator(locale)('error.generic') };
  const headers: Record<string, string> = create.idempotent ? { 'Idempotency-Key': key } : {};
  return attempt(locale, async () => (await adminApi(locale)).post(create.path, built.body, headers));
}

/** Approves or rejects one business or driver document (businesses.review / drivers.review, checked by the API). */
export async function reviewDocument(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const kind = text(form, 'kind', 10);
  const owner = text(form, 'owner', 36);
  const doc = text(form, 'doc', 36);
  const status = text(form, 'status', 10);
  if ((kind !== 'business' && kind !== 'driver') || !UUID.test(owner) || !UUID.test(doc) || (status !== 'approved' && status !== 'rejected')) {
    return { ok: false, error: createTranslator(locale)('error.generic') };
  }
  const notes = text(form, 'notes', 1000);
  if (kind === 'business' && status === 'rejected' && !notes) {
    return { ok: false, error: problemMessage(createTranslator(locale), 'VALIDATION_FAILED'), field: 'notes' };
  }
  const path = kind === 'business' ? `/admin/businesses/${owner}/documents/${doc}/review` : `/admin/drivers/${owner}/documents/${doc}/review`;
  const body = kind === 'business' ? { status, ...(notes ? { notes } : {}) } : { status };
  return attempt(locale, async () => (await adminApi(locale)).post(path, body));
}

/** Freezes (with a reason) or unfreezes a customer's Stars wallet (stars.manage). */
export async function walletAction(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const customer = text(form, 'customer', 36);
  const op = text(form, 'op', 10);
  if (!UUID.test(customer) || (op !== 'freeze' && op !== 'unfreeze')) return { ok: false, error: createTranslator(locale)('error.generic') };
  const reason = text(form, 'reason', 500);
  if (op === 'freeze' && reason.length < 5) return { ok: false, error: problemMessage(createTranslator(locale), 'VALIDATION_FAILED'), field: 'reason' };
  return attempt(locale, async () => (await adminApi(locale)).post(`/admin/stars/wallets/${customer}/${op}`, op === 'freeze' ? { reason } : {}));
}

export async function suspendUser(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const id = text(form, 'id', 36);
  const reason = text(form, 'reason', 500);
  if (!UUID.test(id)) return { ok: false, error: createTranslator(locale)('error.generic') };
  const suspend = text(form, 'op', 10) === 'suspend';
  return attempt(locale, async () => {
    const api = await adminApi(locale);
    return suspend ? api.suspendUser(id, reason) : api.reinstateUser(id, reason);
  });
}

export async function setUserRoles(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const id = text(form, 'id', 36);
  if (!UUID.test(id)) return { ok: false, error: createTranslator(locale)('error.generic') };
  const roles = form.getAll('roles').filter((r): r is AdminRole => typeof r === 'string' && (ROLES as readonly string[]).includes(r));
  return attempt(locale, async () => (await adminApi(locale)).setUserRoles(id, roles, text(form, 'reason', 500)));
}
