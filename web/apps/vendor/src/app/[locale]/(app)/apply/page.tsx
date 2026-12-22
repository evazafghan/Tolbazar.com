import type { Metadata } from 'next';
import { BusinessFields } from '@/components/BusinessFields';
import { Note } from '@/components/Field';
import { Form } from '@/components/Form';
import { PasswordFields } from '@/components/PasswordFields';
import { Card, PageHeader } from '@/components/ui';
import { applyForBusiness, savePassword } from '@/lib/actions';
import { currentUser, load } from '@/lib/api';
import { routeT } from '@/lib/locale';

export const metadata: Metadata = { title: 'Apply' };

/**
 * Apply to sell (VENDOR_WEB.md §2.3). The applicant becomes the owner, and owners sign in with a password and a code,
 * so a password is set first (the API refuses to create the business otherwise: PASSWORD_REQUIRED).
 */
export default async function ApplyPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const me = await currentUser(locale);
  const provinces = me.has_password ? await load(locale, (api) => api.provinces()) : [];
  return (
    <main id="main" className="mx-auto grid max-w-2xl gap-6 px-4 py-6">
      <PageHeader title={t('vendor.apply.title')} />
      <p className="text-sm text-text-muted-strong">{t('vendor.apply.intro')}</p>
      {me.has_password ? (
        <Card>
          <Form action={applyForBusiness} submit={t('vendor.apply.submit')} testId="apply-form">
            <input type="hidden" name="locale" value={locale} />
            <BusinessFields t={t} provinces={provinces} />
          </Form>
        </Card>
      ) : (
        <Card title={t('vendor.apply.passwordFirst')}>
          <Note>{t('vendor.apply.passwordFirstHint')}</Note>
          <Form action={savePassword} submit={t('vendor.account.setPassword')} testId="password-form">
            <input type="hidden" name="locale" value={locale} />
            <PasswordFields t={t} hasPassword={false} />
          </Form>
        </Card>
      )}
    </main>
  );
}
