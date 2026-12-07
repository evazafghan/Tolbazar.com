import type { OrderStatus, Tracking, VendorOrderStatus } from '@tolbazar/api-client';

type Tone = 'success' | 'pending' | 'danger' | 'info' | 'neutral';

/** Badge colour for an order or vendor-order status (colour always comes with a text label). */
export function statusTone(status: OrderStatus | VendorOrderStatus): Tone {
  switch (status) {
    case 'completed':
    case 'delivered':
    case 'picked_up':
      return 'success';
    case 'rejected':
    case 'cancelled':
    case 'returned':
    case 'refunded':
      return 'danger';
    case 'placed':
    case 'pending_payment':
    case 'return_requested':
      return 'pending';
    case 'partially_completed':
      return 'neutral';
    default:
      return 'info';
  }
}

/** Store parts that can be tracked: delivered by a courier and handed over (or about to be). */
export const TRACKABLE_STATUSES: readonly VendorOrderStatus[] = ['ready', 'out_for_delivery', 'delivered'];

export type TrackingState = 'waiting' | 'assigned' | 'onTheWay' | 'delivered' | 'failed' | 'cancelled';

/** What the customer is told about a delivery (DELIVERY_ENGINE.md §3). */
export function trackingState(t: Pick<Tracking, 'job' | 'vendor_order'>): TrackingState {
  if (t.vendor_order.status === 'delivered' || t.vendor_order.status === 'completed') return 'delivered';
  switch (t.job?.status) {
    case 'assigned':
      return 'assigned';
    case 'picked_up':
      return 'onTheWay';
    case 'delivered':
      return 'delivered';
    case 'failed':
      return 'failed';
    case 'cancelled':
      return 'cancelled';
    default:
      return t.vendor_order.status === 'out_for_delivery' ? 'onTheWay' : 'waiting';
  }
}

/** Keep polling (about every 15 s) while the delivery can still change. */
export const trackingLive = (s: TrackingState) => s === 'waiting' || s === 'assigned' || s === 'onTheWay';
