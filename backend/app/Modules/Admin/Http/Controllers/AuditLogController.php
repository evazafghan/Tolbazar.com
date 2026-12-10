<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The append-only audit log (permission audit.view). Internal ids are never shown. */
final class AuditLogController
{
    public function __invoke(Request $request, UserDirectory $users): JsonResponse
    {
        $data = $request->validate([
            'actor' => ['sometimes', 'uuid'],
            'action' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9_.]+$/'],
            'subject_type' => ['sometimes', 'string', 'max:60', 'regex:/^[a-z_]+$/'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $tz = (string) config('tolbazar.display_timezone');
        $actorId = isset($data['actor']) ? ($users->findByUuid($data['actor'])?->id ?? 0) : null;

        $page = DB::table('audit_logs')
            ->when($actorId !== null, fn ($q) => $q->where('actor_id', $actorId))
            // Prefix match: "admin." finds every admin action.
            ->when($data['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', str_replace('_', '\_', $a).'%'))
            ->when($data['subject_type'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('subject_type', $t)
                ->orWhere('subject_type', 'like', '%\\\\'.Str::studly($t))))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $d, $tz)))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<', CarbonImmutable::createFromFormat('!Y-m-d', $d, $tz)->addDay()))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate((int) ($data['limit'] ?? 50), ['id', 'actor_id', 'actor_role', 'action', 'subject_type', 'before', 'after', 'ip', 'created_at']);

        $actors = $users->findMany(collect($page->items())->pluck('actor_id')->filter()->map(fn ($v) => (int) $v)->all());

        return response()->json([
            'data' => collect($page->items())->map(fn ($r) => [
                'action' => $r->action,
                'actor' => $r->actor_id ? (($actors[(int) $r->actor_id] ?? null) instanceof UserSummary ? $actors[(int) $r->actor_id]->toPublicArray() : null) : null,
                'actor_role' => $r->actor_role,
                'subject_type' => $r->subject_type ? Str::snake(class_basename($r->subject_type)) : null,
                'before' => $r->before ? json_decode($r->before, true) : null,
                'after' => $r->after ? json_decode($r->after, true) : null,
                'ip' => $r->ip,
                'at' => CarbonImmutable::parse($r->created_at)->utc()->toIso8601ZuluString(),
            ])->all(),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }
}
