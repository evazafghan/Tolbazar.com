import type { Translator } from '@tolbazar/i18n';
import { Field } from './Field';

/** New password twice; the current one too when changing it (the API requires it then, and refuses it otherwise). */
export function PasswordFields({ t, hasPassword }: { t: Translator; hasPassword: boolean }) {
  return (
    <div className="grid gap-4">
      {hasPassword ? (
        <Field label={t('vendor.field.current_password')} name="current_password" type="password" required autoComplete="current-password" ltr max={200} />
      ) : null}
      <Field
        label={t('vendor.field.password')}
        name="password"
        type="password"
        required
        autoComplete="new-password"
        ltr
        max={200}
        hint={t('vendor.field.password_hint')}
      />
      <Field label={t('vendor.field.password_confirmation')} name="password_confirmation" type="password" required autoComplete="new-password" ltr max={200} />
    </div>
  );
}
