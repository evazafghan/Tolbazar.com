import 'server-only';
import { cookies } from 'next/headers';
import { IDLE_MINUTES } from './config';
import { CHALLENGE_COOKIE, SESSION_COOKIE, cookieBase, decodeSession, encodeSession, idleMaxAge } from './session-cookie';

export async function readToken(): Promise<string | null> {
  return decodeSession((await cookies()).get(SESSION_COOKIE)?.value)?.token ?? null;
}

export async function startSession(token: string, expiresAt: string) {
  const value = encodeSession(token, expiresAt);
  const exp = decodeSession(value)!.exp;
  (await cookies()).set(SESSION_COOKIE, value, { ...cookieBase, maxAge: idleMaxAge(exp, IDLE_MINUTES) });
}

/* Cleared by expiring with the same attributes (a __Host- cookie needs Secure on update). */
export async function clearSession() {
  (await cookies()).set(SESSION_COOKIE, '', { ...cookieBase, maxAge: 0 });
}

/** Password step done: the challenge id waits here (HttpOnly, as long as the challenge) for the code step. */
export async function setChallenge(id: string, expiresIn: number) {
  (await cookies()).set(CHALLENGE_COOKIE, id, { ...cookieBase, maxAge: Math.max(1, Math.min(expiresIn, 600)) });
}
export async function readChallenge(): Promise<string | null> {
  return (await cookies()).get(CHALLENGE_COOKIE)?.value ?? null;
}
export async function clearChallenge() {
  (await cookies()).set(CHALLENGE_COOKIE, '', { ...cookieBase, maxAge: 0 });
}
