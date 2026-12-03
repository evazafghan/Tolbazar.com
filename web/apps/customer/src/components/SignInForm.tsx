'use client';

import { createTranslator, type Locale, type Messages } from '@tolbazar/i18n/core';
import { Button } from '@tolbazar/ui';
import { useRouter } from 'next/navigation';
import { useEffect, useState, type FormEvent } from 'react';
import { bffFetch, isBffError } from '@/lib/client';

export function SignInForm({ locale, messages, next }: { locale: Locale; messages: Pick<Messages, 'auth' | 'error'>; next: string }) {
  const t = createTranslator(locale, messages);
  const router = useRouter();
  const [step, setStep] = useState<'phone' | 'code'>('phone');
  const [phone, setPhone] = useState('');
  const [code, setCode] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [wait, setWait] = useState(0);

  useEffect(() => {
    if (wait <= 0) return;
    const id = setTimeout(() => setWait(wait - 1), 1000);
    return () => clearTimeout(id);
  }, [wait]);

  const fail = (e: unknown) => {
    const c = isBffError(e) ? e.problem.code : undefined;
    setError(c && c in messages.error ? t(`error.${c}` as never) : t('error.generic'));
  };

  async function send(e?: FormEvent) {
    e?.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const { data } = await bffFetch<{ data: { resend_after: number } }>(locale, 'auth/otp/request', {
        method: 'POST',
        body: JSON.stringify({ phone }),
      });
      setStep('code');
      setWait(data.resend_after);
    } catch (err) {
      fail(err);
    } finally {
      setBusy(false);
    }
  }

  async function verify(e: FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await bffFetch(locale, 'auth/otp/verify', { method: 'POST', body: JSON.stringify({ phone, code }) });
      router.replace(next);
      router.refresh();
    } catch (err) {
      fail(err);
      setBusy(false);
    }
  }

  const input =
    'min-h-11 w-full rounded-md border border-border bg-surface px-3 text-md focus:border-primary-dark focus:outline-none';
  return (
    <div className="grid gap-4">
      {step === 'phone' ? (
        <form onSubmit={send} className="grid gap-3">
          <label htmlFor="phone" className="text-sm font-medium">
            {t('auth.phone')}
          </label>
          {/* Phone numbers are always LTR, even in RTL pages. */}
          <input id="phone" name="phone" type="tel" inputMode="tel" autoComplete="tel" dir="ltr" required maxLength={32} value={phone} onChange={(e) => setPhone(e.target.value)} aria-describedby="phone-hint" className={input} />
          <p id="phone-hint" className="text-sm text-text-muted-strong">
            {t('auth.phoneHint')}
          </p>
          <Button type="submit" disabled={busy || phone.trim().length < 9}>
            {t('auth.sendCode')}
          </Button>
        </form>
      ) : (
        <form onSubmit={verify} className="grid gap-3">
          <p className="text-sm">{t('auth.codeSent', { phone })}</p>
          <label htmlFor="code" className="text-sm font-medium">
            {t('auth.code')}
          </label>
          <input id="code" name="code" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9۰-۹]{4,8}" dir="ltr" required maxLength={8} value={code} onChange={(e) => setCode(e.target.value.replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))))} className={input} />
          <Button type="submit" disabled={busy || code.length < 4}>
            {t('auth.verify')}
          </Button>
          <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
            <button type="button" className="min-h-11 text-primary-dark" onClick={() => { setStep('phone'); setCode(''); setError(null); }}>
              {t('auth.changePhone')}
            </button>
            <button type="button" className="min-h-11 text-primary-dark disabled:text-text-muted-strong" disabled={wait > 0 || busy} onClick={() => void send()}>
              {wait > 0 ? t('auth.resendIn', { seconds: wait }) : t('auth.resend')}
            </button>
          </div>
        </form>
      )}
      {error ? (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      ) : null}
    </div>
  );
}
