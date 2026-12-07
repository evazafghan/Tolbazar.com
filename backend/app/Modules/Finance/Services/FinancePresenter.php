<?php

namespace App\Modules\Finance\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Delivery\Contracts\PlatformCouriers;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** JSON shapes for finance records. Internal ids never leave the API. */
final class FinancePresenter
{
    public function __construct(
        private readonly PlatformCouriers $couriers,
        private readonly VendorTenancy $tenancy,
        private readonly ProductCatalog $catalog,
    ) {}

    public static function iso(mixed $t): ?string
    {
        return $t === null ? null : CarbonImmutable::parse($t)->utc()->toIso8601ZuluString();
    }

    public static function money(int|string|null $amount, string $currency = 'AFN'): ?array
    {
        return $amount === null ? null : MoneyPresenter::present((int) $amount, $currency);
    }

    public function entry(object $e, bool $withLines = false): array
    {
        $out = [
            'uuid' => $e->uuid, 'type' => $e->entry_type, 'source' => ['type' => $e->source_type, 'uuid' => $e->source_uuid],
            'memo' => $e->memo, 'posted_at' => self::iso($e->posted_at),
            'reverses' => $e->reverses_entry_id ? DB::table('journal_entries')->where('id', $e->reverses_entry_id)->value('uuid') : null,
            'reversed_by' => DB::table('journal_entries')->where('reverses_entry_id', $e->id)->value('uuid'),
        ];
        if ($withLines) {
            $out['lines'] = array_map(fn ($l) => [
                'account' => $l->code, 'debit' => self::money($l->debit_amount, $e->currency), 'credit' => self::money($l->credit_amount, $e->currency),
            ], DB::select('SELECT l.debit_amount, l.credit_amount, a.code FROM journal_lines l JOIN ledger_accounts a ON a.id = l.ledger_account_id
                            WHERE l.journal_entry_id = ? ORDER BY l.id', [$e->id]));
        }

        return $out;
    }

    public function remittance(object $r): array
    {
        return [
            'uuid' => $r->uuid, 'driver' => $this->couriers->summaries([(int) $r->driver_id])[(int) $r->driver_id] ?? null,
            'amount' => self::money($r->amount, $r->currency), 'note' => $r->note,
            'journal_entry' => DB::table('journal_entries')->where('id', $r->journal_entry_id)->value('uuid'),
            'created_at' => self::iso($r->created_at),
        ];
    }

    public function driverPayout(object $p): array
    {
        return [
            'uuid' => $p->uuid, 'driver' => $this->couriers->summaries([(int) $p->driver_id])[(int) $p->driver_id] ?? null,
            'amount' => self::money($p->amount, $p->currency), 'method' => $p->method, 'status' => $p->status, 'note' => $p->note,
            'rejection_reason' => $p->rejection_reason, 'paid_at' => self::iso($p->paid_at),
            'journal_entry' => $p->journal_entry_id ? DB::table('journal_entries')->where('id', $p->journal_entry_id)->value('uuid') : null,
            'created_at' => self::iso($p->created_at),
        ];
    }

    public function vendorPayout(object $p, bool $admin = false): array
    {
        $out = [
            'uuid' => $p->uuid, 'amount' => self::money($p->amount, $p->currency), 'status' => $p->status, 'note' => $p->note,
            'netted' => self::money($p->netted_amount, $p->currency), 'payment_reference' => $p->payment_reference,
            'rejection_reason' => $p->rejection_reason, 'approved_at' => self::iso($p->approved_at), 'paid_at' => self::iso($p->paid_at),
            'created_at' => self::iso($p->created_at),
        ];
        if ($admin) {
            $b = $this->tenancy->businessSummary((int) $p->business_id);
            $out['business'] = $b ? ['uuid' => $b['uuid'], 'display_name' => $b['display_name']] : null;
        }

        return $out;
    }

    public function rule(object $r): array
    {
        $scope = match ($r->scope) {
            'business' => $this->tenancy->businessSummary((int) $r->scope_id)['uuid'] ?? null,
            'category' => $this->catalog->publicUuid('category', (int) $r->scope_id),
            default => null,
        };

        return [
            'uuid' => $r->uuid, 'stream' => $r->stream, 'scope' => $r->scope, 'scope_uuid' => $scope, 'rate_bps' => (int) $r->rate_bps,
            'priority' => (int) $r->priority, 'valid_from' => self::iso($r->valid_from), 'valid_to' => self::iso($r->valid_to),
            'status' => $r->status, 'note' => $r->note, 'approved_at' => self::iso($r->approved_at), 'created_at' => self::iso($r->created_at),
        ];
    }
}
