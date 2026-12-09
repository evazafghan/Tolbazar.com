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
  return (
    <main id="main" className="mx-auto grid min-h-dvh max-w-md content-center gap-6 px-4 py-8">
      <div className="flex items-center justify-between gap-2">
        <Wordmark className="text-primary-dark" />
        <LanguageSwitcher locale={locale} label={t('lang.label')} names={{ ps: t('lang.ps'), fa: t('lang.fa'), en: t('lang.en') }} />
      </div>
      <section className="grid gap-4 rounded-lg bg-surface p-6 shadow-card">
        <div>
          <h1 className="text-2xl font-bold">{t('admin.signin.title')}</h1>
          <p className="text-sm text-text-muted-strong">{t('admin.signin.subtitle')}</p>
        </div>
        {expired ? (
          <p role="status" className="rounded-md bg-primary-soft p-3 text-sm">
            {t('admin.signin.expired')}
          </p>
        ) : null}
        <SignInForm
          locale={locale}
          initialStep={pending ? 'code' : 'password'}
          labels={{
            login: t('admin.signin.login'),
            password: t('admin.signin.password'),
            continue: t('admin.signin.continue'),
            codeTitle: t('admin.signin.codeTitle'),
            codeHint: t('admin.signin.codeHint'),
            code: t('admin.signin.code'),
            verify: t('admin.signin.verify'),
            startOver: t('admin.signin.startOver'),
          }}
        />
      </section>
    </main>
  );
}
