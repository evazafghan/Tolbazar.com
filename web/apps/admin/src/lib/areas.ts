/**
 * Older admin areas (ADMIN_DASHBOARD.md §2.3): review and approval queues built on the existing module endpoints.
 * One registry drives the list, its filters and its actions. A server action only runs an action named here, on the
 * path written here, so a browser can never make this server call an arbitrary API path.
 */
import type { WorkQueueKey } from '@tolbazar/api-client';
import type { FormField } from './forms';

/** `active` shows a boolean as active/inactive; `list` joins an array (labels from `labels`); `lines` shows journal
 * lines; `wallet` links a customer uuid to their Stars wallet. */
export type ColumnKind = 'text' | 'money' | 'date' | 'status' | 'number' | 'bps' | 'translatable' | 'mono' | 'active' | 'list' | 'lines' | 'wallet';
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
  /** Several typed fields instead of one free-text field (e.g. a new category attribute). */
  form?: readonly FormField[];
  /** Fixed body values, e.g. a dispute outcome. */
  extra?: Record<string, string | boolean>;
  /** Where the id in `{id}` comes from (default the row uuid), e.g. `seller_profile.uuid`. */
  idPath?: string;
  /** Hidden when any of these row paths has a value (e.g. a journal entry that was already reversed). */
  hideIf?: readonly string[];
  method?: 'POST' | 'PATCH';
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
/** A create form above the list (ADMIN_DASHBOARD.md §2.3). */
export interface Create {
  /** admin.create.* */
  label: string;
  path: string;
  /** Needs this permission on top of the area's own. */
  permission?: string;
  idempotent?: boolean;
  fields: readonly FormField[];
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
  /** Pages with a cursor (meta.next_cursor), or by `before=<last uuid>` for lists of `pageSize` rows. */
  paged?: boolean;
  pageBy?: 'before';
  pageSize?: number;
  create?: Create;
  /** Rows link to a documents page. */
  detail?: 'business' | 'driver';
  /** Dashboard queues that open this area (and the filter to open with). */
  queues?: Partial<Record<WorkQueueKey, string>>;
  group: AreaGroup;
}
export type AreaGroup = 'review' | 'money' | 'stars' | 'setup';

const status = (...values: string[]): Filter[] => values.map((v) => ({ key: v, label: v, query: { status: v } }));
const reason = { field: 'reason', required: true } as const;

