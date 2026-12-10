<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Models\DeviceSession;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Staff: the signed-in admin, user search, suspension and admin roles (ADMIN_DASHBOARD.md §3). */
final class AdminUserController
{
    public const ADMIN_ROLES = ['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator'];

    public function __construct(private readonly TokenIssuer $tokens) {}

    /** The signed-in admin with roles and permissions (the admin app builds its navigation from them). */
    public function me(Request $request): JsonResponse
    {
        /** @var User $u */
        $u = $request->user();

        return response()->json(['data' => [
            'uuid' => $u->uuid, 'name' => $u->name, 'phone' => $u->phone, 'email' => $u->email, 'locale' => $u->locale,
            'roles' => $u->getRoleNames()->filter(fn ($r) => str_starts_with($r, 'admin_'))->values()->all(),
            'permissions' => $u->getAllPermissions()->pluck('name')->sort()->values()->all(),
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:120'],
            'role' => ['sometimes', Rule::in(['customer', 'platform_driver', 'admin', ...self::ADMIN_ROLES])],
            'status' => ['sometimes', Rule::in(['active', 'suspended', 'banned', 'pending_deletion'])],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $term = trim((string) ($data['q'] ?? ''));
        $page = User::query()->with('roles')
            ->when($term !== '', function ($q) use ($term) {
                $phone = PhoneNumber::normalize($term);
                if ($phone !== null) {
                    $q->where('phone', $phone);
                } elseif (Str::isUuid($term)) {
                    $q->where('uuid', $term);
                } else {
                    $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                    $q->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
                }
            })
            ->when($data['role'] ?? null, fn ($q, $r) => $r === 'admin'
                ? $q->whereHas('roles', fn ($w) => $w->where('name', 'like', 'admin\_%'))
                : $q->whereHas('roles', fn ($w) => $w->where('name', $r)))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->cursorPaginate((int) ($data['limit'] ?? 25));

        return response()->json([
            'data' => collect($page->items())->map(fn (User $u) => $this->present($u))->all(),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(string $user): JsonResponse
    {
        $u = $this->find($user);
        $sessions = DeviceSession::query()->where('user_id', $u->id)->whereNull('revoked_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('id')->limit(50)->get();

        return response()->json(['data' => $this->present($u) + [
            'two_factor' => $u->two_factor_confirmed_at !== null,
            'sessions' => $sessions->map(fn (DeviceSession $s) => [
                'uuid' => $s->uuid, 'app' => $s->app, 'device_name' => $s->device_name, 'platform' => $s->platform,
                'created_at' => $s->created_at?->toIso8601ZuluString(), 'expires_at' => $s->expires_at?->toIso8601ZuluString(),
            ])->all(),
        ]]);
    }

    /** Suspends the account and signs it out everywhere. */
    public function suspend(Request $request, string $user): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $u = $this->find($user);
        $this->guardTarget($request, $u);
        if ($u->status !== 'active') {
            throw ProblemException::make(409, 'USER_STATUS_CONFLICT', ['status' => $u->status]);
        }
        DB::transaction(function () use ($u, $data) {
            $u->forceFill(['status' => 'suspended'])->save();
            $this->signOutEverywhere($u, 'suspended');
            Audit::record('admin.user_suspended', $u, ['status' => 'active'], ['status' => 'suspended', 'reason' => $data['reason']]);
        });

        return $this->show($u->uuid);
    }

    public function reinstate(Request $request, string $user): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $u = $this->find($user);
        $this->guardTarget($request, $u);
        if ($u->status !== 'suspended') {
            throw ProblemException::make(409, 'USER_STATUS_CONFLICT', ['status' => $u->status]);
        }
        DB::transaction(function () use ($u, $data) {
            $u->forceFill(['status' => 'active'])->save();
            Audit::record('admin.user_reinstated', $u, ['status' => 'suspended'], ['status' => 'active', 'reason' => $data['reason']]);
        });

        return $this->show($u->uuid);
    }

    /** Replaces the user's admin roles (permission roles.manage). Other roles are kept. */
    public function roles(Request $request, string $user): JsonResponse
    {
        $data = $request->validate([
            'roles' => ['present', 'array', 'max:5'],
            'roles.*' => ['string', 'distinct', Rule::in(self::ADMIN_ROLES)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $u = $this->find($user);
        if ($u->is($request->user())) {
            throw ProblemException::make(409, 'ADMIN_SELF_ACTION');
        }
        DB::transaction(function () use ($u, $data) {
            // Serialise role changes so two admins cannot remove the last two super admins at once.
            DB::statement('SELECT pg_advisory_xact_lock(hashtext(?))', ['admin-roles']);
            $before = $u->getRoleNames()->filter(fn ($r) => str_starts_with($r, 'admin_'))->values()->all();
            $after = array_values(array_unique($data['roles']));
            if (in_array('admin_super', $before, true) && ! in_array('admin_super', $after, true)) {
                $supers = User::role('admin_super')->where('status', 'active')->whereKeyNot($u->id)->count();
                if ($supers === 0) {
                    throw ProblemException::make(409, 'LAST_SUPER_ADMIN');
                }
            }
            $keep = $u->getRoleNames()->reject(fn ($r) => str_starts_with($r, 'admin_'))->values()->all();
            $u->syncRoles([...$keep, ...$after]);
            if ($after === []) {
                // No longer staff: end admin sessions now rather than at token expiry.
                DeviceSession::query()->where('user_id', $u->id)->where('app', 'web_admin')->whereNull('revoked_at')->get()
                    ->each(fn (DeviceSession $s) => $this->tokens->revoke($s, 'admin_roles_removed'));
            }
            Audit::record('admin.roles_changed', $u, ['roles' => $before], ['roles' => $after, 'reason' => $data['reason']]);
        });

        return $this->show($u->uuid);
    }

    private function find(string $uuid): User
    {
        $u = Str::isUuid($uuid) ? User::query()->with('roles')->where('uuid', $uuid)->first() : null;

        return $u ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    /** Nobody suspends themselves; only a super admin may suspend or reinstate staff. */
    private function guardTarget(Request $request, User $target): void
    {
        /** @var User $actor */
        $actor = $request->user();
        if ($target->is($actor)) {
            throw ProblemException::make(409, 'ADMIN_SELF_ACTION');
        }
        if ($target->isAdmin() && ! $actor->hasRole('admin_super')) {
            throw ProblemException::make(403, 'FORBIDDEN');
        }
    }

    private function signOutEverywhere(User $u, string $reason): void
    {
        DeviceSession::query()->where('user_id', $u->id)->whereNull('revoked_at')->get()
            ->each(fn (DeviceSession $s) => $this->tokens->revoke($s, $reason));
        $u->tokens()->delete();
    }

    private function present(User $u): array
    {
        return [
            'uuid' => $u->uuid, 'name' => $u->name, 'phone' => $u->phone, 'email' => $u->email, 'locale' => $u->locale,
            'status' => $u->status, 'roles' => $u->getRoleNames()->values()->all(),
            'phone_verified' => $u->phone_verified_at !== null,
            'last_login_at' => $u->last_login_at?->toIso8601ZuluString(),
            'created_at' => $u->created_at?->toIso8601ZuluString(),
        ];
    }
}
