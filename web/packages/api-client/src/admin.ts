/**
 * Admin API client and contracts (ADMIN_DASHBOARD.md §3). Server-side only: the admin web app calls it with the
 * staff token from its HttpOnly session cookie.
 */
import { z } from 'zod';
import { createCaller, path, qs, type ApiOptions } from './index';
import { isoDate, money, order, orderStatus, province, storeRef, totals, uuid, vendorOrderStatus, fulfillmentMethod } from './schemas';

export const adminRole = z.enum(['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator']);

export const adminMe = z.strictObject({
  uuid,
  name: z.string().nullable(),
  phone: z.string().nullable(),
  email: z.string().nullable(),
  locale: z.string(),
  roles: z.array(adminRole),
  permissions: z.array(z.string()),
});

export const workQueueKey = z.enum([
  'businesses',
  'products',
  'drivers',
  'delivery_escalated',
  'auctions',
  'auction_disputes',
  'ratings_held',
  'rating_reports',
  'refunds',
  'vendor_payouts',
  'driver_payouts',
  'commission_rules',
  'finance_reconciliations',
  'stars_approvals',
  'stars_reconciliation',
]);

const kpi = z.strictObject({ store_orders: z.number().int(), goods: money, new_customers: z.number().int() });
export const adminDashboard = z.strictObject({
  queues: z.array(z.strictObject({ key: workQueueKey, count: z.number().int() })),
  /** Only with reports.view. */
  kpis: z
    .strictObject({
      today: kpi,
      last_7_days: kpi,
      by_day: z.array(z.strictObject({ date: z.string(), store_orders: z.number().int(), goods: money })),
    })
    .nullable(),
  timezone: z.string(),
});

const figures = {
  store_orders: z.number().int(),
  orders: z.number().int(),
  cancelled: z.number().int(),
  goods: money,
  completed_goods: money,
  delivery_fees: money,
  discounts: money,
};
export const salesReport = z.strictObject({
  from: z.string(),
  to: z.string(),
  timezone: z.string(),
  currency: z.string().length(3),
  totals: z.strictObject(figures),
  by_day: z.array(z.strictObject({ date: z.string(), ...figures })),
  by_province: z.array(z.strictObject({ province: province.nullable(), ...figures })),
  top_stores: z.array(z.strictObject({ store: storeRef.nullable(), ...figures })),
  by_payment_method: z.array(z.strictObject({ payment_method: z.string(), ...figures })),
});

export const financeReport = z.strictObject({
  from: z.string(),
  to: z.string(),
  timezone: z.string(),
  currency: z.string().length(3),
  period: z.strictObject({
    commission: money,
    stars_promotions: money,
    refunded_delivery_fees: money,
    entries: z.record(z.string(), z.number().int()),
  }),
  balances: z.strictObject({
    cash: money,
    cod_held_by_drivers: money,
    vendor_payable: money,
    vendor_receivable: money,
    driver_payable: money,
    customer_refund_payable: money,
    seller_commission_receivable: money,
    orders_in_progress: money,
  }),
  pending: z.strictObject({
    vendor_payouts: money,
    vendor_payouts_count: z.number().int(),
    driver_payouts: money,
    driver_payouts_count: z.number().int(),
    open_reconciliations: z.number().int(),
  }),
});

export const userStatus = z.enum(['active', 'suspended', 'banned', 'pending_deletion']);
export const adminUserSummary = z.strictObject({
  uuid,
  name: z.string().nullable(),
  phone: z.string().nullable(),
  email: z.string().nullable(),
  locale: z.string(),
  status: userStatus,
  roles: z.array(z.string()),
  phone_verified: z.boolean(),
  last_login_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
});
export const adminUser = adminUserSummary.extend({
  two_factor: z.boolean(),
  sessions: z.array(
    z.strictObject({
      uuid,
      app: z.string(),
      device_name: z.string().nullable(),
      platform: z.string().nullable(),
      created_at: isoDate.nullable(),
      expires_at: isoDate.nullable(),
    }),
  ),
});
const cursorMeta = z.strictObject({ next_cursor: z.string().nullable() });
export const adminUserPage = z.strictObject({ data: z.array(adminUserSummary), meta: cursorMeta });

const personRef = z.strictObject({ uuid, name: z.string().nullable(), phone: z.string().nullable() });
export const adminOrderListItem = z.strictObject({
  uuid,
  number: z.string(),
  status: orderStatus,
  payment_method: z.string(),
  placed_at: isoDate,
  totals,
  customer: personRef.nullable(),
  vendor_orders: z.array(
    z.strictObject({ uuid, number: z.string(), status: vendorOrderStatus, fulfillment_method: fulfillmentMethod, store: storeRef.nullable(), total: money }),
  ),
});
export const adminOrderPage = z.strictObject({ data: z.array(adminOrderListItem), meta: cursorMeta });

const customerVendorOrder = order.shape.vendor_orders.element;
export const adminOrder = order.omit({ vendor_orders: true }).extend({
  customer: personRef.nullable(),
  vendor_orders: z.array(
    customerVendorOrder
      .omit({ pickup: true, can_cancel: true, can_request_return: true, return_deadline: true, history: true })
      .extend({
        commission: money.nullable(),
        history: z.array(
          z.strictObject({
            from: vendorOrderStatus.nullable(),
            status: vendorOrderStatus,
            actor: z.string().nullable(),
            reason: z.string().nullable(),
            at: isoDate,
          }),
        ),
      }),
  ),
});

