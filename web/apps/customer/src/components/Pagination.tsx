import type { Translator } from '@tolbazar/i18n';
import Link from 'next/link';

export function Pagination({ page, total, perPage, hrefFor, t }: { page: number; total: number; perPage: number; hrefFor: (p: number) => string; t: Translator }) {
  const pages = Math.max(1, Math.ceil(total / perPage));
  if (pages <= 1) return null;
  const link = 'inline-flex min-h-11 items-center rounded-md px-4 text-sm font-medium text-primary-dark hover:bg-primary-soft';
  return (
    <nav aria-label={t('common.pageOf', { page, pages })} className="flex items-center justify-center gap-2">
      {page > 1 ? (
        <Link href={hrefFor(page - 1)} rel="prev" className={link}>
          {t('common.previous')}
        </Link>
      ) : null}
      <span className="text-sm text-text-muted-strong">{t('common.pageOf', { page, pages })}</span>
      {page < pages ? (
        <Link href={hrefFor(page + 1)} rel="next" className={link}>
          {t('common.next')}
        </Link>
      ) : null}
    </nav>
  );
}
