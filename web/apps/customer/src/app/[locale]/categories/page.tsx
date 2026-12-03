import { CategoryIcon, ErrorState } from '@tolbazar/ui';
import type { Metadata } from 'next';
import Link from 'next/link';
import { catalogApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';
import { alternates } from '@/lib/seo';

export const revalidate = 300;

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale, t } = await routeT(params);
  return { title: t('nav.categories'), alternates: alternates(locale, '/categories') };
}

export default async function Categories({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const categories = await catalogApi(locale).categories().catch(() => null);
  return (
    <>
      <h1 className="text-xl font-bold">{t('nav.categories')}</h1>
      {categories ? (
        <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
          {categories.map((c) => (
            <li key={c.slug}>
              <Link href={href.category(locale, c.slug)} className="flex min-h-11 items-center gap-3 rounded-lg bg-surface p-3 shadow-card hover:bg-primary-soft">
                <span className="grid size-11 shrink-0 place-items-center rounded-pill bg-primary-soft text-primary-dark">
                  <CategoryIcon name={c.icon} />
                </span>
                <span className="font-medium">{c.name}</span>
              </Link>
              {c.children.length ? (
                <ul className="ms-14 mt-1 grid gap-1">
                  {c.children.map((ch) => (
                    <li key={ch.slug}>
                      <Link href={href.category(locale, ch.slug)} className="inline-flex min-h-11 items-center text-sm text-primary-dark hover:underline">
                        {ch.name}
                      </Link>
                    </li>
                  ))}
                </ul>
              ) : null}
            </li>
          ))}
        </ul>
      ) : (
        <ErrorState title={t('error.title')} hint={t('error.generic')} />
      )}
    </>
  );
}
