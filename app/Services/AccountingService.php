<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\SrbInvoice;
use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class AccountingService
{
    public function __construct(
        private readonly NumberingService $numbering,
    ) {}

    /**
     * Returns all accounts ordered for hierarchical tree display with balances.
     *
     * @return Collection<int, Account>
     */
    public function getAccountsWithBalances(?string $search = null, ?string $type = null): Collection
    {
        $openingByAccount = LedgerEntry::query()
            ->where('transaction_type', 'OPENING')
            ->selectRaw('account_id, SUM(debit_amount - credit_amount) as net_opening')
            ->groupBy('account_id')
            ->pluck('net_opening', 'account_id');

        $balanceByAccount = LedgerEntry::query()
            ->selectRaw('account_id, SUM(debit_amount - credit_amount) as net_balance')
            ->groupBy('account_id')
            ->pluck('net_balance', 'account_id');

        $query = Account::query()
            ->with('parent')
            ->orderBy('account_code')
            ->orderBy('position');

        if ($type !== null && $type !== '') {
            $query->where('account_type', $type);
        }

        if ($search !== null && $search !== '') {
            $term = '%'.$search.'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('account_code', 'like', $term)
                    ->orWhere('account_title', 'like', $term)
                    ->orWhere('phone_no', 'like', $term)
                    ->orWhere('ntn_no', 'like', $term);
            });
        }

        $accounts = $query->get();

        foreach ($accounts as $account) {
            $opening = (float) ($openingByAccount[$account->id] ?? 0.0);
            $balance = (float) ($balanceByAccount[$account->id] ?? 0.0);
            $account->setAttribute('opening_balance', abs($opening));
            $account->setAttribute('opening_type', $opening < 0 ? 'CR' : 'DR');
            $account->setAttribute('current_balance', $balance);
        }

        return $accounts;
    }

    /**
     * Create a new Chart of Accounts entry and sync its opening balance to the ledger.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAccount(array $data, ?int $userId = null): Account
    {
        return DB::transaction(function () use ($data, $userId): Account {
            $parentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;
            $level = 1;
            $accountType = (string) ($data['account_type'] ?? 'ASSET');

            if ($parentId !== null) {
                $parent = Account::query()->findOrFail($parentId);
                $level = min(4, $parent->level + 1);
                if (empty($data['account_type'])) {
                    $accountType = $parent->account_type;
                }
            }

            $code = trim((string) ($data['account_code'] ?? ''));
            if ($code === '') {
                $code = $this->numbering->nextAccountCode($parentId);
            }

            $isHeader = (bool) ($data['is_header'] ?? false);

            $account = Account::query()->create([
                'account_code' => $code,
                'account_title' => trim((string) $data['account_title']),
                'parent_id' => $parentId,
                'level' => $level,
                'account_type' => $accountType,
                'is_srb_party' => (bool) ($data['is_srb_party'] ?? false),
                'srb_percentage' => (float) ($data['srb_percentage'] ?? 0.0),
                'wht_percentage' => (float) ($data['wht_percentage'] ?? 7.0),
                'is_header' => $isHeader,
                'position' => (int) ($data['position'] ?? 0),
                'status' => (string) ($data['status'] ?? 'ACTIVE'),
                's_tax_no' => $data['s_tax_no'] ?? null,
                'ntn_no' => $data['ntn_no'] ?? null,
                'cnic_no' => $data['cnic_no'] ?? null,
                'phone_no' => $data['phone_no'] ?? null,
                'sms_cell_no' => $data['sms_cell_no'] ?? null,
                'mailing_email' => $data['mailing_email'] ?? null,
                'address' => $data['address'] ?? null,
                'updated_by' => $userId,
            ]);

            $this->syncOpeningBalance(
                $account,
                (float) ($data['opening_balance'] ?? 0.0),
                (string) ($data['opening_type'] ?? 'DR'),
                (string) ($data['opening_date'] ?? now()->toDateString()),
                $userId,
            );

            return $account;
        });
    }

    /**
     * Update an account and sync its opening balance to the ledger.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAccount(Account $account, array $data, ?int $userId = null): Account
    {
        return DB::transaction(function () use ($account, $data, $userId): Account {
            $parentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;
            if ($parentId === $account->id) {
                throw new InvalidArgumentException('An account cannot be its own parent.');
            }

            $level = 1;
            if ($parentId !== null) {
                $parent = Account::query()->findOrFail($parentId);
                $level = min(4, $parent->level + 1);
            }

            $account->update([
                'account_code' => trim((string) ($data['account_code'] ?? $account->account_code)),
                'account_title' => trim((string) $data['account_title']),
                'parent_id' => $parentId,
                'level' => $level,
                'account_type' => (string) ($data['account_type'] ?? $account->account_type),
                'is_srb_party' => (bool) ($data['is_srb_party'] ?? false),
                'srb_percentage' => (float) ($data['srb_percentage'] ?? 0.0),
                'wht_percentage' => (float) ($data['wht_percentage'] ?? 7.0),
                'is_header' => (bool) ($data['is_header'] ?? false),
                'position' => (int) ($data['position'] ?? $account->position),
                'status' => (string) ($data['status'] ?? $account->status),
                's_tax_no' => $data['s_tax_no'] ?? null,
                'ntn_no' => $data['ntn_no'] ?? null,
                'cnic_no' => $data['cnic_no'] ?? null,
                'phone_no' => $data['phone_no'] ?? null,
                'sms_cell_no' => $data['sms_cell_no'] ?? null,
                'mailing_email' => $data['mailing_email'] ?? null,
                'address' => $data['address'] ?? null,
                'updated_by' => $userId,
            ]);

            $this->syncOpeningBalance(
                $account,
                (float) ($data['opening_balance'] ?? 0.0),
                (string) ($data['opening_type'] ?? 'DR'),
                (string) ($data['opening_date'] ?? now()->toDateString()),
                $userId,
            );

            return $account->fresh() ?? $account;
        });
    }

    /**
     * Safely delete an account only if it has no children or transaction references.
     */
    public function deleteAccount(Account $account): void
    {
        if ($account->children()->exists()) {
            throw new RuntimeException('Cannot delete account because it has child accounts.');
        }

        if ($account->ledgerEntries()->where('transaction_type', '!=', 'OPENING')->exists()) {
            throw new RuntimeException('Cannot delete account because it has posted ledger transactions.');
        }

        if ($account->bilties()->exists()) {
            throw new RuntimeException('Cannot delete account because it is referenced in bilties.');
        }

        if ($account->partyBills()->exists()) {
            throw new RuntimeException('Cannot delete account because it is referenced in party bills.');
        }

        if (SrbInvoice::query()->where('party_account_id', $account->id)->exists()) {
            throw new RuntimeException('Cannot delete account because it is referenced in SRB invoices.');
        }

        if (Voucher::query()->where('bank_account_id', $account->id)->exists()) {
            throw new RuntimeException('Cannot delete account because it is used as a bank/cash account in vouchers.');
        }

        DB::transaction(static function () use ($account): void {
            $account->ledgerEntries()->where('transaction_type', 'OPENING')->delete();
            $account->delete();
        });
    }

    /**
     * Sync an account's opening balance directly to the ledger table.
     */
    private function syncOpeningBalance(
        Account $account,
        float $amount,
        string $entryType,
        string $date,
        ?int $userId = null,
    ): void {
        if ($account->is_header || $amount <= 0.0) {
            LedgerEntry::query()
                ->where('account_id', $account->id)
                ->where('transaction_type', 'OPENING')
                ->whereNull('voucher_id')
                ->delete();

            return;
        }

        $type = strtoupper($entryType) === 'CR' ? 'CR' : 'DR';
        $debit = $type === 'DR' ? round($amount, 2) : 0.0;
        $credit = $type === 'CR' ? round($amount, 2) : 0.0;

        $existing = LedgerEntry::query()
            ->where('account_id', $account->id)
            ->where('transaction_type', 'OPENING')
            ->whereNull('voucher_id')
            ->first();

        if ($existing !== null) {
            $existing->update([
                'transaction_date' => $date,
                'debit_amount' => $debit,
                'credit_amount' => $credit,
                'entry_type' => $type,
                'description' => 'Opening Balance',
                'updated_by' => $userId,
            ]);
        } else {
            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => 'OPENING',
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $account->id,
                'voucher_id' => null,
                'debit_amount' => $debit,
                'credit_amount' => $credit,
                'entry_type' => $type,
                'description' => 'Opening Balance',
                'updated_by' => $userId,
            ]);
        }
    }

    /**
     * Create a JV, CV, or DV voucher with balanced ledger entries.
     *
     * @param  array<string, mixed>  $data
     */
    public function createVoucher(array $data, ?int $userId = null): Voucher
    {
        return DB::transaction(function () use ($data, $userId): Voucher {
            $type = strtoupper((string) $data['voucher_type']);
            $date = (string) $data['voucher_date'];
            $voucherNo = ! empty($data['voucher_no'])
                ? trim((string) $data['voucher_no'])
                : $this->numbering->nextVoucherNo($type, $date);

            $prepared = $this->prepareVoucherLines($type, $data);

            $voucher = Voucher::query()->create([
                'voucher_no' => $voucherNo,
                'voucher_date' => $date,
                'voucher_type' => $type,
                'narration' => $data['narration'] ?? null,
                'total_debit' => $prepared['total'],
                'total_credit' => $prepared['total'],
                'bank_account_id' => $prepared['bank_account_id'],
                'cheque_no' => $prepared['cheque_no'],
                'updated_by' => $userId,
            ]);

            $this->insertVoucherLedgerEntries($voucher, $prepared['entries'], $userId);

            return $voucher->load(['entries.account', 'bankAccount']);
        });
    }

    /**
     * Update an existing Cashbook (CBH) or Petty Cash (PCB) double-entry voucher.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCashbookEntry(Voucher $voucher, string $bookType, array $data, ?int $userId = null): Voucher
    {
        $type = strtoupper($bookType) === 'PC' ? 'PC' : 'CB';
        $cashAccount = $this->getCashAccount($type);
        $contraAccountId = (int) $data['contra_account_id'];

        if ($contraAccountId === $cashAccount->id) {
            throw new InvalidArgumentException('Contra account cannot be the same as the cash account.');
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $mode = strtoupper((string) $data['mode']);
        if (! in_array($mode, ['RECEIPT', 'PAYMENT'], true)) {
            throw new InvalidArgumentException('Invalid cashbook mode.');
        }

        return DB::transaction(static function () use ($voucher, $type, $cashAccount, $contraAccountId, $amount, $mode, $data, $userId): Voucher {
            $date = (string) $data['transaction_date'];
            $description = ! empty($data['description']) ? trim((string) $data['description']) : null;

            $voucher->update([
                'voucher_date' => $date,
                'narration' => $description,
                'total_debit' => $amount,
                'total_credit' => $amount,
                'bank_account_id' => $cashAccount->id,
                'updated_by' => $userId,
            ]);

            $voucher->entries()->delete();

            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => $type,
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $cashAccount->id,
                'voucher_id' => $voucher->id,
                'debit_amount' => $mode === 'RECEIPT' ? $amount : 0.0,
                'credit_amount' => $mode === 'PAYMENT' ? $amount : 0.0,
                'entry_type' => $mode === 'RECEIPT' ? 'DR' : 'CR',
                'description' => $description,
                'updated_by' => $userId,
            ]);

            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => $type,
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $contraAccountId,
                'voucher_id' => $voucher->id,
                'debit_amount' => $mode === 'PAYMENT' ? $amount : 0.0,
                'credit_amount' => $mode === 'RECEIPT' ? $amount : 0.0,
                'entry_type' => $mode === 'PAYMENT' ? 'DR' : 'CR',
                'description' => $description,
                'updated_by' => $userId,
            ]);

            return $voucher->load(['entries.account', 'bankAccount']);
        });
    }

    /**
     * Update an existing JV, CV, or DV voucher and replace its ledger entries.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVoucher(Voucher $voucher, array $data, ?int $userId = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $data, $userId): Voucher {
            $type = $voucher->voucher_type;
            $prepared = $this->prepareVoucherLines($type, $data);

            $voucher->update([
                'voucher_date' => (string) $data['voucher_date'],
                'narration' => $data['narration'] ?? null,
                'total_debit' => $prepared['total'],
                'total_credit' => $prepared['total'],
                'bank_account_id' => $prepared['bank_account_id'],
                'cheque_no' => $prepared['cheque_no'],
                'updated_by' => $userId,
            ]);

            $voucher->entries()->delete();
            $this->insertVoucherLedgerEntries($voucher, $prepared['entries'], $userId);

            return $voucher->fresh(['entries.account', 'bankAccount']) ?? $voucher;
        });
    }

    /**
     * Delete a voucher and its ledger entries.
     */
    public function deleteVoucher(Voucher $voucher): void
    {
        DB::transaction(static function () use ($voucher): void {
            $voucher->entries()->delete();
            $voucher->delete();
        });
    }

    /**
     * Validate and normalize lines for JV, CV, or DV.
     *
     * @param  array<string, mixed>  $data
     * @return array{total: float, bank_account_id: int|null, cheque_no: string|null, entries: array<int, array{account_id: int, debit_amount: float, credit_amount: float, entry_type: string, description: string|null}>}
     */
    private function prepareVoucherLines(string $type, array $data): array
    {
        $rawLines = $data['lines'] ?? [];
        if (! is_array($rawLines) || count($rawLines) === 0) {
            throw new InvalidArgumentException('At least one voucher line is required.');
        }

        if ($type === 'JV') {
            $entries = [];
            $totalDebit = 0.0;
            $totalCredit = 0.0;

            foreach ($rawLines as $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                $debit = round((float) ($line['debit_amount'] ?? 0), 2);
                $credit = round((float) ($line['credit_amount'] ?? 0), 2);

                if ($accountId <= 0 || ($debit <= 0 && $credit <= 0)) {
                    continue;
                }
                if ($debit > 0 && $credit > 0) {
                    throw new InvalidArgumentException('A single JV line cannot have both Debit and Credit amounts.');
                }

                $entries[] = [
                    'account_id' => $accountId,
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'entry_type' => $debit > 0 ? 'DR' : 'CR',
                    'description' => ! empty($line['description']) ? (string) $line['description'] : ($data['narration'] ?? null),
                ];

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            if (count($entries) < 2) {
                throw new InvalidArgumentException('Journal Voucher (JV) requires at least 2 valid lines.');
            }

            if (abs($totalDebit - $totalCredit) > 0.01 || $totalDebit <= 0) {
                throw new InvalidArgumentException('Journal Voucher must balance (Total Debit must equal Total Credit and be greater than zero).');
            }

            return [
                'total' => round($totalDebit, 2),
                'bank_account_id' => null,
                'cheque_no' => null,
                'entries' => $entries,
            ];
        }

        if ($type === 'CV' || $type === 'DV') {
            $bankAccountId = (int) ($data['bank_account_id'] ?? 0);
            if ($bankAccountId <= 0) {
                throw new InvalidArgumentException('Bank/Cash account is required for '.$type.' vouchers.');
            }

            $chequeNo = ! empty($data['cheque_no']) ? trim((string) $data['cheque_no']) : null;
            $entries = [];
            $totalAmount = 0.0;

            foreach ($rawLines as $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                $amount = round((float) ($line['amount'] ?? ($type === 'CV' ? ($line['credit_amount'] ?? 0) : ($line['debit_amount'] ?? 0))), 2);

                if ($accountId <= 0 || $amount <= 0) {
                    continue;
                }

                $entries[] = [
                    'account_id' => $accountId,
                    'debit_amount' => $type === 'DV' ? $amount : 0.0,
                    'credit_amount' => $type === 'CV' ? $amount : 0.0,
                    'entry_type' => $type === 'DV' ? 'DR' : 'CR',
                    'description' => ! empty($line['description']) ? (string) $line['description'] : ($data['narration'] ?? null),
                ];

                $totalAmount += $amount;
            }

            if (count($entries) === 0 || $totalAmount <= 0) {
                throw new InvalidArgumentException($type.' voucher requires at least 1 line with an amount greater than zero.');
            }

            // Auto-balance against bank_account_id
            $bankDescription = $data['narration'] ?? null;
            if ($chequeNo !== null) {
                $bankDescription = trim(($bankDescription ? $bankDescription.' ' : '').'(Cheque: '.$chequeNo.')');
            }

            $entries[] = [
                'account_id' => $bankAccountId,
                'debit_amount' => $type === 'CV' ? round($totalAmount, 2) : 0.0,
                'credit_amount' => $type === 'DV' ? round($totalAmount, 2) : 0.0,
                'entry_type' => $type === 'CV' ? 'DR' : 'CR',
                'description' => $bankDescription,
            ];

            return [
                'total' => round($totalAmount, 2),
                'bank_account_id' => $bankAccountId,
                'cheque_no' => $chequeNo,
                'entries' => $entries,
            ];
        }

        throw new InvalidArgumentException('Unsupported voucher type: '.$type);
    }

    /**
     * @param  array<int, array{account_id: int, debit_amount: float, credit_amount: float, entry_type: string, description: string|null}>  $entries
     */
    private function insertVoucherLedgerEntries(Voucher $voucher, array $entries, ?int $userId = null): void
    {
        foreach ($entries as $entry) {
            LedgerEntry::query()->create([
                'transaction_date' => $voucher->voucher_date->toDateString(),
                'transaction_type' => $voucher->voucher_type,
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $entry['account_id'],
                'voucher_id' => $voucher->id,
                'debit_amount' => $entry['debit_amount'],
                'credit_amount' => $entry['credit_amount'],
                'entry_type' => $entry['entry_type'],
                'description' => $entry['description'],
                'updated_by' => $userId,
            ]);
        }
    }

    /**
     * Resolve the designated Cashbook (1.1.1.1) or Petty Cash (1.1.1.4) account.
     */
    public function getCashAccount(string $bookType): Account
    {
        $code = strtoupper($bookType) === 'PC' ? '1.1.1.4' : '1.1.1.1';

        return Account::query()->where('account_code', $code)->firstOrFail();
    }

    /**
     * Build single-date Cashbook or Petty Cash summary with opening/closing balances.
     *
     * @return array{
     *     account: Account,
     *     date: string,
     *     opening_balance: float,
     *     entries: Collection<int, LedgerEntry>,
     *     total_receipts: float,
     *     total_payments: float,
     *     closing_balance: float
     * }
     */
    public function getCashbookSummary(string $bookType, string $date): array
    {
        $account = $this->getCashAccount($bookType);

        $openingBalance = (float) LedgerEntry::query()
            ->where('account_id', $account->id)
            ->where(static function ($q) use ($date): void {
                $q->where('transaction_date', '<', $date)
                    ->orWhere(static function ($q2) use ($date): void {
                        $q2->where('transaction_date', $date)
                            ->where('transaction_type', 'OPENING');
                    });
            })
            ->selectRaw('COALESCE(SUM(debit_amount - credit_amount), 0) as bal')
            ->value('bal');

        $entries = LedgerEntry::query()
            ->with(['voucher.entries.account'])
            ->where('account_id', $account->id)
            ->where('transaction_date', $date)
            ->where('transaction_type', '!=', 'OPENING')
            ->orderBy('id')
            ->get();

        $totalReceipts = (float) $entries->sum('debit_amount');
        $totalPayments = (float) $entries->sum('credit_amount');
        $closingBalance = round($openingBalance + $totalReceipts - $totalPayments, 2);

        return [
            'account' => $account,
            'date' => $date,
            'opening_balance' => round($openingBalance, 2),
            'entries' => $entries,
            'total_receipts' => round($totalReceipts, 2),
            'total_payments' => round($totalPayments, 2),
            'closing_balance' => $closingBalance,
        ];
    }

    /**
     * Record a Cashbook (CBH) or Petty Cash (PCB) Receipt or Payment (including inter-cash transfers).
     *
     * @param  array<string, mixed>  $data
     */
    public function recordCashbookEntry(string $bookType, array $data, ?int $userId = null): Voucher
    {
        $type = strtoupper($bookType) === 'PC' ? 'PC' : 'CB';
        $cashAccount = $this->getCashAccount($type);
        $contraAccountId = (int) $data['contra_account_id'];

        if ($contraAccountId === $cashAccount->id) {
            throw new InvalidArgumentException('Contra account cannot be the same as the cash account.');
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $mode = strtoupper((string) $data['mode']);
        if (! in_array($mode, ['RECEIPT', 'PAYMENT'], true)) {
            throw new InvalidArgumentException('Invalid cashbook mode.');
        }

        return DB::transaction(function () use ($type, $cashAccount, $contraAccountId, $amount, $mode, $data, $userId): Voucher {
            $date = (string) $data['transaction_date'];
            $voucherNo = $this->numbering->nextVoucherNo($type, $date);
            $description = ! empty($data['description']) ? trim((string) $data['description']) : null;

            $voucher = Voucher::query()->create([
                'voucher_no' => $voucherNo,
                'voucher_date' => $date,
                'voucher_type' => $type,
                'narration' => $description,
                'total_debit' => $amount,
                'total_credit' => $amount,
                'bank_account_id' => $cashAccount->id,
                'cheque_no' => null,
                'updated_by' => $userId,
            ]);

            $cashDebit = $mode === 'RECEIPT' ? $amount : 0.0;
            $cashCredit = $mode === 'PAYMENT' ? $amount : 0.0;
            $contraDebit = $mode === 'PAYMENT' ? $amount : 0.0;
            $contraCredit = $mode === 'RECEIPT' ? $amount : 0.0;

            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => $type,
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $cashAccount->id,
                'voucher_id' => $voucher->id,
                'debit_amount' => $cashDebit,
                'credit_amount' => $cashCredit,
                'entry_type' => $mode === 'RECEIPT' ? 'DR' : 'CR',
                'description' => $description,
                'updated_by' => $userId,
            ]);

            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => $type,
                'transaction_by_id' => $userId ?? 1,
                'account_id' => $contraAccountId,
                'voucher_id' => $voucher->id,
                'debit_amount' => $contraDebit,
                'credit_amount' => $contraCredit,
                'entry_type' => $mode === 'PAYMENT' ? 'DR' : 'CR',
                'description' => $description,
                'updated_by' => $userId,
            ]);

            return $voucher->load(['entries.account']);
        });
    }

    /**
     * Build account ledger with Balance B/F, running DR/CR balance, and SRB invoice deep links.
     *
     * @return array{
     *     account: Account,
     *     balance_bf: float,
     *     starting_balance: float,
     *     entries: LengthAwarePaginator|Collection<int, LedgerEntry>,
     *     period_debit: float,
     *     period_credit: float,
     *     closing_balance: float,
     *     srb_by_voucher: Collection<int, SrbInvoice>
     * }
     */
    public function getAccountLedger(
        int $accountId,
        ?string $fromDate = null,
        ?string $toDate = null,
        bool $paginate = true,
        int $perPage = 100,
    ): array {
        $account = Account::query()->findOrFail($accountId);

        $balanceBf = 0.0;
        if ($fromDate !== null && $fromDate !== '') {
            $balanceBf = (float) LedgerEntry::query()
                ->where('account_id', $accountId)
                ->where('transaction_date', '<', $fromDate)
                ->selectRaw('COALESCE(SUM(debit_amount - credit_amount), 0) as bal')
                ->value('bal');
        }

        $query = LedgerEntry::query()
            ->with('voucher')
            ->where('account_id', $accountId)
            ->orderBy('transaction_date')
            ->orderBy('id');

        if ($fromDate !== null && $fromDate !== '') {
            $query->where('transaction_date', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $query->where('transaction_date', '<=', $toDate);
        }

        $totalsRow = (clone $query)
            ->reorder()
            ->selectRaw('COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->first();

        $periodDebit = (float) ($totalsRow?->total_dr ?? 0.0);
        $periodCredit = (float) ($totalsRow?->total_cr ?? 0.0);
        $closingBalance = round($balanceBf + $periodDebit - $periodCredit, 2);

        if ($paginate) {
            $entries = $query->paginate($perPage)->withQueryString();
            $currentPage = $entries->currentPage();
            $startingBalance = $balanceBf;

            if ($currentPage > 1) {
                $offset = ($currentPage - 1) * $perPage;
                $priorNet = (float) LedgerEntry::query()
                    ->where('account_id', $accountId)
                    ->when($fromDate, static fn ($q, string $d) => $q->where('transaction_date', '>=', $d))
                    ->when($toDate, static fn ($q, string $d) => $q->where('transaction_date', '<=', $d))
                    ->orderBy('transaction_date')
                    ->orderBy('id')
                    ->limit($offset)
                    ->get(['debit_amount', 'credit_amount'])
                    ->sum(static fn (LedgerEntry $e): float => $e->debit_amount - $e->credit_amount);

                $startingBalance = round($balanceBf + $priorNet, 2);
            }

            $voucherIds = $entries->getCollection()->pluck('voucher_id')->filter()->unique()->values();
        } else {
            $entries = $query->get();
            $startingBalance = $balanceBf;
            $voucherIds = $entries->pluck('voucher_id')->filter()->unique()->values();
        }

        $srbByVoucher = $voucherIds->isNotEmpty()
            ? SrbInvoice::query()->whereIn('voucher_id', $voucherIds)->get()->keyBy('voucher_id')
            : collect();

        return [
            'account' => $account,
            'balance_bf' => round($balanceBf, 2),
            'starting_balance' => round($startingBalance, 2),
            'entries' => $entries,
            'period_debit' => round($periodDebit, 2),
            'period_credit' => round($periodCredit, 2),
            'closing_balance' => $closingBalance,
            'srb_by_voucher' => $srbByVoucher,
        ];
    }

    /** Return the complete ledger when no account filter is selected. */
    public function getAllLedger(?string $fromDate = null, ?string $toDate = null, int $perPage = 100): array
    {
        $query = LedgerEntry::query()
            ->with(['account', 'voucher'])
            ->when($fromDate, static fn ($q, string $date) => $q->where('transaction_date', '>=', $date))
            ->when($toDate, static fn ($q, string $date) => $q->where('transaction_date', '<=', $date))
            ->orderBy('transaction_date')
            ->orderBy('id');

        $totals = (clone $query)->reorder()
            ->selectRaw('COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->first();
        $entries = $query->paginate($perPage)->withQueryString();
        $voucherIds = $entries->getCollection()->pluck('voucher_id')->filter()->unique()->values();

        return [
            'account' => null,
            'balance_bf' => 0.0,
            'starting_balance' => 0.0,
            'entries' => $entries,
            'period_debit' => (float) ($totals?->total_dr ?? 0),
            'period_credit' => (float) ($totals?->total_cr ?? 0),
            'closing_balance' => round((float) ($totals?->total_dr ?? 0) - (float) ($totals?->total_cr ?? 0), 2),
            'srb_by_voucher' => $voucherIds->isNotEmpty()
                ? SrbInvoice::query()->whereIn('voucher_id', $voucherIds)->get()->keyBy('voucher_id')
                : collect(),
        ];
    }
}
