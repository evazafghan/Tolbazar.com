<?php

namespace App\Modules\Finance\Services;

use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Double-entry posting (FINANCE_ENGINE.md §1). One balanced, append-only entry per call; the
 * idempotency key makes a replay return the entry already posted. The database checks the
 * balance at commit and refuses any change to posted entries.
 */
final class Ledger
{
    /**
     * @param  list<array{0: Account, 1: int, 2: int}>  $lines  [account, debit, credit]; zero lines are dropped
     * @return object the journal entry row
     */
    public function post(string $type, string $sourceType, string $sourceUuid, string $key, array $lines,
        ?string $memo = null, ?int $createdBy = null, ?int $reverses = null, string $currency = 'AFN'): object
    {
        $lines = array_values(array_filter($lines, fn ($l) => $l[1] !== 0 || $l[2] !== 0));
        foreach ($lines as [$account, $debit, $credit]) {
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) {
                throw new InvalidArgumentException("Bad line for {$account->code}");
            }
        }
        if (array_sum(array_column($lines, 1)) !== array_sum(array_column($lines, 2)) || count($lines) < 2) {
            throw new InvalidArgumentException("Unbalanced entry $key");
        }

        return DB::transaction(function () use ($type, $sourceType, $sourceUuid, $key, $lines, $memo, $createdBy, $reverses, $currency) {
            $id = DB::selectOne('INSERT INTO journal_entries (uuid, entry_type, source_type, source_uuid, reverses_entry_id, idempotency_key, currency, memo, created_by)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (idempotency_key) DO NOTHING RETURNING id',
                [(string) Str::uuid7(), $type, $sourceType, $sourceUuid, $reverses, $key, $currency, $memo !== null ? mb_substr($memo, 0, 500) : null, $createdBy])?->id;
            if ($id === null) {
                return $this->entryByKey($key);
            }
            foreach ($lines as [$account, $debit, $credit]) {
                $accountId = $this->accountId($account, $currency);
                $lineId = DB::selectOne('INSERT INTO journal_lines (journal_entry_id, ledger_account_id, debit_amount, credit_amount) VALUES (?, ?, ?, ?) RETURNING id',
                    [$id, $accountId, $debit, $credit])->id;
                DB::statement('INSERT INTO account_balances (ledger_account_id, balance, last_line_id) VALUES (?, ?, ?)
                               ON CONFLICT (ledger_account_id) DO UPDATE SET balance = account_balances.balance + EXCLUDED.balance,
                               last_line_id = GREATEST(account_balances.last_line_id, EXCLUDED.last_line_id), updated_at = now()',
                    [$accountId, $debit - $credit, $lineId]);
            }

            return DB::selectOne('SELECT * FROM journal_entries WHERE id = ?', [$id]);
        });
    }

    /** Posts the mirror image of an entry. An entry is reversed at most once; reversals are not reversed. */
    public function reverse(string $entryUuid, string $reason, int $by): object
    {
        return DB::transaction(function () use ($entryUuid, $reason, $by) {
            $e = DB::selectOne('SELECT * FROM journal_entries WHERE uuid = ? FOR UPDATE', [Str::isUuid($entryUuid) ? $entryUuid : null])
                ?? throw ProblemException::make(404, 'NOT_FOUND');
            if ($e->entry_type === 'reversal') {
                throw ProblemException::make(409, 'ENTRY_IS_REVERSAL');
            }
            if (DB::table('journal_entries')->where('reverses_entry_id', $e->id)->exists()) {
                throw ProblemException::make(409, 'ENTRY_ALREADY_REVERSED');
            }
            $lines = array_map(fn ($l) => [$this->accountFromRow($l), (int) $l->credit_amount, (int) $l->debit_amount],
                DB::select('SELECT l.*, a.code, a.type, a.owner_type, a.owner_id FROM journal_lines l JOIN ledger_accounts a ON a.id = l.ledger_account_id
                             WHERE l.journal_entry_id = ? ORDER BY l.id', [$e->id]));

            return $this->post('reversal', 'journal_entry', $e->uuid, 'reversal:'.$e->uuid, $lines, $reason, $by, (int) $e->id, $e->currency);
        });
    }

    /** Natural balance of an account (0 when it has never been used). Locks the balance row when asked. */
    public function balance(Account $account, bool $lock = false): int
    {
        $row = DB::selectOne('SELECT b.balance FROM account_balances b JOIN ledger_accounts a ON a.id = b.ledger_account_id WHERE a.code = ?'
            .($lock ? ' FOR UPDATE OF b' : ''), [$account->code]);

        return $account->natural((int) ($row->balance ?? 0));
    }

    public function entryByKey(string $key): object
    {
        return DB::selectOne('SELECT * FROM journal_entries WHERE idempotency_key = ?', [$key]);
    }

    private function accountId(Account $a, string $currency): int
    {
        DB::statement('INSERT INTO ledger_accounts (code, type, owner_type, owner_id, currency) VALUES (?, ?, ?, ?, ?) ON CONFLICT (code) DO NOTHING',
            [$a->code, $a->type, $a->ownerType, $a->ownerId, $currency]);

        return (int) DB::table('ledger_accounts')->where('code', $a->code)->value('id');
    }

    private function accountFromRow(object $row): Account
    {
        return Account::fromRow($row->code, $row->type, $row->owner_type, $row->owner_id === null ? null : (int) $row->owner_id);
    }
}
