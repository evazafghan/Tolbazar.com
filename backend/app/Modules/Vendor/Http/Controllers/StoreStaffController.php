<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Models\StoreStaff;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Assign active business members to a store (manager / cashier / packer). */
final class StoreStaffController
{
    public function __construct(private readonly VendorAccess $access, private readonly UserDirectory $users) {}

    public function index(Request $request, string $business, string $store): JsonResponse
    {
        [, , $s] = $this->access->store($request, $business, $store, 'stores.view');
        $rows = StoreStaff::query()->where('store_id', $s->id)->with('member')->get();
        $users = $this->users->findMany($rows->pluck('member.user_id')->all());

        return response()->json(['data' => $rows->map(fn (StoreStaff $r) => [
            'member_uuid' => $r->member->uuid,
            'store_role' => $r->role,
            'business_role' => $r->member->role,
            'user' => ($users[$r->member->user_id] ?? null)?->toPublicArray(),
        ])->values()]);
    }

    /** Assign or change a member's role at this store. Members of other businesses → 404. */
    public function upsert(Request $request, string $business, string $store, string $member): JsonResponse
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.manage');
        $data = $request->validate(['role' => ['required', Rule::in(['manager', 'cashier', 'packer'])]]);
        $m = $this->member($b->id, $member);

        DB::transaction(function () use ($b, $s, $m, $data) {
            StoreStaff::query()->upsert(
                [['store_id' => $s->id, 'business_id' => $b->id, 'member_id' => $m->id, 'role' => $data['role'], 'created_at' => now(), 'updated_at' => now()]],
                ['store_id', 'member_id'], ['role', 'updated_at'],
            );
            Audit::record('vendor.store_staff_assigned', $b, after: ['store' => $s->uuid, 'member' => $m->uuid, 'role' => $data['role']]);
        });

        return response()->json(['data' => ['member_uuid' => $m->uuid, 'store_role' => $data['role']]]);
    }

    public function destroy(Request $request, string $business, string $store, string $member): JsonResponse
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.manage');
        $m = $this->member($b->id, $member);
        $deleted = StoreStaff::query()->where('store_id', $s->id)->where('member_id', $m->id)->delete();
        if ($deleted === 0) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        Audit::record('vendor.store_staff_removed', $b, after: ['store' => $s->uuid, 'member' => $m->uuid]);

        return response()->json(null, 204);
    }

    private function member(int $businessId, string $uuid): BusinessMember
    {
        return BusinessMember::query()->where('business_id', $businessId)->where('status', 'active')
            ->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
