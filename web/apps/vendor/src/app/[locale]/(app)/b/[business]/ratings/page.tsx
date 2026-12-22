import { Star } from 'lucide-react';
import type { Metadata } from 'next';
import { Form } from '@/components/Form';
import { Card, Empty, Hidden, NextPage, PageHeader, Status, inputClass, linkButton } from '@/components/ui';
import { currentBusiness, load, UUID } from '@/lib/api';
import { dateTime, num } from '@/lib/format';
import { href, label, pickText, query, routeT } from '@/lib/locale';
import { can } from '@/lib/roles';
import { respondToRating } from '@/lib/team-actions';

export const metadata: Metadata = { title: 'Ratings' };

/**
 * Customers' 1–5 ratings of the business's stores, with the store's one public reply (RATING_SYSTEM.md). Feedback
 * only: nothing here touches Stars, the loyalty points (CLAUDE.md rule 6).
 */
export default async function Ratings({
  params,
  searchParams,
}: {
  params: Promise<{ locale: string; business: string }>;
  searchParams: Promise<{ store?: string; cursor?: string }>;
}) {
  const { locale, t } = await routeT(params);
  const b = await currentBusiness(locale, (await params).business);
  const sp = await searchParams;
  const store = typeof sp.store === 'string' && UUID.test(sp.store) ? sp.store : undefined;
  const cursor = typeof sp.cursor === 'string' && UUID.test(sp.cursor) ? sp.cursor : undefined;
  const [page, stores] = await load(locale, (api) => Promise.all([api.ratings(b.uuid, { store, cursor }), api.stores(b.uuid)]));
  const respond = can(b.my_role, 'ratings.respond');
  const next = page.meta.next_cursor ? `${href.ratings(locale, b.uuid)}${query({ store, cursor: page.meta.next_cursor })}` : null;

  return (
    <>
      <PageHeader title={t('vendor.rating.title')} />
      <p className="max-w-prose text-sm text-text-muted-strong">{t('vendor.rating.intro')}</p>

      {stores.length > 1 ? (
        <Card>
          <form method="get" className="flex flex-wrap items-end gap-3" role="search">
            <label className="grid gap-1 text-sm font-medium">
              {t('vendor.order.store')}
              <select name="store" defaultValue={store ?? ''} className={inputClass}>
                <option value="">{t('vendor.order.allStores')}</option>
                {stores.map((s) => (
                  <option key={s.uuid} value={s.uuid}>
                    {pickText(s.name, locale) ?? s.slug}
                  </option>
                ))}
              </select>
            </label>
            <button type="submit" className={linkButton}>
              {t('vendor.order.filter')}
            </button>
          </form>
        </Card>
      ) : null}

      <Card>
        {page.data.length ? (
          <ul className="grid gap-3">
            {page.data.map((r) => (
              <li key={r.uuid} className="grid gap-2 rounded-md border border-border p-3" data-testid="rating-row">
                <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                  <span className="inline-flex items-center gap-1 font-bold" data-testid="rating-overall">
                    <Star aria-hidden="true" className="size-4 fill-primary text-primary-dark" />
                    {t('vendor.rating.overall', { score: num(r.overall, locale) })}
                  </span>
                  {r.subject.store ? <span dir="auto">{r.subject.store.name ?? r.subject.store.slug}</span> : null}
                  {r.rater.name ? <span dir="auto">{t('vendor.rating.by', { name: r.rater.name })}</span> : null}
                  <span className="text-text-muted-strong">
                    {dateTime(r.created_at, locale)} {r.edited ? t('vendor.rating.edited') : null}
                  </span>
                  <Status t={t} value={r.status} prefix="vendor.ratingStatus" />
                  {r.context.type === 'vendor_order' ? (
                    <a href={href.order(locale, b.uuid, r.context.uuid)} className="text-primary-dark underline">
                      {t('vendor.rating.order')}
                    </a>
                  ) : null}
                </div>
                {Object.keys(r.scores).length ? (
                  <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-text-muted-strong">
                    {Object.entries(r.scores).map(([code, score]) => (
                      <li key={code}>
                        {label(t, 'vendor.ratingCategory', code)}: {num(score, locale)}/{num(5, locale)}
                      </li>
                    ))}
                  </ul>
                ) : null}
                {r.comment ? (
                  <p className="max-w-prose text-sm" dir="auto">
                    {r.comment}
                  </p>
                ) : null}
                {r.response ? (
                  <div className="grid gap-1 border-s-4 border-primary ps-3 text-sm" data-testid="rating-reply">
                    <span className="font-medium">{t('vendor.rating.yourReply')}</span>
                    <p dir="auto">{r.response.body}</p>
                    <span className="text-xs text-text-muted-strong">{dateTime(r.response.created_at, locale)}</span>
                  </div>
                ) : respond && r.status === 'published' ? (
                  <Form action={respondToRating} submit={t('vendor.rating.send')} testId="rating-reply-form" className="grid max-w-xl gap-2">
                    <Hidden values={{ locale, business: b.uuid, rating: r.uuid }} />
                    <label className="grid gap-1 text-sm font-medium">
                      {t('vendor.rating.reply')}
                      <textarea name="body" required maxLength={1000} rows={3} dir="auto" className={`${inputClass} w-full py-2 aria-[invalid=true]:border-danger`} />
                      <span className="text-xs font-normal text-text-muted-strong">{t('vendor.rating.replyHint')}</span>
                    </label>
                  </Form>
                ) : null}
              </li>
            ))}
          </ul>
        ) : (
          <Empty text={store ? t('vendor.rating.noneFound') : t('vendor.rating.none')} />
        )}
        <NextPage href={next} t={t} />
      </Card>
    </>
  );
}
