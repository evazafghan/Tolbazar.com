/**
 * Older admin areas (ADMIN_DASHBOARD.md §2.3): review and approval queues built on the existing module endpoints.
 * One registry drives the list, its filters and its actions. A server action only runs an action named here, on the
 * path written here, so a browser can never make this server call an arbitrary API path.
 */
import type { WorkQueueKey } from '@tolbazar/api-client';

export type ColumnKind = 'text' | 'money' | 'date' | 'status' | 'number' | 'bps' | 'translatable' | 'mono';
export interface Column {
  /** admin.col.* */
  label: string;
  /** Dotted path into the row, e.g. `user.phone`. */
  path: string;
  kind?: ColumnKind;
  /** Status labels come from this prefix (default admin.status). */
  labels?: string;
}
export type FieldName = 'reason' | 'note' | 'notes' | 'reference' | 'resolution' | 'driver';
export interface Action {
  key: string;
  /** admin.action.* */
  label: string;
  /** API path; `{id}` is the row uuid. */
  path: string;
  field?: FieldName;
  required?: boolean;
  /** Fixed body values, e.g. a dispute outcome. */
  extra?: Record<string, string>;
  /** Money endpoints take an Idempotency-Key. */
  idempotent?: boolean;
  /** Shown only for rows in these states (read at `statusPath`). */
  when?: readonly string[];
  /** Needs this permission on top of the area's own. */
  permission?: string;
  tone?: 'primary' | 'secondary' | 'danger';
}
export interface Filter {
  key: string;
  /** admin.status.* */
  label: string;
  query: Record<string, string>;
}
export interface Area {
  key: string;
  /** admin.area.* */
  title: string;
  permission: string;
  list: string;
  filters: readonly Filter[];
  columns: readonly Column[];
  actions: readonly Action[];
  statusPath?: string;
  /** Pages with a cursor (meta.next_cursor). */
  paged?: boolean;
  /** Dashboard queues that open this area (and the filter to open with). */
  queues?: Partial<Record<WorkQueueKey, string>>;
  group: 'review' | 'money' | 'stars';
}

const status = (...values: string[]): Filter[] => values.map((v) => ({ key: v, label: v, query: { status: v } }));
const reason = { field: 'reason', required: true } as const;

