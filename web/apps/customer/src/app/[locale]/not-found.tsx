import { createTranslator, isLocale } from '@tolbazar/i18n';
import { EmptyState, buttonClass } from '@tolbazar/ui';
import Link from 'next/link';
import { locale as rootLocale } from 'next/root-params';

export default async function NotFound() {
  const raw = await rootLocale();
  const locale = isLocale(raw) ? raw : 'ps';
  const t = createTranslator(locale);
  return (
    <EmptyState
      title={t('error.notFound')}
      action={
        <Link href={`/${locale}`} className={buttonClass('primary')}>
          {t('nav.home')}
        </Link>
      }
    />
  );
}
