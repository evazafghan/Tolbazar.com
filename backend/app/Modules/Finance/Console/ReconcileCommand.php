<?php

namespace App\Modules\Finance\Console;

use App\Modules\Delivery\Contracts\PlatformCouriers;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Nightly checks (FINANCE_ENGINE.md §6). Results go to financial_reconciliations, one row per
 * type and Kabul day; a mismatch is "open" for finance staff and logged at error level. A rerun
 * refreshes the day's row unless staff have already resolved it.
 */
final class ReconcileCommand extends Command
{
    protected $signature = 'finance:reconcile {--date= : Kabul calendar day (YYYY-MM-DD); default yesterday}';

    protected $description = 'Check that the ledger balances and that driver cash matches delivered jobs';

    public function handle(PlatformCouriers $couriers): int
    {
        $date = $this->option('date') ?: CarbonImmutable::now('Asia/Kabul')->subDay()->toDateString();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->error('--date must be YYYY-MM-DD');

            return self::INVALID;
        }

        $ok = $this->ledger($date) & $this->codDriver($date, $couriers);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** Every entry balances, debits equal credits overall, and the balance projection equals Σ lines. */
    private function ledger(string $date): bool
    {
        $totals = DB::selectOne('SELECT coalesce(sum(debit_amount), 0)::bigint AS debit, coalesce(sum(credit_amount), 0)::bigint AS credit FROM journal_lines');
        $unbalanced = array_column(DB::select('SELECT e.uuid FROM journal_entries e JOIN journal_lines l ON l.journal_entry_id = e.id
                                                GROUP BY e.uuid HAVING sum(l.debit_amount) <> sum(l.credit_amount) LIMIT 50'), 'uuid');
        $projection = DB::select('SELECT a.code, coalesce(b.balance, 0)::bigint AS projected, coalesce(s.balance, 0)::bigint AS actual
                                    FROM ledger_accounts a
                                    LEFT JOIN account_balances b ON b.ledger_account_id = a.id
                                    LEFT JOIN (SELECT ledger_account_id, sum(debit_amount - credit_amount) AS balance FROM journal_lines GROUP BY ledger_account_id) s
                                      ON s.ledger_account_id = a.id
                                   WHERE coalesce(b.balance, 0) <> coalesce(s.balance, 0) LIMIT 50');
        $details = [
            'unbalanced_entries' => $unbalanced,
            'projection_mismatches' => array_map(fn ($r) => ['account' => $r->code, 'projected' => (int) $r->projected, 'lines' => (int) $r->actual], $projection),
        ];
        $matched = (int) $totals->debit === (int) $totals->credit && $unbalanced === [] && $projection === [];

        return $this->record('ledger', $date, (int) $totals->debit, (int) $totals->credit, $details, $matched);
    }

    /** Cash on the day's delivered TolBazar-driver jobs equals the cash posted to drivers for those jobs. */
    private function codDriver(string $date, PlatformCouriers $couriers): bool
    {
        $jobs = $couriers->cashDeliveredOn($date);
        $posted = [];
        foreach (array_chunk(array_keys($jobs), 500) as $chunk) {
            foreach (DB::select("SELECT e.source_uuid::text AS job, sum(l.debit_amount)::bigint AS cod
                                   FROM journal_entries e
                                   JOIN journal_lines l ON l.journal_entry_id = e.id
                                   JOIN ledger_accounts a ON a.id = l.ledger_account_id AND a.code LIKE 'driver:%:cod_held'
                                  WHERE e.entry_type = 'delivery_cash' AND e.source_uuid IN (".implode(',', array_fill(0, count($chunk), '?')).')
                                    AND NOT EXISTS (SELECT 1 FROM journal_entries r WHERE r.reverses_entry_id = e.id)
                                  GROUP BY e.source_uuid', $chunk) as $r) {
                $posted[$r->job] = (int) $r->cod;
            }
        }
        $mismatches = [];
        foreach ($jobs as $job => $cash) {
            if (($posted[$job] ?? 0) !== (int) $cash) {
                $mismatches[] = ['job_uuid' => $job, 'expected' => (int) $cash, 'posted' => $posted[$job] ?? 0];
            }
        }
        $expected = (int) array_sum($jobs);
        $actual = (int) array_sum($posted);

        return $this->record('cod_driver', $date, $expected, $actual, ['jobs' => count($jobs), 'mismatches' => array_slice($mismatches, 0, 50)], $mismatches === []);
    }

    private function record(string $type, string $date, int $expected, int $actual, array $details, bool $matched): bool
    {
        $status = $matched ? 'matched' : 'open';
        DB::statement("INSERT INTO financial_reconciliations (uuid, type, period, expected_amount, actual_amount, difference, details, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?::jsonb, ?)
                       ON CONFLICT (type, period) DO UPDATE SET expected_amount = EXCLUDED.expected_amount, actual_amount = EXCLUDED.actual_amount,
                         difference = EXCLUDED.difference, details = EXCLUDED.details, status = EXCLUDED.status, updated_at = now()
                       WHERE financial_reconciliations.status <> 'resolved'",
            [(string) Str::uuid7(), $type, $date, $expected, $actual, $actual - $expected, json_encode($details), $status]);
        if (! $matched) {
            Log::error("finance:reconcile $type mismatch", ['period' => $date, 'expected' => $expected, 'actual' => $actual] + $details);
        }
        $this->line(sprintf('%s %s: %s (expected %d, actual %d)', $type, $date, $status, $expected, $actual));

        return $matched;
    }
}
