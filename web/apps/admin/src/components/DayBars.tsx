import type { Locale } from '@tolbazar/i18n';
import { day, money, num } from '@/lib/format';

export interface DayPoint {
  date: string;
  value: { amount: number; currency: string };
  orders: number;
}

/**
 * One series of daily goods sold: thin bars in the brand colour from a shared baseline, rounded data ends, a 2px gap
 * between bars, and a hover/focus tooltip per bar. The same numbers are in the table beside it for screen readers.
 */
export function DayBars({ points, locale, caption, ordersLabel, empty }: { points: DayPoint[]; locale: Locale; caption: string; ordersLabel: string; empty: string }) {
  if (!points.some((p) => p.value.amount > 0 || p.orders > 0)) return <p className="py-6 text-center text-sm text-text-muted-strong">{empty}</p>;
  const max = Math.max(1, ...points.map((p) => p.value.amount));
  return (
    <figure className="grid gap-2">
      <div className="flex h-40 items-end gap-0.5 border-b border-border" aria-hidden="true" dir="ltr">
        {points.map((p) => {
          const pct = Math.round((p.value.amount / max) * 100);
          return (
            <div key={p.date} className="group relative flex h-full flex-1 items-end" tabIndex={-1}>
              <div className="w-full rounded-t-sm bg-primary group-hover:bg-primary-dark" style={{ height: `${Math.max(pct, p.value.amount > 0 ? 2 : 0)}%` }} />
              <div className="pointer-events-none absolute bottom-full start-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-surface px-2 py-1 text-xs text-text shadow-raised group-hover:block">
                <span className="block font-medium">{day(p.date, locale)}</span>
                <span className="block">{money(p.value, locale)}</span>
                <span className="block text-text-muted-strong">
                  {ordersLabel}: {num(p.orders, locale)}
                </span>
              </div>
            </div>
          );
        })}
      </div>
      <div className="flex justify-between text-xs text-text-muted-strong" aria-hidden="true" dir="ltr">
        <span>{points[0] ? day(points[0].date, locale) : ''}</span>
        <span>{points.at(-1) ? day(points.at(-1)!.date, locale) : ''}</span>
      </div>
      <figcaption className="sr-only">{caption}</figcaption>
      <table className="sr-only">
        <tbody>
          {points.map((p) => (
            <tr key={p.date}>
              <th scope="row">{day(p.date, locale)}</th>
              <td>{money(p.value, locale)}</td>
              <td>{num(p.orders, locale)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </figure>
  );
}
