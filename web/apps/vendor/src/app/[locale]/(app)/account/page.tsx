import type { Metadata } from 'next';
import { Field } from '@/components/Field';
import { Form } from '@/components/Form';
import { PasswordFields } from '@/components/PasswordFields';
import { Card, Ltr, PageHeader } from '@/components/ui';
import { saveName, savePassword, signOutEverywhere } from '@/lib/actions';
import { currentUser } from '@/lib/api';
import { routeT } from '@/lib/locale';

export const metadata: Metadata = { title: 'Account' };

/** My name, password, and signing out on every device. */
export default async function AccountPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const me = await currentUser(locale);
  const hidden = <input type="hidden" name="locale" value={locale} />;
  return (
    <main id="main" className="mx-auto grid max-w-2xl gap-6 px-4 py-6">
      <PageHeader title={t('vendor.account.title')} />
      <Card title={t('vendor.account.profile')}>
        <p className="text-sm">
          {t('vendor.field.phone')}: <Ltr>{me.phone}</Ltr>
        </p>
        <Form action={saveName} submit={t('vendor.form.save')} testId="name-form">
          {hidden}
          <Field label={t('vendor.field.name')} name="name" max={120} defaultValue={me.name} autoComplete="name" />
        </Form>
      </Card>
      <Card title={me.has_password ? t('vendor.account.changePassword') : t('vendor.account.setPassword')}>
        {me.has_password ? <p className="text-sm text-text-muted-strong">{t('vendor.account.changePasswordHint')}</p> : null}
        <Form action={savePassword} submit={me.has_password ? t('vendor.account.changePassword') : t('vendor.account.setPassword')} testId="password-form" resetOnSuccess>
          {hidden}
          <PasswordFields t={t} hasPassword={me.has_password} />
        </Form>
      </Card>
      <Card title={t('vendor.account.signOutAll')}>
        <p className="text-sm text-text-muted-strong">{t('vendor.account.signOutAllHint')}</p>
        <Form action={signOutEverywhere} submit={t('vendor.account.signOutAll')} tone="danger" testId="sign-out-all">
          {hidden}
        </Form>
      </Card>
    </main>
  );
}
