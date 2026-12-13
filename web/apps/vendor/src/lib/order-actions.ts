'use server';

import type { StoreOrderAction } from '@tolbazar/api-client';
import type { MessageKey } from '@tolbazar/i18n';
import type { ActionResult } from '@/components/Form';
import { attempt, bool, fail, localeOf, text } from './action-helpers';
import { UUID, vendorApi } from './api';
import { CANCEL_REASONS, ORDER_ACTIONS, REJECT_REASONS, VEHICLES } from './orders';
import { normalizeDigits } from './text';

/*
 * Orders, deliveries and the business's own drivers (VENDOR_WEB.md §6, part 3). Every action checks the IDs it was
 * given are UUIDs and leaves the rest to the API, which refuses another business's order with 404 (CLAUDE.md rule 8),
 * a role that may not act with 403 and a step the order cannot take now with TRANSITION_NOT_ALLOWED.
 */

const ids = (form: FormData, ...names: string[]): string[] | null => {
  const out = names.map((n) => text(form, n, 36));
  return out.every((v) => UUID.test(v)) ? out : null;
};
const notFound = (form: FormData) => fail(localeOf(form), 'NOT_FOUND');
const reasonError = (form: FormData): ActionResult => ({ ...fail(localeOf(form), 'VALIDATION_FAILED'), field: 'reason' });

/** One of the order's allowed actions, with the reason, code or return choice it needs. */
export async function orderAction(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, o] = ids(form, 'business', 'order') ?? [];
  if (!b || !o) return notFound(form);
  const action = text(form, 'action', 20) as StoreOrderAction;
  if (!(ORDER_ACTIONS as readonly string[]).includes(action)) return fail(locale, 'VALIDATION_FAILED');

  let body: Record<string, unknown> = {};
  const reason = text(form, 'reason', 500);
  if (action === 'reject') {
    const code = text(form, 'reason_code', 40);
    if (!(REJECT_REASONS as readonly string[]).includes(code)) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'reason_code' };
    if (code === 'other' && !reason) return reasonError(form);
    body = { reason_code: code, reason: reason || null };
  } else if (action === 'cancel') {
    const code = text(form, 'reason_code', 40);
    if (!(CANCEL_REASONS as readonly string[]).includes(code)) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'reason_code' };
    if (reason.length < 5) return reasonError(form);
    body = { reason_code: code, reason };
  } else if (action === 'reject-return') {
    if (reason.length < 5) return reasonError(form);
    body = { reason };
  } else if (action === 'accept-return') {
    body = { restock: bool(form, 'restock'), note: text(form, 'note', 500) || null };
  } else if (action === 'pickup-confirm') {
    const code = normalizeDigits(text(form, 'code', 20)).replace(/\s/g, '');
    if (!/^\d{6}$/.test(code)) return { ...fail(locale, 'PICKUP_CODE_INVALID'), field: 'code' };
    body = { code };
  }

  return attempt(locale, async () => (await vendorApi(locale)).orderAction(b, o, action, body), `vendor.orderDone.${action}` as MessageKey);
}

/** Own delivery: give the ready order to one of the business's drivers (or to another one before pickup). */
export async function assignDriver(_: ActionResult, form: FormData): Promise<ActionResult> {
  const [b, o, d] = ids(form, 'business', 'order', 'driver') ?? [];
  if (!b || !o) return notFound(form);
  if (!d) return { ...fail(localeOf(form), 'VALIDATION_FAILED'), field: 'driver' };
  const locale = localeOf(form);
  return attempt(locale, async () => (await vendorApi(locale)).assignDriver(b, o, d), 'vendor.deliveryJob.assigned');
}

/** TolBazar delivery: look for a courier again after a failed delivery. */
export async function redispatch(_: ActionResult, form: FormData): Promise<ActionResult> {
  const [b, o] = ids(form, 'business', 'order') ?? [];
  if (!b || !o) return notFound(form);
  const locale = localeOf(form);
  return attempt(locale, async () => (await vendorApi(locale)).redispatch(b, o), 'vendor.deliveryJob.redispatched');
}

/** Add one of the business's own drivers (vendor_drivers, never TolBazar's couriers: CLAUDE.md rule 7). */
export async function addDriver(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b] = ids(form, 'business') ?? [];
  if (!b) return notFound(form);
  const phone = normalizeDigits(text(form, 'phone', 32)).replace(/[\s-]/g, '');
  const name = text(form, 'name', 120);
  const vehicle = text(form, 'vehicle_type', 20);
  if (name.length < 2) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'name' };
  if (!(VEHICLES as readonly string[]).includes(vehicle)) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'vehicle_type' };
  return attempt(locale, async () => (await vendorApi(locale)).addDriver(b, { phone, name, vehicle_type: vehicle }), 'vendor.driver.added');
}

/** Rename a driver, change their vehicle, or stop / start using them. */
export async function updateDriver(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, d] = ids(form, 'business', 'driver') ?? [];
  if (!b || !d) return notFound(form);
  const body: { name?: string; vehicle_type?: string; status?: 'active' | 'inactive' } = {};
  const status = text(form, 'status', 10);
  if (status === 'active' || status === 'inactive') body.status = status;
  if (form.has('name')) {
    const name = text(form, 'name', 120);
    if (name.length < 2) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'name' };
    body.name = name;
  }
  if (form.has('vehicle_type')) {
    const vehicle = text(form, 'vehicle_type', 20);
    if (!(VEHICLES as readonly string[]).includes(vehicle)) return { ...fail(locale, 'VALIDATION_FAILED'), field: 'vehicle_type' };
    body.vehicle_type = vehicle;
  }
  return attempt(locale, async () => (await vendorApi(locale)).updateDriver(b, d, body));
}
