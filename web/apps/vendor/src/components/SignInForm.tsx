'use client';

import { Button, buttonClass } from '@tolbazar/ui';
import { useActionState, useState, useTransition, type FormEvent } from 'react';
import { codeStep, otpStep, passwordStep, phoneStep, restartSignIn, type SignInState } from '@/app/[locale]/signin/actions';

export interface SignInLabels {
  phone: string;
  phoneHint: string;
  sendCode: string;
  otp: string;
  otpSent: string;
  verify: string;
  changePhone: string;
  usePassword: string;
  useSms: string;
  login: string;
  password: string;
  continue: string;
  codeTitle: string;
  codeHintSms: string;
  codeHintTotp: string;
  code: string;
  startOver: string;
}

const input = 'min-h-11 w-full rounded-md border border-border bg-surface px-3 text-md focus:outline-2 focus:outline-primary';
type Step = SignInState['step'];

/**
 * Two routes (VENDOR_WEB.md §2.1): phone → SMS code (applicants, staff), or password → second factor (owners,
 * managers). The server decides: an owner on the SMS route is moved to the password step with the phone filled in.
 */
export function SignInForm({ locale, labels, initialStep }: { locale: string; labels: SignInLabels; initialStep: Step }) {
  const [view, setView] = useState<SignInState>({ step: initialStep });
  const [, startTransition] = useTransition();
  const wrap =
    (fn: (s: SignInState, f: FormData) => Promise<SignInState>) =>
    async (s: SignInState, f: FormData): Promise<SignInState> => {
      const next = await fn(s, f);
      setView((v) => ({ ...v, ...next, error: next.error }));
      return next;
    };
  const [, phoneAction, phonePending] = useActionState(wrap(phoneStep), { step: 'phone' });
  const [, otpAction, otpPending] = useActionState(wrap(otpStep), { step: 'otp' });
  const [, pwAction, pwPending] = useActionState(wrap(passwordStep), { step: 'password' });
  const [, codeAction, codePending] = useActionState(wrap(codeStep), { step: 'code', method: view.method });

  // Submit without React's automatic form reset, so typed values stay after an error.
  const submitWith = (action: (f: FormData) => void) => (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    startTransition(() => action(data));
  };
  const go = (step: Step) => setView((v) => ({ ...v, step, error: undefined }));
  const hidden = <input type="hidden" name="locale" value={locale} />;

  const codeInput = (name: string, length: string) => (
    <input
      name={name}
      required
      inputMode="numeric"
      autoComplete="one-time-code"
      pattern={`[0-9۰-۹٠-٩]{${length}}`}
      maxLength={8}
      dir="ltr"
      autoFocus
      className={`${input} tracking-widest`}
    />
  );

  return (
    <div className="grid gap-4">
      {view.error ? (
        <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
          {view.error}
        </p>
      ) : null}

      {view.step === 'phone' ? (
        <form onSubmit={submitWith(phoneAction)} className="grid gap-4" data-testid="signin-phone">
          {hidden}
          <label className="grid gap-1 text-sm font-medium">
            {labels.phone}
            <input name="phone" type="tel" required autoComplete="tel" inputMode="tel" dir="ltr" defaultValue={view.phone} className={input} />
            <span className="text-xs font-normal text-text-muted-strong">{labels.phoneHint}</span>
          </label>
          <button type="submit" disabled={phonePending} className={buttonClass('primary')}>
            {labels.sendCode}
          </button>
          <Button variant="ghost" onClick={() => go('password')} data-testid="use-password">
            {labels.usePassword}
          </Button>
        </form>
      ) : null}

      {view.step === 'otp' ? (
        <form onSubmit={submitWith(otpAction)} className="grid gap-4" data-testid="signin-otp">
          {hidden}
          <input type="hidden" name="phone" value={view.phone ?? ''} />
          <p role="status" className="text-sm">
            {labels.otpSent}{' '}
            <bdi dir="ltr" className="font-medium">
              {view.phone}
            </bdi>
          </p>
          <label className="grid gap-1 text-sm font-medium">
            {labels.otp}
            {codeInput('code', '4,8')}
          </label>
          <button type="submit" disabled={otpPending} className={buttonClass('primary')}>
            {labels.verify}
          </button>
          <Button variant="ghost" onClick={() => go('phone')}>
            {labels.changePhone}
          </Button>
        </form>
      ) : null}

      {view.step === 'password' ? (
        <form onSubmit={submitWith(pwAction)} className="grid gap-4" data-testid="signin-password">
          {hidden}
          <label className="grid gap-1 text-sm font-medium">
            {labels.login}
            <input name="login" required autoComplete="username" dir="ltr" defaultValue={view.login ?? view.phone} key={view.login} className={input} />
          </label>
          <label className="grid gap-1 text-sm font-medium">
            {labels.password}
            <input name="password" type="password" required autoComplete="current-password" dir="ltr" autoFocus={!!view.login} className={input} />
          </label>
          <button type="submit" disabled={pwPending} className={buttonClass('primary')}>
            {labels.continue}
          </button>
          <Button variant="ghost" onClick={() => go('phone')}>
            {labels.useSms}
          </Button>
        </form>
      ) : null}

      {view.step === 'code' ? (
        <form onSubmit={submitWith(codeAction)} className="grid gap-4" data-testid="signin-code">
          {hidden}
          <div>
            <h2 className="text-lg font-bold">{labels.codeTitle}</h2>
            <p className="text-sm text-text-muted-strong">{view.method === 'totp' ? labels.codeHintTotp : labels.codeHintSms}</p>
          </div>
          <label className="grid gap-1 text-sm font-medium">
            {labels.code}
            {codeInput('code', '6')}
          </label>
          <button type="submit" disabled={codePending} className={buttonClass('primary')}>
            {labels.verify}
          </button>
          <Button
            variant="ghost"
            onClick={async () => {
              setView(await restartSignIn());
            }}
          >
            {labels.startOver}
          </Button>
        </form>
      ) : null}
    </div>
  );
}
