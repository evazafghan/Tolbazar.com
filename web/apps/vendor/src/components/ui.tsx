import type { Locale, Translator } from '@tolbazar/i18n';
import { StatusBadge } from '@tolbazar/ui';
import type { ReactNode } from 'react';
import { label } from '@/lib/locale';

export function PageHeader({ title, children }: { title: ReactNode; children?: ReactNode }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-3">
      <h1 className="text-2xl font-bold">{title}</h1>
      {children}
    </div>
  );
}

export function Card({ title, children, className = '' }: { title?: string; children: ReactNode; className?: string }) {
  return (
    <section className={`grid min-w-0 gap-3 rounded-lg bg-surface p-4 shadow-card ${className}`}>
      {title ? <h2 className="text-lg font-bold">{title}</h2> : null}
      {children}
    </section>
  );
}

const TONES: Record<string, 'success' | 'pending' | 'danger' | 'info' | 'neutral'> = {
  approved: 'success', active: 'success', paid: 'success', completed: 'success', published: 'success', resolved: 'success',
  matched: 'success', live: 'success', won: 'success', delivered: 'success', resolved_buyer: 'info', resolved_seller: 'info',
  pending_review: 'pending', pending: 'pending', requested: 'pending', invited: 'pending', open: 'pending', pending_moderation: 'pending',
  offering: 'pending', scheduled: 'info', draft: 'neutral', retired: 'neutral', ended: 'neutral', archived: 'neutral', hidden: 'neutral',
  unsold: 'neutral', rejected: 'danger', suspended: 'danger', cancelled: 'danger', removed: 'danger', banned: 'danger', disputed: 'danger',
  pending_deletion: 'danger', placed: 'pending', return_requested: 'pending', processing: 'pending', accepted: 'info',
  preparing: 'info', ready: 'info', ready_for_pickup: 'info', out_for_delivery: 'info', assigned: 'info', picked_up: 'info',
  failed: 'danger', inactive: 'neutral', returned: 'neutral', refunded: 'neutral',
};

export function Status({ t, value, prefix = 'vendor.status' }: { t: Translator; value: string | null | undefined; prefix?: string }) {
  if (!value) return <>—</>;
  return <StatusBadge tone={TONES[value] ?? 'neutral'}>{label(t, prefix, value)}</StatusBadge>;
}

/** Wide tables scroll inside their card; the page itself never scrolls sideways. */
export function Table({ head, children, caption }: { head: ReactNode[]; children: ReactNode; caption?: string }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-max border-collapse text-sm">
        {caption ? <caption className="sr-only">{caption}</caption> : null}
        <thead>
          <tr className="border-b border-border text-start text-text-muted-strong">
            {head.map((h, i) => (
              <th key={i} scope="col" className="px-2 py-2 text-start font-medium">
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}

export const td = 'px-2 py-2 align-top border-b border-border';
export const inputClass = 'min-h-11 rounded-md border border-border bg-surface px-3 text-sm focus:outline-2 focus:outline-primary';

/** Numbers, phones and IDs keep LTR direction inside RTL text. */
export function Ltr({ children }: { children: ReactNode }) {
  return (
    <bdi dir="ltr" className="whitespace-nowrap">
      {children}
    </bdi>
  );
}

export function NextPage({ href, t }: { href: string | null; t: Translator }) {
  if (!href) return null;
  return (
    <a href={href} className="inline-flex min-h-11 items-center self-start rounded-md px-3 text-sm font-medium text-primary-dark underline">
      {t('common.next')}
    </a>
  );
}

export function Empty({ text }: { text: string }) {
  return <p className="py-6 text-center text-sm text-text-muted-strong">{text}</p>;
}

export type { Locale };

/** Hidden inputs that tell an action which locale and records it works on. */
export function Hidden({ values }: { values: Record<string, string> }) {
  return (
    <>
      {Object.entries(values).map(([k, v]) => (
        <input key={k} type="hidden" name={k} value={v} />
      ))}
    </>
  );
}

/** Link styled as a secondary button. */
export const linkButton =
  'inline-flex min-h-11 items-center justify-center rounded-md border border-border bg-surface px-4 text-sm font-medium text-text hover:bg-background';