export const auditEntry = z.strictObject({
  action: z.string(),
  actor: personRef.nullable(),
  actor_role: z.string().nullable(),
  subject_type: z.string().nullable(),
  before: z.record(z.string(), z.unknown()).nullable(),
  after: z.record(z.string(), z.unknown()).nullable(),
  ip: z.string().nullable(),
  at: isoDate,
});
export const auditPage = z.strictObject({ data: z.array(auditEntry), meta: cursorMeta });

export type AdminRole = z.infer<typeof adminRole>;
export type AdminMe = z.infer<typeof adminMe>;
export type WorkQueueKey = z.infer<typeof workQueueKey>;
export type AdminDashboard = z.infer<typeof adminDashboard>;
export type SalesReport = z.infer<typeof salesReport>;
export type FinanceReport = z.infer<typeof financeReport>;
export type UserStatus = z.infer<typeof userStatus>;
export type AdminUserSummary = z.infer<typeof adminUserSummary>;
export type AdminUser = z.infer<typeof adminUser>;
export type AdminUserPage = z.infer<typeof adminUserPage>;
export type AdminOrderListItem = z.infer<typeof adminOrderListItem>;
export type AdminOrderPage = z.infer<typeof adminOrderPage>;
export type AdminOrder = z.infer<typeof adminOrder>;
export type AuditEntry = z.infer<typeof auditEntry>;
export type AuditPage = z.infer<typeof auditPage>;

export interface DateRange {
  from?: string;
  to?: string;
}
export interface UserQuery {
  q?: string;
  role?: string;
  status?: UserStatus;
  cursor?: string;
  limit?: number;
}
export interface OrderQuery extends DateRange {
  q?: string;
  customer?: string;
  status?: z.infer<typeof orderStatus>;
  cursor?: string;
  limit?: number;
}
export interface AuditQuery extends DateRange {
  actor?: string;
  action?: string;
  subject_type?: string;
  cursor?: string;
  limit?: number;
}

export function createAdminApi(opts: ApiOptions) {
  const { call, text, file } = createCaller(opts);
  const data = <T>(p: Promise<{ data: T }>) => p.then((r) => r.data);

  return {
    me: () => data(call<{ data: AdminMe }>('GET', path('/admin/me'))),
    dashboard: () => data(call<{ data: AdminDashboard }>('GET', path('/admin/dashboard'))),
    salesReport: (range: DateRange = {}) => data(call<{ data: SalesReport }>('GET', path('/admin/reports/sales') + qs(range))),
    salesReportCsv: (range: DateRange = {}) => text(path('/admin/reports/sales') + qs({ ...range, format: 'csv' })),
    financeReport: (range: DateRange = {}) => data(call<{ data: FinanceReport }>('GET', path('/admin/reports/finance') + qs(range))),
    users: (query: UserQuery = {}) => call<AdminUserPage>('GET', path('/admin/users') + qs(query)),
    user: (uuid: string) => data(call<{ data: AdminUser }>('GET', path('/admin/users/{user}', uuid))),
    suspendUser: (uuid: string, reason: string) =>
      data(call<{ data: AdminUser }>('POST', path('/admin/users/{user}/suspend', uuid), { reason })),
    reinstateUser: (uuid: string, reason: string) =>
      data(call<{ data: AdminUser }>('POST', path('/admin/users/{user}/reinstate', uuid), { reason })),
    setUserRoles: (uuid: string, roles: AdminRole[], reason: string) =>
      data(call<{ data: AdminUser }>('PUT', path('/admin/users/{user}/roles', uuid), { roles, reason })),
    orders: (query: OrderQuery = {}) => call<AdminOrderPage>('GET', path('/admin/orders') + qs(query)),
    order: (uuid: string) => data(call<{ data: AdminOrder }>('GET', path('/admin/orders/{order}', uuid))),
    auditLogs: (query: AuditQuery = {}) => call<AuditPage>('GET', path('/admin/audit-logs') + qs(query)),
    /**
     * Older admin areas (moderation, finance, Stars, delivery, catalog: ADMIN_DASHBOARD.md §2) through one typed
     * door: the path must exist in the OpenAPI spec.
     */
    businessDocument: (business: string, document: string) =>
      file(path('/admin/businesses/{business}/documents/{document}/file', business, document)),
    driverDocument: (driver: string, document: string) => file(path('/admin/drivers/{driver}/documents/{document}/file', driver, document)),
    get: <T = unknown>(url: string) => call<T>('GET', url),
    post: <T = unknown>(url: string, body: unknown = {}, headers: Record<string, string> = {}) => call<T>('POST', url, body, headers),
    put: <T = unknown>(url: string, body: unknown = {}) => call<T>('PUT', url, body),
    patch: <T = unknown>(url: string, body: unknown = {}) => call<T>('PATCH', url, body),
  };
}

export type AdminApi = ReturnType<typeof createAdminApi>;
