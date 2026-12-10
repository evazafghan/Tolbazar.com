import type { Category as CategoryNode, ProductQuery, VerticalQuery } from '@tolbazar/api-client';
import { EmptyState, ErrorState, buttonClass } from '@tolbazar/ui';
import { SearchX } from 'lucide-react';
import type { Metadata } from 'next';
import { Pagination } from '@/components/Pagination';
import { ProductGrid } from '@/components/ProductGrid';
import { catalogApi } from '@/lib/api';
import { href, routeT } from '@/lib/locale';

type SP = Promise<Record<string, string | string[] | undefined>>;
const one = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v);
const SORTS = ['relevance', 'price_asc', 'price_desc', 'newest'] as const;
const PER_PAGE = 20;
const FUELS = ['petrol', 'diesel', 'hybrid', 'electric', 'lpg', 'cng'] as const;
const PROPERTY_TYPES = ['house', 'apartment', 'land', 'shop', 'office', 'other'] as const;
const pick = <T extends string>(list: readonly T[], v: string | undefined): T | undefined => list.find((x) => x === v);
const int = (v: string | undefined, min: number, max: number) => {
  const n = Number.parseInt(v ?? '', 10);
  return Number.isInteger(n) && n >= min && n <= max ? n : undefined;
};

function findCategory(nodes: CategoryNode[], slug: string | undefined): CategoryNode | undefined {
  for (const c of nodes) {
    if (c.slug === slug) return c;
    const hit = findCategory(c.children ?? [], slug);
    if (hit) return hit;
  }
  return undefined;
}

/** Real estate and vehicle filters (RATING_SYSTEM.md Part B), read from the query string. */
function verticalQuery(sp: Record<string, string | string[] | undefined>, vertical: string | undefined): VerticalQuery {
  if (vertical === 'vehicles') {
    const make = one(sp.make)?.trim().slice(0, 40);
    return {
      make: make && make.length >= 2 ? make : undefined,
      year_min: int(one(sp.year_min), 1950, 2100),
      year_max: int(one(sp.year_max), 1950, 2100),
      fuel: pick(FUELS, one(sp.fuel)),
      transmission: pick(['manual', 'automatic'] as const, one(sp.transmission)),
    };
  }
  if (vertical === 'real_estate') {
    return {
      purpose: pick(['sale', 'rent'] as const, one(sp.purpose)),
      property_type: pick(PROPERTY_TYPES, one(sp.property_type)),
      rooms_min: int(one(sp.rooms_min), 0, 100),
      area_min: int(one(sp.area_min), 1, 10_000_000),
    };
  }
  return {};
}

/** Reads the query string or the visitor's session, so it renders per request (API data is still cached). */
export const dynamic = 'force-dynamic';

export async function generateMetadata({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: SP }): Promise<Metadata> {
  const { t } = await routeT(params);
  const q = one((await searchParams).q);
  return { title: q ? t('search.resultsFor', { query: q }) : t('search.title'), robots: { index: false } };
}

