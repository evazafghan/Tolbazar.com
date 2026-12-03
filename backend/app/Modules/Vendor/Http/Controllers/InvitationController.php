<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Invitations addressed to me. */
final class InvitationController
{
    public function index(Request $request): JsonResponse
    {
        $invites = BusinessMember::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->where('status', 'invited')->with('business')->orderBy('id')->get();

        return response()->json(['data' => $invites->map(fn (BusinessMember $m) => [
            'uuid' => $m->uuid,
            'role' => $m->role,
            'business' => ['uuid' => $m->business->uuid, 'display_name' => Translations::resolve($m->business->display_name)],
            'created_at' => $m->created_at?->toIso8601ZuluString(),
        ])]);
    }

    /** Accept. Managers must have a password first (they sign in with password + code). */
    public function accept(Request $request, string $invitation, UserDirectory $users): JsonResponse
    {
        $m = $this->find($request, $invitation);
        if ($m->role === BusinessMember::MANAGER && ! $users->find($m->user_id)?->hasPassword) {
            throw ProblemException::make(422, 'PASSWORD_REQUIRED');
        }
        DB::transaction(function () use ($m) {
            $m->forceFill(['status' => 'active', 'joined_at' => now()])->save();
            Audit::record('vendor.member_joined', $m->business, after: ['member' => $m->uuid, 'role' => $m->role]);
        });

        return response()->json(['data' => ['business_uuid' => $m->business->uuid, 'role' => $m->role, 'status' => 'active']]);
    }

    public function decline(Request $request, string $invitation): JsonResponse
    {
        $m = $this->find($request, $invitation);
        DB::transaction(function () use ($m) {
            $m->forceFill(['status' => 'declined'])->save();
            Audit::record('vendor.member_declined', $m->business, after: ['member' => $m->uuid]);
        });

        return response()->json(null, 204);
    }

    private function find(Request $request, string $uuid): BusinessMember
    {
        return BusinessMember::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->where('status', 'invited')->where('uuid', Str::isUuid($uuid) ? $uuid : null)
            ->with('business')->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
