import type { OrderStatus, VendorOrderStatus } from '@tolbazar/api-client';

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
