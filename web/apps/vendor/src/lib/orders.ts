import type { DeliveryJob, StoreOrder, StoreOrderAction } from '@tolbazar/api-client';
import type { Ability } from './roles';

/** Mirrors VendorOrderController (REJECT_REASONS, CANCEL_REASONS) and DriverApplicationController::VEHICLES. */
export const ORDER_ACTIONS = [
  'accept',
  'reject',
  'preparing',
  'ready',
  'ready-for-pickup',
  'pickup-confirm',
  'cancel',
  'accept-return',
  'reject-return',
] as const satisfies readonly StoreOrderAction[];
export const REJECT_REASONS = ['out_of_stock', 'store_closed', 'too_busy', 'cannot_deliver_to_address', 'price_error', 'other'] as const;
export const CANCEL_REASONS = ['out_of_stock', 'cannot_fulfil', 'customer_unreachable', 'customer_request', 'other'] as const;
export const VEHICLES = ['bicycle', 'motorcycle', 'car', 'van', 'rickshaw'] as const;

export const ORDER_STATUSES = [
  'placed',
  'accepted',
  'preparing',
  'ready',
  'ready_for_pickup',
  'out_for_delivery',
  'delivered',
  'picked_up',
  'completed',
  'return_requested',
  'returned',
  'refunded',
  'rejected',
  'cancelled',
] as const;
export const JOB_STATUSES = ['pending', 'offering', 'assigned', 'picked_up', 'delivered', 'failed', 'cancelled'] as const;
const LIVE_JOB = ['pending', 'offering', 'assigned', 'picked_up'];

/** Which role ability each action needs (the API's VendorOrderController checks the same). */
export function actionAbility(action: StoreOrderAction): Ability {
  return action === 'cancel' || action === 'accept-return' || action === 'reject-return' ? 'orders.cancel' : 'orders.fulfil';
}

/** Own delivery: a ready order can go to a driver, or to another one until it is picked up. */
export function canAssign(order: StoreOrder, job: DeliveryJob | null): boolean {
  return order.fulfillment_method === 'vendor_delivery' && order.status === 'ready' && (!job || job.status === 'pending' || job.status === 'assigned');
}

/** TolBazar delivery: after a failed delivery the order is ready again and has no live job. */
export function canRedispatch(order: StoreOrder, job: DeliveryJob | null): boolean {
  return order.fulfillment_method === 'platform_delivery' && order.status === 'ready' && !!job && !LIVE_JOB.includes(job.status);
}

/** A map link for a delivery address (opens outside the site). */
export const mapUrl = (lat: number, lng: number) =>
  `https://www.openstreetmap.org/?mlat=${lat.toFixed(6)}&mlon=${lng.toFixed(6)}#map=17/${lat.toFixed(6)}/${lng.toFixed(6)}`;
