'use server';

import { ApiError, type AdminRole } from '@tolbazar/api-client';
import { createTranslator, isLocale, type Locale } from '@tolbazar/i18n';
import type { ActionResult } from '@/components/ActionForm';
import { adminApi } from './api';
import { actionPath, findAction, type FieldName } from './areas';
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
    if (e instanceof ApiError) return { ok: false, error: problemMessage(t, e.code) };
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
  const found = findAction(text(form, 'area', 40), text(form, 'action', 40));
  const id = text(form, 'id', 36);
  if (!found || !UUID.test(id)) return { ok: false, error: createTranslator(locale)('error.generic') };
  const { action } = found;
  const body: Record<string, string> = { ...action.extra };
  if (action.field) {
    const value = text(form, action.field, LIMITS[action.field]);
    if (action.required && !value) return { ok: false, error: problemMessage(createTranslator(locale), 'VALIDATION_FAILED') };
    if (value) body[action.field] = value;
  }
  const key = text(form, 'idempotency_key', 64);
  const headers: Record<string, string> = action.idempotent && UUID.test(key) ? { 'Idempotency-Key': key } : {};
  return attempt(locale, async () => (await adminApi(locale)).post(actionPath(action, id), body, headers));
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