// Field helpers. Labels are admin.field.*; select labels admin.opt.*.
const f = {
  note: (required = true): FormField => ({ name: 'note', label: 'note', kind: 'textarea', required, max: 500, hint: required ? 'reason' : undefined }),
  money: (name: string, label: string, required = false): FormField => ({ name, label, kind: 'money', required }),
  int: (name: string, label: string, required = false, min?: number, maxValue?: number): FormField => ({ name, label, kind: 'int', required, min, maxValue }),
  percent: (name: string, label: string, required = false, maxValue = 10000, min = 0): FormField => ({ name, label, kind: 'percent', required, min, maxValue }),
  select: (name: string, label: string, options: readonly string[], required = true): FormField => ({
    name,
    label,
    kind: 'select',
    options,
    optionLabels: 'admin.opt',
    required,
  }),
  uuid: (name: string, label: string, required = true, hint?: string): FormField => ({ name, label, kind: 'uuid', required, hint }),
  when: (name: string, label: string, required = false): FormField => ({ name, label, kind: 'datetime', required, hint: 'kabulTime' }),
  name: (max = 120, required = true): FormField => ({ name: 'name', label: 'name', kind: 'translatable', required, max }),
};
const validity = [f.int('priority', 'priority', false, -1000, 1000), f.when('valid_from', 'validFrom'), f.when('valid_to', 'validTo')];
const id = { label: 'id', path: 'uuid', kind: 'mono' } as const;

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
    detail: 'business',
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
    detail: 'driver',
    columns: [
      { label: 'name', path: 'user.name' },
      { label: 'phone', path: 'user.phone', kind: 'mono' },
      { label: 'vehicle', path: 'vehicle_type' },
      { label: 'plate', path: 'plate_number', kind: 'mono' },
      { label: 'province', path: 'province.name' },
      { label: 'status', path: 'status', kind: 'status' },
      id,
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
    key: 'flagged-bids',
    title: 'flaggedBids',
    group: 'review',
    permission: 'auctions.moderate',
    list: '/admin/auction-bids/flagged',
    filters: [],
    statusPath: 'seller_profile.status',
    columns: [
      { label: 'number', path: 'auction.number', kind: 'mono' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'flags', path: 'flags', kind: 'list', labels: 'admin.flag' },
      { label: 'seller', path: 'seller_profile.display_name' },
      { label: 'bidder', path: 'bidder_uuid', kind: 'mono' },
      { label: 'placed', path: 'placed_at', kind: 'date' },
      { label: 'sellerStatus', path: 'seller_profile.status', kind: 'status' },
    ],
    actions: [
      {
        key: 'suspend-seller',
        label: 'suspendSeller',
        path: '/admin/auction-sellers/{id}/suspend',
        idPath: 'seller_profile.uuid',
        ...reason,
        when: ['active'],
        tone: 'danger',
      },
      { key: 'reinstate-seller', label: 'reinstateSeller', path: '/admin/auction-sellers/{id}/reinstate', idPath: 'seller_profile.uuid', when: ['suspended'] },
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
    create: {
      label: 'driverPayout',
      path: '/admin/finance/driver-payouts',
      permission: 'finance.operate',
      idempotent: true,
      fields: [
        f.uuid('driver_uuid', 'driverId', true, 'driverId'),
        f.money('amount', 'amount', true),
        f.select('method', 'method', ['cash', 'cod_offset']),
        f.note(false),
      ],
    },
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
    create: {
      label: 'commissionRule',
      path: '/admin/finance/commission-rules',
      permission: 'finance.rules',
      fields: [
        f.select('stream', 'stream', ['product', 'auction']),
        f.select('scope', 'scope', ['global', 'category', 'business']),
        f.uuid('scope_uuid', 'scopeId', false, 'scopeId'),
        f.percent('rate_bps', 'ratePercent', true),
        ...validity,
        f.note(),
      ],
    },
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
    key: 'journal',
    title: 'journal',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/journal',
    filters: [],
    pageBy: 'before',
    pageSize: 50,
    columns: [
      { label: 'posted', path: 'posted_at', kind: 'date' },
      { label: 'type', path: 'type', kind: 'status', labels: 'admin.entry' },
      { label: 'memo', path: 'memo' },
      { label: 'lines', path: 'lines', kind: 'lines' },
      { label: 'reverses', path: 'reverses', kind: 'mono' },
      { label: 'reversedBy', path: 'reversed_by', kind: 'mono' },
    ],
    actions: [
      {
        key: 'reverse',
        label: 'reverse',
        path: '/admin/finance/journal/{id}/reverse',
        ...reason,
        idempotent: true,
        permission: 'finance.operate',
        hideIf: ['reversed_by', 'reverses'],
        tone: 'danger',
      },
    ],
  },
  {
    key: 'cod-remittances',
    title: 'codRemittances',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/cod-remittances',
    filters: [],
    create: {
      label: 'codRemittance',
      path: '/admin/finance/cod-remittances',
      permission: 'finance.operate',
      idempotent: true,
      fields: [f.uuid('driver_uuid', 'driverId', true, 'driverId'), f.money('amount', 'amount', true), f.note(false)],
    },
    columns: [
      { label: 'driver', path: 'driver.name' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'note', path: 'note' },
      { label: 'entry', path: 'journal_entry', kind: 'mono' },
      { label: 'created', path: 'created_at', kind: 'date' },
    ],
    actions: [],
  },
  {
    key: 'seller-commission-payments',
    title: 'sellerCommissionPayments',
    group: 'money',
    permission: 'finance.view',
    list: '/admin/finance/seller-commission-payments',
    filters: [],
    create: {
      label: 'sellerCommissionPayment',
      path: '/admin/finance/seller-commission-payments',
      permission: 'finance.operate',
      idempotent: true,
      fields: [f.uuid('seller_uuid', 'sellerId', true, 'sellerId'), f.money('amount', 'amount', true), f.note(false)],
    },
    columns: [
      { label: 'seller', path: 'seller.name' },
      { label: 'amount', path: 'amount', kind: 'money' },
      { label: 'note', path: 'note' },
      { label: 'entry', path: 'journal_entry', kind: 'mono' },
      { label: 'created', path: 'created_at', kind: 'date' },
    ],
    actions: [],
  },
  {
    key: 'stars-rules',
    title: 'starsRules',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/rules',
    filters: status('pending', 'active', 'rejected', 'retired'),
    queues: { stars_approvals: 'pending' },
    create: {
      label: 'starsRule',
      path: '/admin/stars/rules',
      fields: [
        { ...f.select('trigger', 'trigger', ['registration', 'first_order', 'purchase_amount']), hint: 'starsTrigger' },
        f.int('stars_fixed', 'starsFixed', false, 1, 100000),
        f.money('per_amount', 'perAmount'),
        f.int('stars_per_amount', 'starsPerAmount', false, 1, 100000),
        f.money('min_amount', 'minAmount'),
        f.int('pending_days', 'pendingDays', false, 0, 365),
        f.int('expiry_days', 'expiryDays', false, 1, 3650),
        f.int('per_user_cap', 'perUserCap', false, 1),
        f.select('period', 'period', ['once', 'day', 'month', 'lifetime'], false),
        ...validity,
        f.note(),
      ],
    },
    columns: [
      { label: 'trigger', path: 'trigger', kind: 'status', labels: 'admin.opt' },
      { label: 'stars', path: 'stars_fixed', kind: 'number' },
      { label: 'validFrom', path: 'valid_from', kind: 'date' },
      { label: 'note', path: 'note' },
      { label: 'status', path: 'status', kind: 'status' },
      id,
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
    create: {
      label: 'starsReward',
      path: '/admin/stars/rewards',
      fields: [
        f.name(),
        { name: 'description', label: 'description', kind: 'translatable', max: 500 },
        f.int('cost_stars', 'costStars', true, 1, 10000000),
        f.money('value_amount', 'valueAmount', true),
        f.money('min_order_amount', 'minOrderAmount'),
        f.int('valid_days', 'validDays', true, 1, 365),
        f.int('stock', 'stock', false, 0),
        f.int('sort', 'sort', false, -1000, 1000),
      ],
    },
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
    create: {
      label: 'starsCampaign',
      path: '/admin/stars/campaigns',
      fields: [
        f.name(),
        { name: 'rules', label: 'ruleIds', kind: 'uuids', required: true, hint: 'ruleIds' },
        { ...f.percent('multiplier_bps', 'multiplierPercent', false, 100000, 10000), hint: 'multiplier' },
        f.int('bonus_stars', 'bonusStars', false, 0, 100000),
        f.when('starts_at', 'starts', true),
        f.when('ends_at', 'ends', true),
        f.int('budget_stars', 'budget', false, 1),
      ],
    },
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
    create: {
      label: 'starsAdjustment',
      path: '/admin/stars/adjustments',
      fields: [
        f.uuid('customer', 'customerId', true, 'customerId'),
        f.select('direction', 'direction', ['award', 'deduct']),
        f.int('stars', 'stars', true, 1, 1000000),
        { name: 'reason', label: 'reason', kind: 'textarea', required: true, max: 500, hint: 'reason' },
      ],
    },
    columns: [
      { label: 'customer', path: 'customer', kind: 'wallet' },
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
  {
    key: 'stars-reconciliation',
    title: 'starsReconciliation',
    group: 'stars',
    permission: 'stars.manage',
    list: '/admin/stars/reconciliation',
    filters: [],
    columns: [
      { label: 'customer', path: 'customer', kind: 'wallet' },
      { label: 'kind', path: 'kind', kind: 'status', labels: 'admin.opt' },
      { label: 'expected', path: 'expected', kind: 'number' },
      { label: 'actual', path: 'actual', kind: 'number' },
      { label: 'run', path: 'run_at', kind: 'date' },
    ],
    actions: [],
  },
  {
    key: 'delivery-fee-rules',
    title: 'deliveryFeeRules',
    group: 'setup',
    permission: 'delivery.rules',
    list: '/admin/delivery-fee-rules',
    filters: [],
    statusPath: 'is_active',
    create: {
      label: 'deliveryFeeRule',
      path: '/admin/delivery-fee-rules',
      fields: [
        f.uuid('zone', 'zoneId', false, 'zoneId'),
        f.money('base_amount', 'baseAmount', true),
        f.money('per_km_amount', 'perKmAmount', true),
        f.money('min_amount', 'minAmount'),
        f.money('max_amount', 'maxAmount'),
        f.percent('surge_bps', 'surgePercent', false, 50000),
        f.percent('platform_commission_bps', 'platformCommissionPercent', true),
        ...validity,
      ],
    },
    columns: [
      { label: 'zone', path: 'zone.name', kind: 'translatable' },
      { label: 'base', path: 'base', kind: 'money' },
      { label: 'perKm', path: 'per_km', kind: 'money' },
      { label: 'min', path: 'min', kind: 'money' },
      { label: 'max', path: 'max', kind: 'money' },
      { label: 'commission', path: 'platform_commission_bps', kind: 'bps' },
      { label: 'surge', path: 'surge_bps', kind: 'bps' },
      { label: 'validFrom', path: 'valid_from', kind: 'date' },
      { label: 'status', path: 'is_active', kind: 'active' },
    ],
    actions: [{ key: 'deactivate', label: 'deactivate', path: '/admin/delivery-fee-rules/{id}/deactivate', when: ['true'], tone: 'danger' }],
  },
  {
    key: 'delivery-zones',
    title: 'deliveryZones',
    group: 'setup',
    permission: 'delivery.rules',
    list: '/admin/delivery-zones',
    filters: [],
    statusPath: 'is_active',
    create: {
      label: 'deliveryZone',
      path: '/admin/delivery-zones',
      fields: [
        { name: 'province_code', label: 'provinceCode', kind: 'text', required: true, max: 10, pattern: /^AF-[A-Z]{3}$/, hint: 'provinceCode' },
        { ...f.name(), hint: 'allLanguages' },
        { name: 'area', label: 'area', kind: 'json', required: true, hint: 'geojson' },
        { name: 'is_active', label: 'active', kind: 'boolean', checked: true },
      ],
    },
    columns: [
      { label: 'name', path: 'name', kind: 'translatable' },
      { label: 'province', path: 'province.name' },
      { label: 'areaKm2', path: 'area_km2', kind: 'number' },
      { label: 'status', path: 'is_active', kind: 'active' },
      id,
    ],
    actions: [
      {
        key: 'deactivate',
        label: 'deactivate',
        path: '/admin/delivery-zones/{id}',
        method: 'PATCH',
        extra: { is_active: false },
        when: ['true'],
        tone: 'danger',
      },
      { key: 'activate', label: 'activate', path: '/admin/delivery-zones/{id}', method: 'PATCH', extra: { is_active: true }, when: ['false'] },
    ],
  },
  {
    key: 'categories',
    title: 'categories',
    group: 'setup',
    permission: 'categories.manage',
    list: '/admin/categories',
    filters: [],
    create: {
      label: 'category',
      path: '/admin/categories',
      fields: [
        f.uuid('parent_uuid', 'parentId', false, 'parentId'),
        { name: 'slug', label: 'slug', kind: 'text', required: true, max: 60, pattern: /^[a-z0-9]+(-[a-z0-9]+)*$/, hint: 'slug' },
        f.name(80),
        { name: 'description', label: 'description', kind: 'translatable', max: 1000 },
        { name: 'icon', label: 'icon', kind: 'text', max: 64, pattern: /^[a-z0-9-]+$/ },
        f.select('vertical', 'vertical', ['general', 'real_estate', 'vehicles', 'handicrafts', 'food', 'grocery'], false),
        f.int('sort', 'sort', false, 0, 100000),
        f.percent('commission_bps_default', 'defaultCommissionPercent'),
        { name: 'is_active', label: 'active', kind: 'boolean', checked: true },
      ],
    },
    columns: [
      { label: 'name', path: 'name', kind: 'translatable' },
      { label: 'slug', path: 'slug', kind: 'mono' },
      { label: 'vertical', path: 'vertical', kind: 'status', labels: 'admin.opt' },
      { label: 'parent', path: 'parent_uuid', kind: 'mono' },
      { label: 'commission', path: 'commission_bps_default', kind: 'bps' },
      { label: 'status', path: 'is_active', kind: 'active' },
      id,
    ],
    actions: [
      {
        key: 'add-attribute',
        label: 'addAttribute',
        path: '/admin/categories/{id}/attributes',
        form: [
          { name: 'code', label: 'code', kind: 'text', required: true, max: 40, pattern: /^[a-z][a-z0-9_]*$/, hint: 'code' },
          f.name(80),
          f.select('type', 'attributeType', ['text', 'number', 'select', 'multiselect', 'bool']),
          { name: 'options', label: 'options', kind: 'options', hint: 'options' },
          { name: 'unit', label: 'unit', kind: 'text', max: 16 },
          { name: 'is_filterable', label: 'filterable', kind: 'boolean' },
          { name: 'is_required', label: 'requiredAttr', kind: 'boolean' },
          f.int('sort', 'sort', false, 0, 100000),
        ],
      },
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

/** The id an action acts on: the row uuid, or the value at the action's `idPath`. */
export function actionId(action: Action, row: unknown): string {
  const v = at(row, action.idPath ?? 'uuid');
  return typeof v === 'string' ? v : '';
}

/** Whether an action is offered for a row (its state and `hideIf` paths). */
export function offered(action: Action, row: unknown, statusPath = 'status'): boolean {
  const state = String(at(row, statusPath) ?? '');
  if (action.when && !action.when.includes(state)) return false;
  if (
    action.hideIf?.some((p) => {
      const v = at(row, p);
      return v !== null && v !== undefined && v !== '';
    })
  )
    return false;
  return actionId(action, row) !== '';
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
  if (cursor && area.pageBy === 'before' && /^[0-9a-f-]{36}$/i.test(cursor)) sp.set('before', cursor);
  const s = sp.toString();
  return { url: `${area.list}${s ? `?${s}` : ''}`, filter };
}
