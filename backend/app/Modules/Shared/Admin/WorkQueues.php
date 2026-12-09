<?php

namespace App\Modules\Shared\Admin;

use Closure;

/**
 * Admin work queues (ADMIN_DASHBOARD.md §4). Each module registers the queues it owns, with the admin permission
 * needed to work on them and a closure that counts the open items in its own tables. The dashboard reads only this
 * registry, so it never queries another module's tables.
 */
final class WorkQueues
{
    /** @var array<string, array{permission:string, count:Closure():int}> */
    private array $queues = [];

    public function register(string $key, string $permission, Closure $count): void
    {
        $this->queues[$key] = ['permission' => $permission, 'count' => $count];
    }

    /**
     * Open item counts for the queues the caller may work on, in registration order.
     *
     * @param  Closure(string):bool  $can  permission check
     * @return list<array{key:string, permission:string, count:int}>
     */
    public function countsFor(Closure $can): array
    {
        $out = [];
        foreach ($this->queues as $key => $q) {
            if ($can($q['permission'])) {
                $out[] = ['key' => $key, 'permission' => $q['permission'], 'count' => (int) ($q['count'])()];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->queues);
    }
}