export const AREAS: readonly Area[] = [
  {
    key: 'businesses',
    title: 'businesses',
    group: 'review',
    permission: 'businesses.review',
    list: '/admin/businesses',
    paged: true,
    filters: status('pending_review', 'approved', 'suspended', 'rejected'),
    queues: { businesses: 'pending_review' },
    columns: [
      { label: 'name', path: 'display_name', kind: 'translatable' },
      { label: 'legalName', path: 'legal_name' },
      { label: 'province', path: 'province.name' },
      { label: 'phone', path: 'phone', kind: 'mono' },
      { label: 'submitted', path: 'submitted_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/businesses/{id}/approve', when: ['pending_review'] },
      { key: 'reject', label: 'reject', path: '/admin/businesses/{id}/reject', ...reason, when: ['pending_review'], tone: 'danger' },
      { key: 'suspend', label: 'suspend', path: '/admin/businesses/{id}/suspend', ...reason, when: ['approved'], tone: 'danger' },
      { key: 'reinstate', label: 'reinstate', path: '/admin/businesses/{id}/reinstate', field: 'reason', when: ['suspended'] },
    ],
  },
  {
    key: 'products',
    title: 'products',
    group: 'review',
    permission: 'products.review',
    list: '/admin/products',
    paged: true,
    filters: status('pending_review', 'approved', 'rejected'),
    queues: { products: 'pending_review' },
    columns: [
      { label: 'name', path: 'name' },
      { label: 'brand', path: 'brand' },
      { label: 'category', path: 'category.name' },
      { label: 'submitted', path: 'submitted_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/products/{id}/approve', when: ['pending_review'] },
      { key: 'reject', label: 'reject', path: '/admin/products/{id}/reject', ...reason, when: ['pending_review'], tone: 'danger' },
    ],
  },
  {
    key: 'drivers',
    title: 'drivers',
    group: 'review',
    permission: 'drivers.review',
    list: '/admin/drivers',
    paged: true,
    filters: status('pending', 'approved', 'suspended', 'rejected'),
    queues: { drivers: 'pending' },
    columns: [
      { label: 'name', path: 'user.name' },
      { label: 'phone', path: 'user.phone', kind: 'mono' },
      { label: 'vehicle', path: 'vehicle_type' },
      { label: 'plate', path: 'plate_number', kind: 'mono' },
      { label: 'province', path: 'province.name' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/drivers/{id}/approve', field: 'note', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/drivers/{id}/reject', field: 'note', required: true, when: ['pending'], tone: 'danger' },
      { key: 'suspend', label: 'suspend', path: '/admin/drivers/{id}/suspend', field: 'note', required: true, when: ['approved'], tone: 'danger' },
      { key: 'reinstate', label: 'reinstate', path: '/admin/drivers/{id}/reinstate', field: 'note', when: ['suspended'] },
    ],
  },
  {
    key: 'delivery',
    title: 'delivery',
    group: 'review',
    permission: 'delivery.dispatch',
    list: '/admin/delivery-jobs',
    filters: [
      { key: 'escalated', label: 'escalated', query: { escalated: '1' } },
      { key: 'offering', label: 'offering', query: {} },
    ],
    queues: { delivery_escalated: 'escalated' },
    columns: [
      { label: 'order', path: 'vendor_order.number', kind: 'mono' },
      { label: 'store', path: 'store.name', kind: 'translatable' },
      { label: 'dropoff', path: 'dropoff.province.name' },
      { label: 'cash', path: 'cash_to_collect', kind: 'money' },
      { label: 'fee', path: 'fee', kind: 'money' },
      { label: 'wave', path: 'wave', kind: 'number' },
      { label: 'created', path: 'created_at', kind: 'date' },
    ],
    actions: [{ key: 'assign', label: 'assign', path: '/admin/delivery-jobs/{id}/assign', field: 'driver', required: true }],
  },
  {
    key: 'auctions',
    title: 'auctions',
    group: 'review',
    permission: 'auctions.moderate',
    list: '/admin/auctions',
    filters: status('pending_review', 'scheduled', 'live', 'won', 'unsold', 'cancelled', 'rejected'),
    queues: { auctions: 'pending_review' },
    columns: [
      { label: 'number', path: 'number', kind: 'mono' },
      { label: 'title', path: 'title' },
      { label: 'seller', path: 'seller.display_name' },
      { label: 'category', path: 'category.name' },
      { label: 'price', path: 'starting_price', kind: 'money' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/auctions/{id}/approve', when: ['pending_review'] },
      { key: 'reject', label: 'reject', path: '/admin/auctions/{id}/reject', ...reason, when: ['pending_review'], tone: 'danger' },
      { key: 'cancel', label: 'cancel', path: '/admin/auctions/{id}/cancel', ...reason, when: ['scheduled', 'live'], tone: 'danger' },
    ],
  },
  {
    key: 'disputes',
    title: 'disputes',
    group: 'review',
    permission: 'auctions.moderate',
    list: '/admin/auction-disputes',
    filters: status('open', 'resolved_buyer', 'resolved_seller'),
    queues: { auction_disputes: 'open' },
    statusPath: 'dispute.status',
    columns: [
      { label: 'number', path: 'auction.number', kind: 'mono' },
      { label: 'title', path: 'auction.title' },
      { label: 'price', path: 'price', kind: 'money' },
      { label: 'reason', path: 'dispute.description' },
      { label: 'buyer', path: 'buyer.name' },
      { label: 'seller', path: 'seller.name' },
      { label: 'status', path: 'dispute.status', kind: 'status' },
    ],
    actions: [
      { key: 'buyer', label: 'resolveBuyer', path: '/admin/auction-disputes/{id}/resolve', field: 'resolution', required: true, extra: { outcome: 'buyer' }, when: ['open'] },
      { key: 'seller', label: 'resolveSeller', path: '/admin/auction-disputes/{id}/resolve', field: 'resolution', required: true, extra: { outcome: 'seller' }, when: ['open'] },
    ],
  },
  {
    key: 'ratings',
    title: 'ratings',
    group: 'review',
    permission: 'ratings.moderate',
    list: '/admin/ratings',
    paged: true,
    filters: [
      { key: 'pending_moderation', label: 'pending_moderation', query: { status: 'pending_moderation' } },
      { key: 'reported', label: 'reported', query: { reported: '1' } },
      ...status('published', 'hidden', 'removed'),
    ],
    queues: { ratings_held: 'pending_moderation', rating_reports: 'reported' },
    columns: [
      { label: 'rating', path: 'overall', kind: 'number' },
      { label: 'comment', path: 'comment' },
      { label: 'subject', path: 'subject.store.name' },
      { label: 'rater', path: 'rater.name' },
      { label: 'reports', path: 'open_reports', kind: 'number' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'publish', label: 'publish', path: '/admin/ratings/{id}/publish', ...reason, when: ['pending_moderation', 'hidden'] },
      { key: 'hide', label: 'hide', path: '/admin/ratings/{id}/hide', ...reason, when: ['published', 'pending_moderation'], tone: 'danger' },
      { key: 'remove', label: 'remove', path: '/admin/ratings/{id}/remove', ...reason, when: ['published', 'pending_moderation', 'hidden'], tone: 'danger' },
      { key: 'restore', label: 'restore', path: '/admin/ratings/{id}/restore', ...reason, when: ['removed'] },
      { key: 'reports-resolve', label: 'reportsResolve', path: '/admin/ratings/{id}/reports/resolve', field: 'reason', when: ['published', 'pending_moderation', 'hidden'] },
      { key: 'reports-dismiss', label: 'reportsDismiss', path: '/admin/ratings/{id}/reports/dismiss', field: 'reason', when: ['published', 'pending_moderation', 'hidden'] },
    ],
  },
  {
    key: 'refunds',
    title: 'refunds',
    group: 'money',
    permission: 'refunds.approve',
    list: '/admin/refunds',
    filters: status('requested', 'approved', 'completed', 'rejected'),
    queues: { refunds: 'requested' },
    columns: [
      { label: 'order', path: 'vendor_order.number', kind: 'mono' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'method', path: 'method' },
      { label: 'reason', path: 'reason' },
      { label: 'created', path: 'created_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/refunds/{id}/approve', idempotent: true, when: ['requested'] },
      { key: 'pay', label: 'pay', path: '/admin/refunds/{id}/pay', field: 'reference', idempotent: true, when: ['approved'] },
      { key: 'reject', label: 'reject', path: '/admin/refunds/{id}/reject', ...reason, when: ['requested'], tone: 'danger' },
    ],
  },
  {
    key: 'vendor-payouts',
    title: 'vendorPayouts',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/vendor-payouts',
    filters: status('requested', 'approved', 'paid', 'rejected'),
    queues: { vendor_payouts: 'requested' },
    columns: [
      { label: 'business', path: 'business.display_name', kind: 'translatable' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'note', path: 'note' },
      { label: 'created', path: 'created_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/finance/vendor-payouts/{id}/approve', idempotent: true, permission: 'finance.operate', when: ['requested'] },
      { key: 'pay', label: 'pay', path: '/admin/finance/vendor-payouts/{id}/pay', field: 'reference', idempotent: true, permission: 'finance.operate', when: ['approved'] },
      { key: 'reject', label: 'reject', path: '/admin/finance/vendor-payouts/{id}/reject', ...reason, permission: 'finance.operate', when: ['requested', 'approved'], tone: 'danger' },
    ],
  },
  {
    key: 'driver-payouts',
    title: 'driverPayouts',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/driver-payouts',
    filters: status('requested', 'paid', 'rejected'),
    queues: { driver_payouts: 'requested' },
    columns: [
      { label: 'driver', path: 'driver.name' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'method', path: 'method' },
      { label: 'created', path: 'created_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'pay', label: 'pay', path: '/admin/finance/driver-payouts/{id}/pay', field: 'reference', idempotent: true, permission: 'finance.operate', when: ['requested'] },
      { key: 'reject', label: 'reject', path: '/admin/finance/driver-payouts/{id}/reject', ...reason, permission: 'finance.operate', when: ['requested'], tone: 'danger' },
    ],
  },
  {
    key: 'commission-rules',
    title: 'commissionRules',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/commission-rules',
    filters: status('pending', 'active', 'rejected', 'retired'),
    queues: { commission_rules: 'pending' },
    columns: [
      { label: 'stream', path: 'stream' },
      { label: 'scope', path: 'scope' },
      { label: 'rate', path: 'rate_bps', kind: 'bps' },
      { label: 'validFrom', path: 'valid_from', kind: 'date' },
      { label: 'note', path: 'note' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/finance/commission-rules/{id}/approve', permission: 'finance.rules', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/finance/commission-rules/{id}/reject', ...reason, permission: 'finance.rules', when: ['pending'], tone: 'danger' },
      { key: 'retire', label: 'retire', path: '/admin/finance/commission-rules/{id}/retire', ...reason, permission: 'finance.rules', when: ['active'], tone: 'danger' },
    ],
  },
  {
    key: 'reconciliations',
    title: 'reconciliations',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/reconciliations',
    filters: status('open', 'resolved', 'matched'),
    queues: { finance_reconciliations: 'open' },
    columns: [
      { label: 'type', path: 'type' },
      { label: 'period', path: 'period', kind: 'mono' },
      { label: 'expected', path: 'expected', kind: 'money' },
      { label: 'actual', path: 'actual', kind: 'money' },
      { label: 'difference', path: 'difference', kind: 'money' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [{ key: 'resolve', label: 'resolve', path: '/admin/finance/reconciliations/{id}/resolve', field: 'notes', required: true, permission: 'finance.operate', when: ['open'] }],
  },
  {
    key: 'stars-rules',
    title: 'starsRules',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/rules',
    filters: status('pending', 'active', 'rejected', 'retired'),
    queues: { stars_approvals: 'pending' },
    columns: [
      { label: 'trigger', path: 'trigger' },
      { label: 'stars', path: 'stars_fixed', kind: 'number' },
      { label: 'validFrom', path: 'valid_from', kind: 'date' },
      { label: 'note', path: 'note' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/stars/rules/{id}/approve', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/stars/rules/{id}/reject', ...reason, when: ['pending'], tone: 'danger' },
      { key: 'retire', label: 'retire', path: '/admin/stars/rules/{id}/retire', ...reason, when: ['active'], tone: 'danger' },
    ],
  },
  {
    key: 'stars-rewards',
    title: 'starsRewards',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/rewards',
    filters: [],
    columns: [
      { label: 'name', path: 'name' },
      { label: 'cost', path: 'cost_stars', kind: 'number' },
      { label: 'value', path: 'value', kind: 'money' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/stars/rewards/{id}/approve', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/stars/rewards/{id}/reject', ...reason, when: ['pending'], tone: 'danger' },
      { key: 'retire', label: 'retire', path: '/admin/stars/rewards/{id}/retire', ...reason, when: ['active'], tone: 'danger' },
    ],
  },
  {
    key: 'stars-campaigns',
    title: 'starsCampaigns',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/campaigns',
    filters: [],
    columns: [
      { label: 'name', path: 'name' },
      { label: 'multiplier', path: 'multiplier_bps', kind: 'bps' },
      { label: 'starts', path: 'starts_at', kind: 'date' },
      { label: 'ends', path: 'ends_at', kind: 'date' },
      { label: 'budget', path: 'budget_stars', kind: 'number' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/stars/campaigns/{id}/approve', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/stars/campaigns/{id}/reject', ...reason, when: ['pending'], tone: 'danger' },
      { key: 'end', label: 'end', path: '/admin/stars/campaigns/{id}/end', ...reason, when: ['active'], tone: 'danger' },
    ],
  },
  {
    key: 'stars-adjustments',
    title: 'starsAdjustments',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/adjustments',
    filters: status('pending', 'approved', 'rejected'),
    columns: [
      { label: 'customer', path: 'customer', kind: 'mono' },
      { label: 'direction', path: 'direction' },
      { label: 'stars', path: 'stars', kind: 'number' },
      { label: 'reason', path: 'reason' },
      { label: 'created', path: 'created_at', kind: 'date' },
      { label: 'status', path: 'status', kind: 'status' },
    ],
    actions: [
      { key: 'approve', label: 'approve', path: '/admin/stars/adjustments/{id}/approve', field: 'note', when: ['pending'] },
      { key: 'reject', label: 'reject', path: '/admin/stars/adjustments/{id}/reject', field: 'note', required: true, when: ['pending'], tone: 'danger' },
    ],
  },
];

export function findArea(key: string): Area | undefined {
  return AREAS.find((a) => a.key === key);
}

export function findAction(area: string, action: string): { area: Area; action: Action } | undefined {
  const a = findArea(area);
  const act = a?.actions.find((x) => x.key === action);
  return a && act ? { area: a, action: act } : undefined;
}

/** Where a dashboard queue opens: its area and filter. */
export function queueTarget(queue: WorkQueueKey): { area: Area; filter: string } | undefined {
  for (const area of AREAS) {
    const filter = area.queues?.[queue];
    if (filter) return { area, filter };
  }
  return undefined;
}

/** Value at a dotted path (`user.phone`). */
export function at(row: unknown, path: string): unknown {
  let node = row;
  for (const part of path.split('.')) {
    if (node === null || typeof node !== 'object') return undefined;
    node = (node as Record<string, unknown>)[part];
  }
  return node;
}

/** API path for an action on one row; the id must look like a UUID (no path tricks). */
export function actionPath(action: Action, id: string): string {
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(id)) throw new Error('invalid id');
  return action.path.replace('{id}', id);
}

/** The list URL for a filter (first filter by default) and cursor. */
export function listUrl(area: Area, filterKey: string | undefined, cursor?: string): { url: string; filter: Filter | undefined } {
  const filter = area.filters.find((f) => f.key === filterKey) ?? area.filters[0];
  const sp = new URLSearchParams(filter?.query ?? {});
  if (cursor && area.paged) sp.set('cursor', cursor);
  const s = sp.toString();
  return { url: `${area.list}${s ? `?${s}` : ''}`, filter };
}
