<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserSummary;
use App\Modules\Identity\Models\User;
use App\Modules\Shared\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class EloquentUserDirectory implements UserDirectory
{
    public function find(int $id): ?UserSummary
    {
        $u = User::query()->find($id);

        return $u ? self::summary($u) : null;
    }

    public function findByUuid(string $uuid): ?UserSummary
    {
        $u = Str::isUuid($uuid) ? User::query()->where('uuid', $uuid)->first() : null;

        return $u ? self::summary($u) : null;
    }

    public function findMany(array $ids): array
    {
        return User::query()->whereKey(array_unique($ids))->get()
            ->mapWithKeys(fn (User $u) => [$u->id => self::summary($u)])->all();
    }

    public function findByPhone(string $phone): ?UserSummary
    {
        $normalized = PhoneNumber::normalize($phone);
        $u = $normalized ? User::query()->where('phone', $normalized)->first() : null;

        return $u ? self::summary($u) : null;
    }

    public function findOrCreateByPhone(string $phone): UserSummary
    {
        $normalized = PhoneNumber::normalize($phone) ?? throw new InvalidArgumentException('Invalid phone');

        return DB::transaction(function () use ($normalized) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['user-phone:'.$normalized]);
            $u = User::query()->where('phone', $normalized)->first();
            if (! $u) {
                $u = User::query()->create(['phone' => $normalized]);
                $u->profile()->create();
                $u->assignRole('customer');
            }

            return self::summary($u);
        });
    }

    public static function summary(User $u): UserSummary
    {
        return new UserSummary($u->id, $u->uuid, $u->name, $u->phone, $u->password !== null, $u->isActive(), $u->phone_verified_at !== null);
    }

    public function countCustomersCreated(\DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return User::role('customer')->where('created_at', '>=', $from)->where('created_at', '<', $to)->count();
    }
}
