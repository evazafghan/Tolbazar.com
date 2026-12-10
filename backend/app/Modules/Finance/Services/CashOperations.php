<?php

namespace App\Modules\Finance\Services;

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cash hand-ins, driver payouts and vendor payouts (FINANCE_ENGINE.md §5). Amounts are checked
 * against the ledger with the balance rows locked; four-eyes rules are enforced here and by
 * CHECK constraints (payer ≠ approver / creator).
 */
final class CashOperations
{
    public function __construct(private readonly Ledger $ledger) {}

    public function remit(int $driverId, int $amount, int $adminId, ?string $note): object
    {
        return DB::transaction(function () use ($driverId, $amount, $adminId, $note) {
            $held = $this->ledger->balance(Account::driverCodHeld($driverId), lock: true);
            if ($amount > $held) {
                throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => $held]);
            }
            $uuid = (string) Str::uuid7();
            $entry = $this->ledger->post('cod_remittance', 'cod_remittance', $uuid, 'cod_remittance:'.$uuid, [
                [Account::cash(), $amount, 0],
                [Account::driverCodHeld($driverId), 0, $amount],
            ], $note ?? 'Cash handed in by the driver', $adminId);
            DB::table('cod_remittances')->insert([
                'uuid' => $uuid, 'driver_id' => $driverId, 'amount' => $amount, 'received_by' => $adminId,
                'note' => $note, 'journal_entry_id' => $entry->id,
            ]);
            Audit::record('finance.cod_remitted', after: ['remittance' => $uuid, 'driver_id' => $driverId, 'amount' => $amount]);

            return DB::table('cod_remittances')->where('uuid', $uuid)->first();
        });
    }

    /** A seller hands in cash for auction commission they owe (≤ what they owe). */
    public function sellerCommissionPayment(int $sellerId, int $amount, int $adminId, ?string $note): object
    {
        return DB::transaction(function () use ($sellerId, $amount, $adminId, $note) {
            $owed = max(0, $this->ledger->balance(Account::sellerCommissionReceivable($sellerId), lock: true));
            if ($amount > $owed) {
                throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => $owed]);
            }
            $uuid = (string) Str::uuid7();
            $entry = $this->ledger->post('seller_commission_payment', 'seller_commission_payment', $uuid, 'seller_commission_payment:'.$uuid, [
                [Account::cash(), $amount, 0],
                [Account::sellerCommissionReceivable($sellerId), 0, $amount],
            ], $note ?? 'Auction commission paid by the seller', $adminId);
            DB::table('seller_commission_payments')->insert([
                'uuid' => $uuid, 'seller_id' => $sellerId, 'amount' => $amount, 'received_by' => $adminId,
                'note' => $note, 'journal_entry_id' => $entry->id,
            ]);
            Audit::record('finance.seller_commission_paid', after: ['payment' => $uuid, 'seller_id' => $sellerId, 'amount' => $amount]);

            return DB::table('seller_commission_payments')->where('uuid', $uuid)->first();
        });
    }

    public function createDriverPayout(int $driverId, int $amount, string $method, int $adminId, ?string $note): object
    {
        return DB::transaction(function () use ($driverId, $amount, $method, $adminId, $note) {
            $this->assertDriverPayoutFits($driverId, $amount, $method, null);
            $uuid = (string) Str::uuid7();
            DB::table('driver_payouts')->insert([
                'uuid' => $uuid, 'driver_id' => $driverId, 'amount' => $amount, 'method' => $method,
                'note' => $note, 'created_by' => $adminId,
            ]);
            Audit::record('finance.driver_payout_created', after: ['payout' => $uuid, 'driver_id' => $driverId, 'amount' => $amount, 'method' => $method]);

            return DB::table('driver_payouts')->where('uuid', $uuid)->first();
        });
    }

    public function payDriverPayout(string $uuid, int $adminId, ?string $reference): object
    {
        return DB::transaction(function () use ($uuid, $adminId, $reference) {
            $p = $this->lockPayout('driver_payouts', $uuid, ['requested']);
            if ((int) $p->created_by === $adminId) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }
            $this->assertDriverPayoutFits((int) $p->driver_id, (int) $p->amount, $p->method, (int) $p->id);
            $entry = $this->ledger->post('driver_payout', 'driver_payout', $p->uuid, 'driver_payout:'.$p->uuid, [
                [Account::driverPayable((int) $p->driver_id), (int) $p->amount, 0],
                [$p->method === 'cod_offset' ? Account::driverCodHeld((int) $p->driver_id) : Account::cash(), 0, (int) $p->amount],
            ], $reference ? "Driver payout ($reference)" : 'Driver payout', $adminId);
            DB::table('driver_payouts')->where('id', $p->id)->update([
                'status' => 'paid', 'paid_by' => $adminId, 'paid_at' => now(), 'journal_entry_id' => $entry->id, 'updated_at' => now(),
            ]);
            Audit::record('finance.driver_payout_paid', after: ['payout' => $p->uuid, 'amount' => (int) $p->amount, 'reference' => $reference]);

            return DB::table('driver_payouts')->where('id', $p->id)->first();
        });
    }

    public function requestVendorPayout(int $businessId, int $amount, int $userId, ?string $note): object
    {
        return DB::transaction(function () use ($businessId, $amount, $userId, $note) {
            $available = $this->vendorAvailable($businessId, lock: true);
            if ($amount > $available) {
                throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => $available]);
            }
            $uuid = (string) Str::uuid7();
            DB::table('vendor_payouts')->insert(['uuid' => $uuid, 'business_id' => $businessId, 'amount' => $amount, 'note' => $note, 'requested_by' => $userId]);
            Audit::record('finance.vendor_payout_requested', after: ['payout' => $uuid, 'business_id' => $businessId, 'amount' => $amount]);

            return DB::table('vendor_payouts')->where('uuid', $uuid)->first();
        });
    }

    public function approveVendorPayout(string $uuid, int $adminId): object
    {
        return DB::transaction(function () use ($uuid, $adminId) {
            $p = $this->lockPayout('vendor_payouts', $uuid, ['requested']);
            DB::table('vendor_payouts')->where('id', $p->id)->update(['status' => 'approved', 'approved_by' => $adminId, 'approved_at' => now(), 'updated_at' => now()]);
            Audit::record('finance.vendor_payout_approved', after: ['payout' => $p->uuid, 'amount' => (int) $p->amount]);

            return DB::table('vendor_payouts')->where('id', $p->id)->first();
        });
    }

    /** Pays the business; any commission it owes (receivable) is netted from its payable in the same entry. */
    public function payVendorPayout(string $uuid, int $adminId, ?string $reference): object
    {
        return DB::transaction(function () use ($uuid, $adminId, $reference) {
            $p = $this->lockPayout('vendor_payouts', $uuid, ['approved']);
            if ((int) $p->approved_by === $adminId) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }
            $business = (int) $p->business_id;
            $payable = $this->ledger->balance(Account::vendorPayable($business), lock: true);
            $receivable = max(0, $this->ledger->balance(Account::vendorReceivable($business), lock: true));
            $netted = min($receivable, max(0, $payable - (int) $p->amount));
            if ((int) $p->amount + $receivable > $payable) {
                throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => max(0, $payable - $receivable)]);
            }
            $entry = $this->ledger->post('vendor_payout', 'vendor_payout', $p->uuid, 'vendor_payout:'.$p->uuid, [
                [Account::vendorPayable($business), (int) $p->amount + $netted, 0],
                [Account::vendorReceivable($business), 0, $netted],
                [Account::cash(), 0, (int) $p->amount],
            ], $reference ? "Payout to business ($reference)" : 'Payout to business', $adminId);
            DB::table('vendor_payouts')->where('id', $p->id)->update([
                'status' => 'paid', 'paid_by' => $adminId, 'paid_at' => now(), 'payment_reference' => $reference,
                'netted_amount' => $netted, 'journal_entry_id' => $entry->id, 'updated_at' => now(),
            ]);
            Audit::record('finance.vendor_payout_paid', after: ['payout' => $p->uuid, 'amount' => (int) $p->amount, 'netted' => $netted, 'reference' => $reference]);

            return DB::table('vendor_payouts')->where('id', $p->id)->first();
        });
    }

    public function rejectPayout(string $table, string $uuid, int $adminId, string $reason): object
    {
        return DB::transaction(function () use ($table, $uuid, $adminId, $reason) {
            $p = $this->lockPayout($table, $uuid, $table === 'vendor_payouts' ? ['requested', 'approved'] : ['requested']);
            DB::table($table)->where('id', $p->id)->update(['status' => 'rejected', 'rejected_by' => $adminId, 'rejection_reason' => mb_substr($reason, 0, 500), 'updated_at' => now()]);
            Audit::record('finance.'.($table === 'vendor_payouts' ? 'vendor' : 'driver').'_payout_rejected', after: ['payout' => $p->uuid, 'reason' => $reason]);

            return DB::table($table)->where('id', $p->id)->first();
        });
    }

    /**
     * What the business can ask for: owed (payable) − commission it owes (receivable) − payouts
     * already requested or approved.
     */
    public function vendorAvailable(int $businessId, bool $lock = false): int
    {
        $payable = $this->ledger->balance(Account::vendorPayable($businessId), $lock);
        $receivable = max(0, $this->ledger->balance(Account::vendorReceivable($businessId), $lock));
        $pending = (int) DB::table('vendor_payouts')->where('business_id', $businessId)->whereIn('status', ['requested', 'approved'])->sum('amount');

        return max(0, $payable - $receivable - $pending);
    }

    private function assertDriverPayoutFits(int $driverId, int $amount, string $method, ?int $exceptId): void
    {
        $owed = $this->ledger->balance(Account::driverPayable($driverId), lock: true);
        $pending = (int) DB::table('driver_payouts')->where('driver_id', $driverId)->where('status', 'requested')
            ->when($exceptId, fn ($q) => $q->where('id', '<>', $exceptId))->sum('amount');
        if ($amount > $owed - $pending) {
            throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => max(0, $owed - $pending)]);
        }
        if ($method === 'cod_offset') {
            $held = $this->ledger->balance(Account::driverCodHeld($driverId), lock: true);
            if ($amount > $held) {
                throw ProblemException::make(422, 'AMOUNT_EXCEEDS_BALANCE', ['available' => $held]);
            }
        }
    }

    private function lockPayout(string $table, string $uuid, array $from): object
    {
        $p = Str::isUuid($uuid) ? DB::table($table)->where('uuid', $uuid)->lockForUpdate()->first() : null;
        if ($p === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        if (! in_array($p->status, $from, true)) {
            throw ProblemException::make(409, 'PAYOUT_NOT_PENDING', ['status' => $p->status]);
        }

        return $p;
    }
}
