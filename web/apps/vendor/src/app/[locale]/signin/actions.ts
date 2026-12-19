'use server';

import { ApiError, createCaller, path, type OtpRequested, type Session, type TwoFactorChallenge } from '@tolbazar/api-client';
import { createTranslator, isLocale, localeTags, type Locale } from '@tolbazar/i18n';
import { headers } from 'next/headers';
import { redirect } from 'next/navigation';
import { vendorApi } from '@/lib/api';
import { API_URL } from '@/lib/config';
import { href, problemMessage } from '@/lib/locale';
import { clearChallenge, clearSession, readChallenge, readToken, setChallenge, startSession } from '@/lib/session';
import { normalizeDigits } from '@/lib/text';

/**
 * Sign-in (VENDOR_WEB.md §2.1). Applicants and staff: phone → SMS code. Owners and managers: password → second
 * factor (authenticator app, else an SMS code). The API decides who needs which: an owner or manager who tries the
 * SMS route gets PASSWORD_LOGIN_REQUIRED and the form switches to the password step with the phone filled in.
 */
export interface SignInState {
  step: 'phone' | 'otp' | 'password' | 'code';
  error?: string;
  /** Echoed back so the form keeps them (never the password or a code). */
  phone?: string;
  login?: string;
  /** Second factor of the password route: tells the person where to find the code. */
  method?: 'totp' | 'sms';
  /** SMS route: seconds before another code may be asked for. */
  resendAfter?: number;
}

const DEVICE = { app: 'web_vendor', name: 'TolBazar vendor web', platform: 'web' } as const;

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
const localeOf = (form: FormData): Locale => (isLocale(form.get('locale')) ? (form.get('locale') as Locale) : 'ps');
const message = (locale: Locale, e: unknown) =>
  problemMessage(createTranslator(locale), e instanceof ApiError ? e.code : undefined, e instanceof ApiError ? e.problem : undefined);

/** SMS route, step 1: a code is sent (the answer is the same whether or not the phone has an account). */
export async function phoneStep(_: SignInState, form: FormData): Promise<SignInState> {
  const locale = localeOf(form);
  const phone = normalizeDigits(str(form.get('phone'), 32));
  if (!phone) return { step: 'phone', error: problemMessage(createTranslator(locale), 'VALIDATION_FAILED') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: OtpRequested }>('POST', path('/auth/otp/request'), { phone });
    return { step: 'otp', phone, resendAfter: res.data.resend_after };
  } catch (e) {
    return { step: 'phone', phone, error: message(locale, e) };
  }
}

/** SMS route, step 2. An owner or manager is sent to the password route instead. */
export async function otpStep(_: SignInState, form: FormData): Promise<SignInState> {
  const locale = localeOf(form);
  const phone = normalizeDigits(str(form.get('phone'), 32));
  const code = normalizeDigits(str(form.get('code'), 12));
  if (!/^\d{4,8}$/.test(code)) return { step: 'otp', phone, error: problemMessage(createTranslator(locale), 'OTP_INVALID') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: Session }>('POST', path('/auth/otp/verify'), { phone, code, device: DEVICE });
    await startSession(res.data.token, res.data.expires_at);
  } catch (e) {
    if (e instanceof ApiError && e.code === 'PASSWORD_LOGIN_REQUIRED') {
      return { step: 'password', login: phone, error: message(locale, e) };
    }
    return { step: 'otp', phone, error: message(locale, e) };
  }
  redirect(href.start(locale));
}

/** Password route, step 1: login + password → a second-factor challenge, kept in an HttpOnly cookie. */
export async function passwordStep(_: SignInState, form: FormData): Promise<SignInState> {
  const locale = localeOf(form);
  const login = normalizeDigits(str(form.get('login'), 254));
  const password = typeof form.get('password') === 'string' ? (form.get('password') as string).slice(0, 200) : '';
  if (!login || !password) return { step: 'password', login, error: problemMessage(createTranslator(locale), 'INVALID_CREDENTIALS') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: TwoFactorChallenge }>('POST', path('/auth/password/login'), { login, password, device: DEVICE });
    await setChallenge(res.data.challenge_id, res.data.expires_in);
    return { step: 'code', method: res.data.method };
  } catch (e) {
    return { step: 'password', login, error: message(locale, e) };
  }
}

/** Password route, step 2: the code redeems the challenge; the token goes into the session cookie. */
export async function codeStep(prev: SignInState, form: FormData): Promise<SignInState> {
  const locale = localeOf(form);
  const challenge = await readChallenge();
  if (!challenge) return { step: 'password', error: problemMessage(createTranslator(locale), 'CHALLENGE_EXPIRED') };
  const code = normalizeDigits(str(form.get('code'), 12));
  if (!/^\d{6}$/.test(code)) return { ...prev, step: 'code', error: problemMessage(createTranslator(locale), 'TWO_FACTOR_INVALID') };
  try {
    const { call } = await caller(locale);
    const res = await call<{ data: Session }>('POST', path('/auth/two-factor/verify'), { challenge_id: challenge, code });
    await clearChallenge();
    await startSession(res.data.token, res.data.expires_at);
  } catch (e) {
    const c = e instanceof ApiError ? e.code : undefined;
    // An expired or used-up challenge cannot be retried: back to the password step.
    const restart = c === 'CHALLENGE_EXPIRED' || c === 'TWO_FACTOR_ATTEMPTS_EXCEEDED';
    if (restart) await clearChallenge();
    return { ...prev, step: restart ? 'password' : 'code', error: message(locale, e) };
  }
  redirect(href.start(locale));
}

export async function restartSignIn(): Promise<SignInState> {
  await clearChallenge();
  return { step: 'phone' };
}

/** Revokes the token on the API, then drops the cookie. */
export async function signOut(form: FormData) {
  const locale = localeOf(form);
  const token = await readToken();
  if (token) await (await vendorApi(locale, token)).logout().catch(() => undefined);
  await clearSession();
  redirect(href.signIn(locale));
}
