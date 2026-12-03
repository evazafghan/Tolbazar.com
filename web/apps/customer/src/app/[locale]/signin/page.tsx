import { pickMessages } from '@tolbazar/i18n';
import type { Metadata } from 'next';
import { SignInForm } from '@/components/SignInForm';
import { routeT, safeNext } from '@/lib/locale';

/** Reads the query string or the visitor's session, so it renders per request (API data is still cached). */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { t } = await routeT(params);
  return { title: t('auth.signIn'), robots: { index: false } };
}

export default async function SignInPage({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: Promise<{ next?: string }> }) {
  const { locale, t } = await routeT(params);
  const next = safeNext((await searchParams).next, locale);
  return (
    <section className="mx-auto grid w-full max-w-sm gap-4 rounded-lg bg-surface p-5 shadow-card">
      <h1 className="text-xl font-bold">{t('auth.signIn')}</h1>
      <SignInForm locale={locale} next={next} messages={pickMessages(locale, ['auth', 'error'])} />
    </section>
  );
}
