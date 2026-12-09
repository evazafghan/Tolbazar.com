<?php

namespace App\Modules\Vendor\Services;

use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Tenant isolation for every vendor endpoint (CLAUDE.md rule 8).
 *
 * A business (and anything under it) resolves ONLY through the caller's active
 * membership. Not a member → 404, so other businesses' existence is not revealed.
 * A member without the needed role → 403 VENDOR_ROLE_FORBIDDEN.
 */
final class VendorAccess
{
    /** ability => roles allowed */
    public const MATRIX = [
        'business.view' => ['owner', 'manager', 'staff'],
        'business.update' => ['owner', 'manager'],
        'business.update_legal' => ['owner'],
        'business.submit' => ['owner'],
        'documents.view' => ['owner', 'manager'],
        'documents.manage' => ['owner'],
        'members.view' => ['owner', 'manager'],
        'members.manage' => ['owner', 'manager'], // managers: staff only (checked in controller)
        'stores.view' => ['owner', 'manager', 'staff'],
        'stores.manage' => ['owner', 'manager'],
        'catalog.view' => ['owner', 'manager', 'staff'],
        'catalog.manage' => ['owner', 'manager'],
        'inventory.view' => ['owner', 'manager', 'staff'],
        'inventory.manage' => ['owner', 'manager'],
        'discounts.view' => ['owner', 'manager', 'staff'],
        'discounts.manage' => ['owner', 'manager'],
        // Orders: all members handle day-to-day fulfilment; cancelling an accepted order or
        // deciding a return is for owners and managers.
        'orders.view' => ['owner', 'manager', 'staff'],
        'orders.fulfil' => ['owner', 'manager', 'staff'],
        'orders.cancel' => ['owner', 'manager'],
        // Delivery: adding or deactivating the business's own drivers is for owners and managers;
        // assigning a driver to a ready order is day-to-day fulfilment (orders.fulfil).
        'delivery.drivers.manage' => ['owner', 'manager'],
        // Finance: the statement for owners and managers; asking for a payout is for the owner only.
        'finance.view' => ['owner', 'manager'],
        'finance.payouts' => ['owner'],
        // Ratings: everyone sees the store's ratings; replying publicly is for owners and managers.
        'ratings.view' => ['owner', 'manager', 'staff'],
        'ratings.respond' => ['owner', 'manager'],
    ];

    /** @return array{0: Business, 1: BusinessMember} */
    public function business(Request $request, string $businessUuid, string $ability): array
    {
        $member = BusinessMember::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('status', 'active')
            ->whereHas('business', fn ($q) => $q->where('uuid', Str::isUuid($businessUuid) ? $businessUuid : null))
            ->with('business')
            ->first();

        if ($member === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $this->authorize($member, $ability);

        return [$member->business, $member];
    }

    /** @return array{0: Business, 1: BusinessMember, 2: Store} */
    public function store(Request $request, string $businessUuid, string $storeUuid, string $ability): array
    {
        [$business, $member] = $this->business($request, $businessUuid, $ability);
        $store = $business->stores()->where('uuid', Str::isUuid($storeUuid) ? $storeUuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return [$business, $member, $store];
    }

    public function authorize(BusinessMember $member, string $ability): void
    {
        if (! in_array($member->role, self::MATRIX[$ability] ?? [], true)) {
            throw ProblemException::make(403, 'VENDOR_ROLE_FORBIDDEN', ['required_roles' => self::MATRIX[$ability] ?? []]);
        }
    }
}
