import { CategoryIcon, ErrorState, SectionHeader } from '@tolbazar/ui';
import type { Metadata } from 'next';
import Link from 'next/link';
import { AuctionGrid } from '@/components/AuctionCard';
import { ProductGrid } from '@/components/ProductGrid';
import { catalogApi } from '@/lib/api';
import { alternates } from '@/lib/seo';
import { href, routeT } from '@/lib/locale';

export const revalidate = 60;

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  return { alternates: alternates(locale, '') };
}

export default async function Home({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await routeT(params);
  const api = catalogApi(locale);
  const [categories, latest, cheapest, auctions] = await Promise.allSettled([
    api.categories(),
    api.products({ sort: 'newest', per_page: 10 }),
    api.products({ sort: 'price_asc', in_stock: true, per_page: 20 }),
    api.auctions({ status: 'live', sort: 'ending_soon' }),
  ]);
  const ending = auctions.status === 'fulfilled' ? auctions.value.data.slice(0, 4) : [];
  const deals = cheapest.status === 'fulfilled' ? cheapest.value.data.filter((l) => l.price.compare_at).slice(0, 5) : [];

  return (
    <>
      <section className="rounded-xl bg-primary-hero px-5 py-6 text-on-primary">
        <h1 className="text-2xl font-bold">{t('home.heroTitle')}</h1>
        <p className="mt-2 text-md">{t('home.heroSubtitle')}</p>
      </section>

      <section aria-labelledby="h-categories" className="grid gap-3">
        <SectionHeader id="h-categories" title={t('home.categories')} action={{ href: href.categories(locale), label: t('common.seeAll'), Link }} />
        {categories.status === 'fulfilled' ? (
          <ul className="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
            {categories.value.slice(0, 8).map((c) => (
              <li key={c.slug}>
                <Link href={href.category(locale, c.slug)} className="flex min-h-11 flex-col items-center gap-1 rounded-md p-1 text-center text-xs hover:bg-primary-soft">
                  <span className="grid size-12 place-items-center rounded-pill bg-primary-soft text-primary-dark">
                    <CategoryIcon name={c.icon} />
                  </span>
                  <span className="line-clamp-2">{c.name}</span>
                </Link>
              </li>
            ))}
          </ul>
        ) : (
          <ErrorState title={t('error.title')} hint={t('error.generic')} />
        )}
      </section>

      {deals.length > 0 ? (
        <section aria-labelledby="h-deals" className="grid gap-3">
          <SectionHeader id="h-deals" title={t('home.deals')} />
          <ProductGrid listings={deals} locale={locale} t={t} eager={2} />
        </section>
      ) : null}

      {ending.length > 0 ? (
        <section aria-labelledby="h-auctions" className="grid gap-3">
          <SectionHeader id="h-auctions" title={t('auctions.title')} action={{ href: href.auctions(locale), label: t('common.seeAll'), Link }} />
          <AuctionGrid auctions={ending} locale={locale} t={t} hrefFor={(a) => href.auction(locale, a.uuid)} />
        </section>
      ) : null}

      <section aria-labelledby="h-latest" className="grid gap-3">
        <SectionHeader id="h-latest" title={t('home.latest')} action={{ href: href.search(locale, { sort: 'newest' }), label: t('common.seeAll'), Link }} />
        {latest.status === 'fulfilled' ? (
          <ProductGrid listings={latest.value.data} locale={locale} t={t} eager={deals.length ? 0 : 2} />
        ) : (
          <ErrorState title={t('error.title')} hint={t('error.generic')} />
        )}
      </section>
    </>
  );
}
