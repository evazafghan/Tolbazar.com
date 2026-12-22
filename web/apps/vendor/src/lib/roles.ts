import type { BusinessRole } from '@tolbazar/api-client';

/**
 * What each role may do: a copy of VendorAccess::MATRIX (backend/app/Modules/Vendor/Services/VendorAccess.php),
 * kept equal by a unit test. The site only hides what a role cannot do; the API checks every request.
 */
export const MATRIX = {
  'business.view': ['owner', 'manager', 'staff'],
  'business.update': ['owner', 'manager'],
  'business.update_legal': ['owner'],
  'business.submit': ['owner'],
  'documents.view': ['owner', 'manager'],
  'documents.manage': ['owner'],
  'members.view': ['owner', 'manager'],
  'members.manage': ['owner', 'manager'],
  'stores.view': ['owner', 'manager', 'staff'],
  'stores.manage': ['owner', 'manager'],
  'catalog.view': ['owner', 'manager', 'staff'],
  'catalog.manage': ['owner', 'manager'],
  'inventory.view': ['owner', 'manager', 'staff'],
  'inventory.manage': ['owner', 'manager'],
  'discounts.view': ['owner', 'manager', 'staff'],
  'discounts.manage': ['owner', 'manager'],
  'orders.view': ['owner', 'manager', 'staff'],
  'orders.fulfil': ['owner', 'manager', 'staff'],
  'orders.cancel': ['owner', 'manager'],
  'delivery.drivers.manage': ['owner', 'manager'],
  'finance.view': ['owner', 'manager'],
  'finance.payouts': ['owner'],
  'ratings.view': ['owner', 'manager', 'staff'],
  'ratings.respond': ['owner', 'manager'],
} as const satisfies Record<string, readonly BusinessRole[]>;

export type Ability = keyof typeof MATRIX;

export function can(role: BusinessRole | undefined, ability: Ability): boolean {
  return !!role && (MATRIX[ability] as readonly BusinessRole[]).includes(role);
}
