'use client';

import { Button, buttonClass } from '@tolbazar/ui';
import { useActionState, useState } from 'react';
import { codeStep, passwordStep, restartSignIn, type SignInState } from '@/app/[locale]/signin/actions';

export interface SignInLabels {
  login: string;
  password: string;
  continue: string;
  codeTitle: string;
  codeHint: string;
  code: string;
  verify: string;
  startOver: string;
}

const input = 'min-h-11 w-full rounded-md border border-border bg-surface px-3 text-md focus:outline-2 focus:outline-primary';

export function SignInForm({ locale, labels, initialStep }: { locale: string; labels: SignInLabels; initialStep: 'password' | 'code' }) {
  const [step, setStep] = useState<'password' | 'code'>(initialStep);
  const [error, setError] = useState<string | undefined>();
  const [login, setLogin] = useState('');
  const wrap =
    (fn: (s: SignInState, f: FormData) => Promise<SignInState>) =>
    async (s: SignInState, f: FormData): Promise<SignInState> => {
      const next = await fn(s, f);
      setStep(next.step);
      setError(next.error);
      if (next.login !== undefined) setLogin(next.login);
      return next;
    };
  const [, pwAction, pwPending] = useActionState(wrap(passwordStep), { step: 'password' });
  const [, codeAction, codePending] = useActionState(wrap(codeStep), { step: 'code' });

  return (
    <div className="grid gap-4">
      {error ? (
        <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
          {error}
        </p>
      ) : null}
      {step === 'password' ? (
        <form action={pwAction} className="grid gap-4" data-testid="signin-password">
          <input type="hidden" name="locale" value={locale} />
          <label className="grid gap-1 text-sm font-medium">
            {labels.login}
            <input name="login" required autoComplete="username" dir="ltr" defaultValue={login} key={login} className={input} />
          </label>
          <label className="grid gap-1 text-sm font-medium">
            {labels.password}
            <input name="password" type="password" required autoComplete="current-password" dir="ltr" className={input} />
          </label>
          <button type="submit" disabled={pwPending} className={buttonClass('primary')}>
            {labels.continue}
          </button>
        </form>
      ) : (
        <form action={codeAction} className="grid gap-4" data-testid="signin-code">
          <input type="hidden" name="locale" value={locale} />
          <div>
            <h2 className="text-lg font-bold">{labels.codeTitle}</h2>
            <p className="text-sm text-text-muted-strong">{labels.codeHint}</p>
          </div>
          <label className="grid gap-1 text-sm font-medium">
            {labels.code}
            <input
              name="code"
              required
              inputMode="numeric"
              autoComplete="one-time-code"
              pattern="[0-9۰-۹٠-٩]{6}"
              maxLength={6}
              dir="ltr"
              autoFocus
              className={`${input} tracking-widest`}
            />
          </label>
          <button type="submit" disabled={codePending} className={buttonClass('primary')}>
            {labels.verify}
          </button>
          <Button
            variant="ghost"
            onClick={async () => {
              setError(undefined);
              setStep((await restartSignIn()).step);
            }}
          >
            {labels.startOver}
          </Button>
        </form>
      )}
    </div>
  );
}
