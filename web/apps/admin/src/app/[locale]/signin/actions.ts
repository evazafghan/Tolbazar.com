'use server';

import { ApiError, createCaller, path } from '@tolbazar/api-client';
import { createTranslator, isLocale, localeTags, type Locale } from '@tolbazar/i18n';
import { headers } from 'next/headers';
import { redirect } from 'next/navigation';
import { adminApi } from '@/lib/api';
import { API_URL } from '@/lib/config';
import { href, problemMessage } from '@/lib/locale';
import { clearChallenge, clearSession, readChallenge, readToken, setChallenge, startSession } from '@/lib/session';

export interface SignInState {
  step: 'password' | 'code';
  error?: string;
  /** Echoed back so the form keeps it after a failed attempt (never the password). */
  login?: string;
}

async function caller(locale: Locale) {
  const forwarded = (await headers()).get('x-forwarded-for');
  return createCaller({
    baseUrl: API_URL,
    locale: localeTags[locale],
    init: { cache: 'no-store' },
    fetch: (input, init) =>
      fetch(input, { ...init, headers: { ...(init?.headers as Record<string, string>), ...(forwarded ? { 'X-Forwarded-For': forwarded } : {}) } }),
  });
}

const str = (v: FormDataEntryValue | null, max: number) => (typeof v === 'string' ? v.trim().slice(0, max) : '');

/** Step 1: login + password → a TOTP challenge, kept in an HttpOnly cookie for step 2. */
export async function passwordStep(_: SignInState, form: FormData): Promise<SignInState> {
  const locale = isLocale(form.get('locale')) ? (form.get('locale') as Locale) : 'ps';
  const t = createTranslator(locale);
  const login = str(form.get('login'), 254);
  const password = typeof form.get('password') === 'string' ? (form.get('password') as string).slice(0, 200) : '';
  if (!login || !password) return { step: 'password', login, error: problemMessage(t, 'INVALID_CREDENTIALS') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: { challenge_id: string; method: string; expires_in: number } }>('POST', path('/auth/password/login'), {
      login,
      password,
      device: { app: 'web_admin', name: 'TolBazar admin web', platform: 'web' },
    });
    await setChallenge(res.data.challenge_id, res.data.expires_in);
    return { step: 'code' };
  } catch (e) {
    return { step: 'password', login, error: problemMessage(t, e instanceof ApiError ? e.code : undefined) };
  }
}

/** Step 2: the authenticator code redeems the challenge; the token goes into the session cookie. */
export async function codeStep(_: SignInState, form: FormData): Promise<SignInState> {
  const locale = isLocale(form.get('locale')) ? (form.get('locale') as Locale) : 'ps';
  const t = createTranslator(locale);
  const challenge = await readChallenge();
  if (!challenge) return { step: 'password', error: problemMessage(t, 'CHALLENGE_EXPIRED') };
  const code = str(form.get('code'), 12).replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
  if (!/^\d{6}$/.test(code)) return { step: 'code', error: problemMessage(t, 'TWO_FACTOR_INVALID') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: { token: string; expires_at: string } }>('POST', path('/auth/two-factor/verify'), { challenge_id: challenge, code });
    await clearChallenge();
    await startSession(res.data.token, res.data.expires_at);
  } catch (e) {
    const codeOf = e instanceof ApiError ? e.code : undefined;
    // An expired or exhausted challenge cannot be retried: back to the password step.
    const restart = codeOf === 'CHALLENGE_EXPIRED' || codeOf === 'TWO_FACTOR_ATTEMPTS_EXCEEDED';
    if (restart) await clearChallenge();
    return { step: restart ? 'password' : 'code', error: problemMessage(t, codeOf) };
  }
  redirect(href.dashboard(locale));
}

export async function restartSignIn(): Promise<SignInState> {
  await clearChallenge();
  return { step: 'password' };
}

/** Revokes the token on the API, then drops the cookie. */
export async function signOut(form: FormData) {
  const locale = isLocale(form.get('locale')) ? (form.get('locale') as Locale) : 'ps';
  const token = await readToken();
  if (token) await (await adminApi(locale, token)).post(path('/auth/logout')).catch(() => undefined);
  await clearSession();
  redirect(href.signIn(locale));
}