/** Search results are rendered per request (query-dependent) from the API's search engine. */
export default async function Search({ params, searchParams }: { params: Promise<{ locale: string }>; searchParams: SP }) {
  const { locale, t } = await routeT(params);
  const sp = await searchParams;
  const sort = SORTS.find((s) => s === one(sp.sort)) ?? 'relevance';
  const query: ProductQuery = {
    q: one(sp.q)?.slice(0, 100) || undefined,
    category: one(sp.category)?.slice(0, 60) || undefined,
    in_stock: one(sp.in_stock) === '1' ? true : undefined,
    sort,
    page: Math.min(200, Math.max(1, Number.parseInt(one(sp.page) ?? '1', 10) || 1)),
    per_page: PER_PAGE,
  };
  const api = catalogApi(locale);
  const categories = await api.categories().catch(() => []);
  const vertical = findCategory(categories, query.category)?.vertical;
  const filters = verticalQuery(sp, vertical);
  Object.assign(query, filters);
  const result = await api.products(query).catch(() => null);
  const select = 'min-h-11 rounded-md border border-border bg-surface px-2 text-sm';

  return (
    <>
      <h1 className="text-xl font-bold">{query.q ? t('search.resultsFor', { query: query.q }) : t('search.title')}</h1>
      <form action={`/${locale}/search`} className="flex flex-wrap items-end gap-3 rounded-lg bg-surface p-3 shadow-card">
        {query.q ? <input type="hidden" name="q" value={query.q} /> : null}
        <label className="grid gap-1 text-sm">
          <span>{t('nav.categories')}</span>
          <select name="category" defaultValue={query.category ?? ''} className={select}>
            <option value="">{t('search.allCategories')}</option>
            {categories.map((c) => (
              <option key={c.slug} value={c.slug}>
                {c.name}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 text-sm">
          <span>{t('search.sort')}</span>
          <select name="sort" defaultValue={sort} className={select}>
            <option value="relevance">{t('search.sortRelevance')}</option>
            <option value="price_asc">{t('search.sortPriceAsc')}</option>
            <option value="price_desc">{t('search.sortPriceDesc')}</option>
            <option value="newest">{t('search.sortNewest')}</option>
          </select>
        </label>
        {vertical === 'vehicles' ? (
          <fieldset className="flex flex-wrap items-end gap-3" data-testid="vehicle-filters">
            <legend className="sr-only">{t('vertical.filters')}</legend>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.make')}</span>
              <input name="make" defaultValue={filters.make ?? ''} maxLength={40} className={`${select} w-32`} />
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.yearMin')}</span>
              <input name="year_min" type="number" inputMode="numeric" min={1950} max={2100} defaultValue={filters.year_min ?? ''} className={`${select} w-24`} />
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.yearMax')}</span>
              <input name="year_max" type="number" inputMode="numeric" min={1950} max={2100} defaultValue={filters.year_max ?? ''} className={`${select} w-24`} />
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.fuel')}</span>
              <select name="fuel" defaultValue={filters.fuel ?? ''} className={select}>
                <option value="">{t('vertical.any')}</option>
                {FUELS.map((f) => (
                  <option key={f} value={f}>
                    {t(`vertical.fuelValue.${f}`)}
                  </option>
                ))}
              </select>
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.transmission')}</span>
              <select name="transmission" defaultValue={filters.transmission ?? ''} className={select}>
                <option value="">{t('vertical.any')}</option>
                <option value="manual">{t('vertical.transmissionValue.manual')}</option>
                <option value="automatic">{t('vertical.transmissionValue.automatic')}</option>
              </select>
            </label>
          </fieldset>
        ) : vertical === 'real_estate' ? (
          <fieldset className="flex flex-wrap items-end gap-3" data-testid="property-filters">
            <legend className="sr-only">{t('vertical.filters')}</legend>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.purpose')}</span>
              <select name="purpose" defaultValue={filters.purpose ?? ''} className={select}>
                <option value="">{t('vertical.any')}</option>
                <option value="sale">{t('vertical.purposeValue.sale')}</option>
                <option value="rent">{t('vertical.purposeValue.rent')}</option>
              </select>
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.propertyType')}</span>
              <select name="property_type" defaultValue={filters.property_type ?? ''} className={select}>
                <option value="">{t('vertical.any')}</option>
                {PROPERTY_TYPES.map((p) => (
                  <option key={p} value={p}>
                    {t(`vertical.propertyTypeValue.${p}`)}
                  </option>
                ))}
              </select>
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.roomsMin')}</span>
              <input name="rooms_min" type="number" inputMode="numeric" min={0} max={100} defaultValue={filters.rooms_min ?? ''} className={`${select} w-24`} />
            </label>
            <label className="grid gap-1 text-sm">
              <span>{t('vertical.areaMin')}</span>
              <input name="area_min" type="number" inputMode="numeric" min={1} defaultValue={filters.area_min ?? ''} className={`${select} w-28`} />
            </label>
          </fieldset>
        ) : null}
        <label className="flex min-h-11 items-center gap-2 text-sm">
          <input type="checkbox" name="in_stock" value="1" defaultChecked={query.in_stock} className="size-5 accent-primary-dark" />
          {t('search.inStockOnly')}
        </label>
        <button type="submit" className={buttonClass('secondary', 'sm')}>
          {t('search.apply')}
        </button>
      </form>

      {!result ? (
        <ErrorState title={t('error.title')} hint={t('error.generic')} />
      ) : result.data.length === 0 ? (
        <EmptyState icon={<SearchX aria-hidden="true" className="size-8" />} title={t('search.noResults')} hint={t('search.noResultsHint')} />
      ) : (
        <>
          <p className="text-sm text-text-muted-strong" aria-live="polite">
            {t('search.results', { count: result.meta.total })}
          </p>
          <ProductGrid listings={result.data} locale={locale} t={t} eager={2} />
          <Pagination
            page={result.meta.page}
            total={result.meta.total}
            perPage={result.meta.per_page}
            t={t}
            hrefFor={(page) =>
              href.search(locale, { ...filters, q: query.q, category: query.category, sort: sort === 'relevance' ? undefined : sort, in_stock: query.in_stock ? 1 : undefined, page })
            }
          />
        </>
      )}
    </>
  );
}
