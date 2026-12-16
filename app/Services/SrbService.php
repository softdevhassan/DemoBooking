<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\SrbInvoice;
use App\Models\SrbSetting;
use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class SrbService
{
    public function __construct(
        private readonly NumberingService $numbering,
    ) {}

    public function getSettings(): SrbSetting
    {
        $settings = SrbSetting::query()->first();
        if ($settings) {
            return $settings;
        }

        return SrbSetting::query()->create([
            'company_name' => 'Demo Booking',
            'tax_rate' => 15.00,
            'withholding_tax_rate' => 20.00,
            'next_invoice_no' => 1,
            'default_bill_amount_type' => 'CR',
            'default_srb_amount_type' => 'DR',
            'default_withholding_amount_type' => 'CR',
            'fixed_description' => 'INTER CITY GOODS TRANSPORT SERVICES',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, int $userId): SrbSetting
    {
        $settings = $this->getSettings();
        $settings->update([
            'company_name' => $data['company_name'] ?? $settings->company_name,
            'company_address' => $data['company_address'] ?? null,
            'company_phone' => $data['company_phone'] ?? null,
            'company_email' => $data['company_email'] ?? null,
            'srb_registration_no' => $data['srb_registration_no'] ?? null,
            'ntn_no' => $data['ntn_no'] ?? null,
            'next_invoice_no' => (int) ($data['next_invoice_no'] ?? $settings->next_invoice_no),
            'tax_rate' => (float) ($data['tax_rate'] ?? 15.00),
            'withholding_tax_rate' => (float) ($data['withholding_tax_rate'] ?? 20.00),
            'default_bill_account_id' => ! empty($data['default_bill_account_id']) ? (int) $data['default_bill_account_id'] : null,
            'default_bill_amount_type' => (string) ($data['default_bill_amount_type'] ?? 'CR'),
            'default_srb_account_id' => ! empty($data['default_srb_account_id']) ? (int) $data['default_srb_account_id'] : null,
            'default_srb_amount_type' => (string) ($data['default_srb_amount_type'] ?? 'DR'),
            'default_withholding_account_id' => ! empty($data['default_withholding_account_id']) ? (int) $data['default_withholding_account_id'] : null,
            'default_withholding_amount_type' => (string) ($data['default_withholding_amount_type'] ?? 'CR'),
            'fixed_description' => (string) ($data['fixed_description'] ?? 'INTER CITY GOODS TRANSPORT SERVICES'),
            'updated_by' => $userId,
        ]);

        return $settings->fresh();
    }

    /**
     * @return array{bill_amount: float, tax_rate: float, tax_amount: float, invoice_amount: float, withholding_tax_rate: float, withholding_tax_amount: float, total_amount: float}
     */
    public function calculateAmounts(float $billAmount, float $taxRate, float $whtRate): array
    {
        $billAmount = round($billAmount, 2);
        $taxAmount = round($billAmount * ($taxRate / 100), 2);
        $invoiceAmount = round($billAmount + $taxAmount, 2);
        $whtAmount = round($taxAmount * ($whtRate / 100), 2);
        $totalAmount = round($invoiceAmount - $whtAmount, 2);

        return [
            'bill_amount' => $billAmount,
            'tax_rate' => round($taxRate, 2),
            'tax_amount' => $taxAmount,
            'invoice_amount' => $invoiceAmount,
            'withholding_tax_rate' => round($whtRate, 2),
            'withholding_tax_amount' => $whtAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public function nextInvoiceNo(): string
    {
        $settings = $this->getSettings();
        $seq = max(1, (int) $settings->next_invoice_no);
        $candidate = sprintf('SRB-%04d', $seq);
        while (SrbInvoice::query()->where('invoice_no', $candidate)->exists()) {
            $seq++;
            $candidate = sprintf('SRB-%04d', $seq);
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listInvoices(array $filters): LengthAwarePaginator
    {
        $query = SrbInvoice::query()
            ->with(['partyAccount', 'voucher'])
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('invoice_no', 'like', $term)
                    ->orWhere('reference_no', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('partyAccount', fn ($aq) => $aq->where('account_title', 'like', $term));
            });
        }

        if (! empty($filters['party_account_id'])) {
            $query->where('party_account_id', (int) $filters['party_account_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('invoice_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('invoice_date', '<=', (string) $filters['date_to']);
        }

        return $query->paginate(100)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data, int $userId): SrbInvoice
    {
        return DB::transaction(function () use ($data, $userId): SrbInvoice {
            $settings = $this->getSettings();
            $taxRate = isset($data['tax_rate']) ? (float) $data['tax_rate'] : (float) $settings->tax_rate;
            $whtRate = isset($data['withholding_tax_rate']) ? (float) $data['withholding_tax_rate'] : (float) $settings->withholding_tax_rate;
            $calc = $this->calculateAmounts((float) $data['bill_amount'], $taxRate, $whtRate);

            $invoiceNo = ! empty($data['invoice_no']) ? trim((string) $data['invoice_no']) : $this->nextInvoiceNo();
            $invoiceDate = (string) $data['invoice_date'];

            $voucher = Voucher::query()->create([
                'voucher_no' => $this->numbering->nextVoucherNo('JV', $invoiceDate),
                'voucher_date' => $invoiceDate,
                'voucher_type' => 'JV',
                'narration' => sprintf('SRB Tax Invoice %s - %s', $invoiceNo, (string) ($data['narration'] ?? $settings->fixed_description)),
                'total_debit' => $calc['invoice_amount'],
                'total_credit' => $calc['invoice_amount'],
                'updated_by' => $userId,
            ]);

            $invoice = SrbInvoice::query()->create([
                'invoice_no' => $invoiceNo,
                'invoice_date' => $invoiceDate,
                'reference_no' => $data['reference_no'] ?? null,
                'party_account_id' => (int) $data['party_account_id'],
                'bill_amount' => $calc['bill_amount'],
                'tax_rate' => $calc['tax_rate'],
                'tax_amount' => $calc['tax_amount'],
                'invoice_amount' => $calc['invoice_amount'],
                'withholding_tax_rate' => $calc['withholding_tax_rate'],
                'withholding_tax_amount' => $calc['withholding_tax_amount'],
                'total_amount' => $calc['total_amount'],
                'description' => (string) ($data['description'] ?? $settings->fixed_description),
                'narration' => $data['narration'] ?? null,
                'voucher_id' => $voucher->id,
                'updated_by' => $userId,
            ]);

            $this->postLedgerEntries($invoice, $voucher, $settings, $userId);

            if (preg_match('/^SRB-(\d+)$/', $invoiceNo, $m)) {
                $num = (int) $m[1];
                if ($num >= (int) $settings->next_invoice_no) {
                    $settings->update(['next_invoice_no' => $num + 1, 'updated_by' => $userId]);
                }
            } else {
                $settings->increment('next_invoice_no');
            }

            return $invoice->fresh(['partyAccount', 'voucher']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateInvoice(SrbInvoice $invoice, array $data, int $userId): SrbInvoice
    {
        return DB::transaction(function () use ($invoice, $data, $userId): SrbInvoice {
            $settings = $this->getSettings();
            $taxRate = isset($data['tax_rate']) ? (float) $data['tax_rate'] : (float) $invoice->tax_rate;
            $whtRate = isset($data['withholding_tax_rate']) ? (float) $data['withholding_tax_rate'] : (float) $invoice->withholding_tax_rate;
            $calc = $this->calculateAmounts((float) $data['bill_amount'], $taxRate, $whtRate);

            $invoiceDate = (string) $data['invoice_date'];
            $invoiceNo = ! empty($data['invoice_no']) ? trim((string) $data['invoice_no']) : $invoice->invoice_no;

            $voucher = $invoice->voucher;
            if (! $voucher) {
                $voucher = Voucher::query()->create([
                    'voucher_no' => $this->numbering->nextVoucherNo('JV', $invoiceDate),
                    'voucher_date' => $invoiceDate,
                    'voucher_type' => 'JV',
                    'narration' => sprintf('SRB Tax Invoice %s', $invoiceNo),
                    'total_debit' => $calc['invoice_amount'],
                    'total_credit' => $calc['invoice_amount'],
                    'updated_by' => $userId,
                ]);
            } else {
                $voucher->update([
                    'voucher_date' => $invoiceDate,
                    'narration' => sprintf('SRB Tax Invoice %s - %s', $invoiceNo, (string) ($data['narration'] ?? $settings->fixed_description)),
                    'total_debit' => $calc['invoice_amount'],
                    'total_credit' => $calc['invoice_amount'],
                    'updated_by' => $userId,
                ]);
            }

            LedgerEntry::query()
                ->where('transaction_type', 'SRB_INV')
                ->where('transaction_by_id', $invoice->id)
                ->delete();

            $invoice->update([
                'invoice_no' => $invoiceNo,
                'invoice_date' => $invoiceDate,
                'reference_no' => $data['reference_no'] ?? null,
                'party_account_id' => (int) $data['party_account_id'],
                'bill_amount' => $calc['bill_amount'],
                'tax_rate' => $calc['tax_rate'],
                'tax_amount' => $calc['tax_amount'],
                'invoice_amount' => $calc['invoice_amount'],
                'withholding_tax_rate' => $calc['withholding_tax_rate'],
                'withholding_tax_amount' => $calc['withholding_tax_amount'],
                'total_amount' => $calc['total_amount'],
                'description' => (string) ($data['description'] ?? $settings->fixed_description),
                'narration' => $data['narration'] ?? null,
                'voucher_id' => $voucher->id,
                'updated_by' => $userId,
            ]);

            $this->postLedgerEntries($invoice->fresh(), $voucher, $settings, $userId);

            return $invoice->fresh(['partyAccount', 'voucher']);
        });
    }

    public function deleteInvoice(SrbInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            LedgerEntry::query()
                ->where('transaction_type', 'SRB_INV')
                ->where('transaction_by_id', $invoice->id)
                ->delete();

            $voucherId = $invoice->voucher_id;
            $invoice->delete();

            if ($voucherId) {
                Voucher::query()->where('id', $voucherId)->delete();
            }
        });
    }

    private function postLedgerEntries(SrbInvoice $invoice, Voucher $voucher, SrbSetting $settings, int $userId): void
    {
        $billAccountId = $settings->default_bill_account_id
            ?? Account::query()->where('account_code', '5.1.2')->value('id')
            ?? Account::query()->where('account_code', '5.1.1')->value('id');

        $srbAccountId = $settings->default_srb_account_id
            ?? Account::query()->where('account_code', '4.2.1')->value('id');

        $whtAccountId = $settings->default_withholding_account_id
            ?? $srbAccountId;

        $descBase = sprintf('SRB Invoice %s (%s)', $invoice->invoice_no, $invoice->description);
        $date = $invoice->invoice_date->toDateString();

        // 1. Debit Party Account with net receivable (total_amount)
        if ($invoice->total_amount > 0) {
            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => 'SRB_INV',
                'transaction_by_id' => $invoice->id,
                'account_id' => $invoice->party_account_id,
                'voucher_id' => $voucher->id,
                'debit_amount' => $invoice->total_amount,
                'credit_amount' => 0.00,
                'entry_type' => 'DR',
                'description' => $descBase,
                'updated_by' => $userId,
            ]);
        }

        // 2. Debit Withholding Tax Account (if any) so Total DR = total_amount + wht = invoice_amount
        if ($invoice->withholding_tax_amount > 0 && $whtAccountId) {
            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => 'SRB_INV',
                'transaction_by_id' => $invoice->id,
                'account_id' => $whtAccountId,
                'voucher_id' => $voucher->id,
                'debit_amount' => $invoice->withholding_tax_amount,
                'credit_amount' => 0.00,
                'entry_type' => 'DR',
                'description' => $descBase.' - SRB Withholding Tax',
                'updated_by' => $userId,
            ]);
        }

        // 3. Credit Revenue / Bill Account with bill_amount
        if ($invoice->bill_amount > 0 && $billAccountId) {
            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => 'SRB_INV',
                'transaction_by_id' => $invoice->id,
                'account_id' => $billAccountId,
                'voucher_id' => $voucher->id,
                'debit_amount' => 0.00,
                'credit_amount' => $invoice->bill_amount,
                'entry_type' => 'CR',
                'description' => $descBase.' - Freight Services',
                'updated_by' => $userId,
            ]);
        }

        // 4. Credit SRB Tax Account with tax_amount
        if ($invoice->tax_amount > 0 && $srbAccountId) {
            LedgerEntry::query()->create([
                'transaction_date' => $date,
                'transaction_type' => 'SRB_INV',
                'transaction_by_id' => $invoice->id,
                'account_id' => $srbAccountId,
                'voucher_id' => $voucher->id,
                'debit_amount' => 0.00,
                'credit_amount' => $invoice->tax_amount,
                'entry_type' => 'CR',
                'description' => $descBase.' - SRB Sales Tax '.$invoice->tax_rate.'%',
                'updated_by' => $userId,
            ]);
        }
    }

    public function numberToWords(float $amount): string
    {
        $whole = (int) floor($amount);
        $fraction = (int) round(($amount - $whole) * 100);

        $words = $this->convertIntegerToWords($whole).' Rupees';
        if ($fraction > 0) {
            $words .= ' and '.$this->convertIntegerToWords($fraction).' Paisa';
        }

        return trim($words).' Only';
    }

    private function convertIntegerToWords(int $num): string
    {
        if ($num === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $parts = [];
        if ($num >= 10000000) {
            $crores = intdiv($num, 10000000);
            $parts[] = $this->convertIntegerToWords($crores).' Crore';
            $num %= 10000000;
        }
        if ($num >= 100000) {
            $lakhs = intdiv($num, 100000);
            $parts[] = $this->convertIntegerToWords($lakhs).' Lakh';
            $num %= 100000;
        }
        if ($num >= 1000) {
            $thousands = intdiv($num, 1000);
            $parts[] = $this->convertIntegerToWords($thousands).' Thousand';
            $num %= 1000;
        }
        if ($num >= 100) {
            $hundreds = intdiv($num, 100);
            $parts[] = $ones[$hundreds].' Hundred';
            $num %= 100;
        }
        if ($num >= 20) {
            $t = intdiv($num, 10);
            $o = $num % 10;
            $parts[] = trim($tens[$t].($o > 0 ? ' '.$ones[$o] : ''));
        } elseif ($num > 0) {
            $parts[] = $ones[$num];
        }

        return implode(' ', $parts);
    }
}
