import { Wordmark } from '@tolbazar/ui';
import type { Metadata } from 'next';
import { LanguageSwitcher } from '@/components/LanguageSwitcher';
import { SignInForm } from '@/components/SignInForm';
import { routeT } from '@/lib/locale';
import { readChallenge } from '@/lib/session';

export const metadata: Metadata = { title: 'Sign in' };

export default async function SignInPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ expired?: string }> }) {
  const { locale, t } = await routeT(params);
  const { expired } = await searchParams;
  const pending = await readChallenge();
  const k = (key: string) => t(`vendor.signin.${key}` as Parameters<typeof t>[0]);
  return (
    <main id="main" className="mx-auto grid min-h-dvh max-w-md content-center gap-6 px-4 py-8">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex items-center gap-2">
          <Wordmark className="text-primary-dark" />
          <span className="text-sm text-text-muted-strong">{t('vendor.forSellers')}</span>
        </div>
        <LanguageSwitcher locale={locale} label={t('lang.label')} names={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }} />
      </div>
      <section className="grid gap-4 rounded-lg bg-surface p-6 shadow-card">
        <div>
          <h1 className="text-2xl font-bold">{k('title')}</h1>
          <p className="text-sm text-text-muted-strong">{k('subtitle')}</p>
        </div>
        {expired ? (
          <p role="status" className="rounded-md bg-primary-soft p-3 text-sm">
            {k('expired')}
          </p>
        ) : null}
        <SignInForm
          locale={locale}
          initialStep={pending ? 'code' : 'phone'}
          labels={{
            phone: k('phone'),
            phoneHint: k('phoneHint'),
            sendCode: k('sendCode'),
            otp: k('otp'),
            otpSent: k('otpSent'),
            verify: k('verify'),
            changePhone: k('changePhone'),
            usePassword: k('usePassword'),
            useSms: k('useSms'),
            login: k('login'),
            password: k('password'),
            continue: k('continue'),
            codeTitle: k('codeTitle'),
            codeHintSms: k('codeHintSms'),
            codeHintTotp: k('codeHintTotp'),
            code: k('code'),
            startOver: k('startOver'),
          }}
        />
      </section>
    </main>
  );
}
