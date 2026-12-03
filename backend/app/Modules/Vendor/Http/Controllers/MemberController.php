<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Sms\SendSmsJob;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\AfghanMobile;
use App\Modules\Vendor\Http\Resources\MemberResource;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Business team. Owners manage managers and staff; managers manage staff only.
 * Invited people must accept before they get any access.
 */
final class MemberController
{
    private const MAX_MEMBERS = 50;

    public function __construct(private readonly VendorAccess $access, private readonly UserDirectory $users) {}

    public function index(Request $request, string $business): JsonResponse
    {
        [$b] = $this->access->business($request, $business, 'members.view');
        $members = $b->members()->whereIn('status', ['invited', 'active'])->orderBy('id')->get();
        $users = $this->users->findMany($members->pluck('user_id')->all());

        return response()->json(['data' => $members->map(fn ($m) => (new MemberResource($m, $users[$m->user_id] ?? null))->toArray($request))]);
    }

    /** Invite someone by phone. They receive an SMS and must accept in the vendor app. */
    public function store(Request $request, string $business): JsonResponse
    {
        [$b, $me] = $this->access->business($request, $business, 'members.manage');
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32', new AfghanMobile],
            'role' => ['required', Rule::in([BusinessMember::MANAGER, BusinessMember::STAFF])],
        ]);
        $this->assertCanManageRole($me, $data['role']);

        $user = $this->users->findOrCreateByPhone($data['phone']);

        $member = DB::transaction(function () use ($b, $user, $data, $request) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['business-members:'.$b->id]);
            $existing = BusinessMember::query()->where('business_id', $b->id)->where('user_id', $user->id)->first();
            if ($existing && in_array($existing->status, ['invited', 'active'], true)) {
                throw ProblemException::make(409, 'MEMBER_ALREADY_EXISTS');
            }
            if ($b->members()->whereIn('status', ['invited', 'active'])->count() >= self::MAX_MEMBERS) {
                throw ProblemException::make(422, 'MEMBER_LIMIT_REACHED', ['limit' => self::MAX_MEMBERS]);
            }

            $member = $existing ?? new BusinessMember(['business_id' => $b->id, 'user_id' => $user->id]);
            $member->fill(['role' => $data['role'], 'status' => 'invited', 'invited_by' => $request->user()->getAuthIdentifier(), 'joined_at' => null])->save();
            Audit::record('vendor.member_invited', $b, after: ['member' => $member->uuid, 'role' => $member->role]);

            return $member;
        });

        SendSmsJob::dispatch($user->phone, __('vendor.invitation_sms', ['business' => Translations::resolve($b->display_name)]));

        return (new MemberResource($member, $user))->response()->setStatusCode(201);
    }

    /** Change a member's role. */
    public function update(Request $request, string $business, string $member): MemberResource
    {
        [$b, $me] = $this->access->business($request, $business, 'members.manage');
        $data = $request->validate(['role' => ['required', Rule::in([BusinessMember::MANAGER, BusinessMember::STAFF])]]);
        $target = $this->findMember($b->id, $member);
        $this->assertCanManageRole($me, $target->role);
        $this->assertCanManageRole($me, $data['role']);

        DB::transaction(function () use ($b, $target, $data) {
            $before = $target->role;
            $target->forceFill(['role' => $data['role']])->save();
            Audit::record('vendor.member_role_changed', $b, ['member' => $target->uuid, 'role' => $before], ['role' => $target->role]);
        });

        return new MemberResource($target, $this->users->find($target->user_id));
    }

    /** Remove a member (or cancel an invitation). Their store assignments are removed too. */
    public function destroy(Request $request, string $business, string $member): JsonResponse
    {
        [$b, $me] = $this->access->business($request, $business, 'members.manage');
        $target = $this->findMember($b->id, $member);
        $this->assertCanManageRole($me, $target->role);

        DB::transaction(function () use ($b, $target) {
            DB::table('store_staff')->where('member_id', $target->id)->delete();
            $target->forceFill(['status' => 'removed'])->save();
            Audit::record('vendor.member_removed', $b, after: ['member' => $target->uuid, 'role' => $target->role]);
        });

        return response()->json(null, 204);
    }

    private function findMember(int $businessId, string $uuid): BusinessMember
    {
        return BusinessMember::query()->where('business_id', $businessId)
            ->where('uuid', Str::isUuid($uuid) ? $uuid : null)
            ->whereIn('status', ['invited', 'active'])->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function assertCanManageRole(BusinessMember $me, string $role): void
    {
        $allowed = match ($me->role) {
            BusinessMember::OWNER => [BusinessMember::MANAGER, BusinessMember::STAFF],
            BusinessMember::MANAGER => [BusinessMember::STAFF],
            default => [],
        };
        if (! in_array($role, $allowed, true)) {
            throw ProblemException::make(403, 'VENDOR_ROLE_FORBIDDEN');
        }
    }
}
