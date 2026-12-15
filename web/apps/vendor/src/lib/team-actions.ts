'use server';

import { createHash } from 'node:crypto';
import type { StoreRole } from '@tolbazar/api-client';
import type { ActionResult } from '@/components/Form';
import { attempt, fail, localeOf, text } from './action-helpers';
import { UUID, vendorApi } from './api';
import { afghaniToMinor, normalizeDigits } from './text';

/*
 * Team, store staff, money and ratings (VENDOR_WEB.md §6, part 3b). Each action checks the IDs it was given are
 * UUIDs; the API checks the role (403 VENDOR_ROLE_FORBIDDEN) and refuses another business's data with 404
 * (CLAUDE.md rule 8).
 */

const ids = (form: FormData, ...names: string[]): string[] | null => {
  const out = names.map((n) => text(form, n, 36));
  return out.every((v) => UUID.test(v)) ? out : null;
};
const notFound = (form: FormData) => fail(localeOf(form), 'NOT_FOUND');
const MEMBER_ROLES = ['manager', 'staff'] as const;
const STORE_ROLES: readonly StoreRole[] = ['manager', 'cashier', 'packer'];
const memberRole = (form: FormData) => {
  const r = text(form, 'role', 20);
  return (MEMBER_ROLES as readonly string[]).includes(r) ? (r as (typeof MEMBER_ROLES)[number]) : null;
};

export async function inviteMember(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b] = ids(form, 'business') ?? [];
  if (!b) return notFound(form);
  const phone = normalizeDigits(text(form, 'phone', 32));
  if (!phone) return fail(locale, 'VALIDATION_FAILED', 'phone');
  const role = memberRole(form);
  if (!role) return fail(locale, 'VALIDATION_FAILED', 'role');
  return attempt(locale, async () => (await vendorApi(locale)).inviteMember(b, { phone, role }), 'vendor.team.invited');
}

export async function updateMember(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, m] = ids(form, 'business', 'member') ?? [];
  if (!b || !m) return notFound(form);
  const role = memberRole(form);
  if (!role) return fail(locale, 'VALIDATION_FAILED', 'role');
  return attempt(locale, async () => (await vendorApi(locale)).updateMember(b, m, role));
}

/** Removes a member, or cancels an invitation that was not accepted. */
export async function removeMember(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, m] = ids(form, 'business', 'member') ?? [];
  if (!b || !m) return notFound(form);
  return attempt(locale, async () => (await vendorApi(locale)).removeMember(b, m), 'vendor.team.removed');
}

export async function setStoreStaff(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, m] = ids(form, 'business', 'store', 'member') ?? [];
  if (!b || !s) return notFound(form);
  if (!m) return fail(locale, 'VALIDATION_FAILED', 'member');
  const role = text(form, 'role', 20) as StoreRole;
  if (!STORE_ROLES.includes(role)) return fail(locale, 'VALIDATION_FAILED', 'role');
  return attempt(locale, async () => (await vendorApi(locale)).setStoreStaff(b, s, m, role), 'vendor.storeStaff.assigned');
}

export async function removeStoreStaff(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, m] = ids(form, 'business', 'store', 'member') ?? [];
  if (!b || !s || !m) return notFound(form);
  return attempt(locale, async () => (await vendorApi(locale)).removeStoreStaff(b, s, m), 'vendor.team.removed');
}

/**
 * Asks TolBazar finance for a payout. The amount is typed in afghanis and sent in puls. The page renders a fresh
 * nonce into the form; the Idempotency-Key is that nonce plus what was asked, so a double click or a resent form
 * never asks twice, while a corrected amount after a refusal is a new request (the API also stores refusals).
 */
export async function requestPayout(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, nonce] = ids(form, 'business', 'nonce') ?? [];
  if (!b) return notFound(form);
  if (!nonce) return fail(locale, 'IDEMPOTENCY_KEY_REQUIRED');
  const amount = afghaniToMinor(text(form, 'amount', 20));
  if (amount === null || amount <= 0) return fail(locale, 'VALIDATION_FAILED', 'amount');
  const note = text(form, 'note', 500) || null;
  const key = createHash('sha256').update(`${nonce}\n${amount}\n${note ?? ''}`).digest('hex');
  return attempt(locale, async () => (await vendorApi(locale)).requestPayout(b, { amount, note }, key), 'vendor.money.sent');
}

/** The store's one public reply to a customer's rating (feedback, never Stars: CLAUDE.md rule 6). */
export async function respondToRating(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, r] = ids(form, 'business', 'rating') ?? [];
  if (!b || !r) return notFound(form);
  const body = text(form, 'body', 1000);
  if (!body) return fail(locale, 'VALIDATION_FAILED', 'body');
  return attempt(locale, async () => (await vendorApi(locale)).respondToRating(b, r, body), 'vendor.rating.sent');
}
