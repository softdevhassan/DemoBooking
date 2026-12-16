<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Bilty;
use App\Models\Challan;
use App\Models\PartyBill;
use App\Models\Voucher;
use Carbon\Carbon;

final class NumberingService
{
    /**
     * Generates next Bilty number in A-0001..A-9999 format with letter prefix rollover.
     */
    public function nextBiltyNo(): string
    {
        $latest = Bilty::query()
            ->where('bilty_type', 'AUTOMATIC')
            ->orderByDesc('id')
            ->value('bilty_no');

        if (! $latest || ! preg_match('/^([A-Z]+)-(\d{4,})$/', (string) $latest, $matches)) {
            $candidate = 'A-0001';
        } else {
            $prefix = $matches[1];
            $num = (int) $matches[2] + 1;
            if ($num > 9999) {
                $prefix = $this->incrementPrefix($prefix);
                $num = 1;
            }
            $candidate = sprintf('%s-%04d', $prefix, $num);
        }

        while (Bilty::query()->where('bilty_no', $candidate)->exists()) {
            preg_match('/^([A-Z]+)-(\d+)$/', $candidate, $m);
            $prefix = $m[1] ?? 'A';
            $num = (int) ($m[2] ?? 0) + 1;
            if ($num > 9999) {
                $prefix = $this->incrementPrefix($prefix);
                $num = 1;
            }
            $candidate = sprintf('%s-%04d', $prefix, $num);
        }

        return $candidate;
    }

    public function nextChallanNo(): int
    {
        return ((int) Challan::query()->max('challan_no')) + 1;
    }

    public function nextPartyBillNo(): string
    {
        $maxId = PartyBill::query()->pluck('bill_no')
            ->map(static function (string $no): int {
                return preg_match('/^B-(\d+)$/', $no, $m) ? (int) $m[1] : 0;
            })
            ->max() ?? 0;

        $next = $maxId + 1;
        $candidate = sprintf('B-%04d', $next);
        while (PartyBill::query()->where('bill_no', $candidate)->exists()) {
            $next++;
            $candidate = sprintf('B-%04d', $next);
        }

        return $candidate;
    }

    public function nextVoucherNo(string $type, string|\DateTimeInterface $date, int $branchId = 1): string
    {
        $type = strtoupper($type);
        $branch = Branch::query()->find($branchId);
        $suffix = $branch?->voucher_suffix ?? 'H';

        if ($type === 'CB' || $type === 'PC') {
            $prefix = $type === 'PC' ? 'PCB' : 'CB'.$suffix;
            $maxNum = Voucher::query()
                ->where('voucher_no', 'like', $prefix.'%')
                ->pluck('voucher_no')
                ->map(static function (string $no) use ($prefix): int {
                    $rest = substr($no, strlen($prefix));

                    return ctype_digit($rest) ? (int) $rest : 0;
                })
                ->max() ?? 0;

            $seq = $maxNum + 1;
            $candidate = sprintf('%s%03d', $prefix, $seq);
            while (Voucher::query()->where('voucher_no', $candidate)->exists()) {
                $seq++;
                $candidate = sprintf('%s%03d', $prefix, $seq);
            }

            return $candidate;
        }

        $ymd = Carbon::parse($date)->format('ymd');
        $prefix = $type.$ymd;
        $maxNum = Voucher::query()
            ->where('voucher_no', 'like', $prefix.'%')
            ->pluck('voucher_no')
            ->map(static function (string $no) use ($prefix): int {
                $rest = substr($no, strlen($prefix));

                return ctype_digit($rest) ? (int) $rest : 0;
            })
            ->max() ?? 0;

        $seq = $maxNum + 1;
        $candidate = sprintf('%s%03d', $prefix, $seq);
        while (Voucher::query()->where('voucher_no', $candidate)->exists()) {
            $seq++;
            $candidate = sprintf('%s%03d', $prefix, $seq);
        }

        return $candidate;
    }

    public function nextAccountCode(?int $parentId = null): string
    {
        if ($parentId === null) {
            $maxRoot = Account::query()
                ->whereNull('parent_id')
                ->pluck('account_code')
                ->map(static fn (string $c): int => (int) $c)
                ->max() ?? 0;

            return (string) ($maxRoot + 1);
        }

        $parent = Account::query()->findOrFail($parentId);
        $prefix = $parent->account_code.'.';
        $maxChild = Account::query()
            ->where('parent_id', $parentId)
            ->pluck('account_code')
            ->map(static function (string $code) use ($prefix): int {
                $tail = str_starts_with($code, $prefix) ? substr($code, strlen($prefix)) : $code;

                return (int) explode('.', $tail)[0];
            })
            ->max() ?? 0;

        $next = $maxChild + 1;
        $candidate = $prefix.$next;
        while (Account::query()->where('account_code', $candidate)->exists()) {
            $next++;
            $candidate = $prefix.$next;
        }

        return $candidate;
    }

    private function incrementPrefix(string $prefix): string
    {
        $chars = str_split($prefix);
        for ($i = count($chars) - 1; $i >= 0; $i--) {
            if ($chars[$i] !== 'Z') {
                $chars[$i] = chr(ord($chars[$i]) + 1);

                return implode('', $chars);
            }
            $chars[$i] = 'A';
        }

        return 'A'.implode('', $chars);
    }
}
