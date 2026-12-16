<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $voucher_no
 * @property \Illuminate\Support\Carbon $voucher_date
 * @property string $voucher_type
 * @property string|null $narration
 * @property float $total_debit
 * @property float $total_credit
 * @property int|null $bank_account_id
 * @property string|null $cheque_no
 * @property int|null $updated_by
 */
class Voucher extends Model
{
    protected $fillable = [
        'voucher_no',
        'voucher_date',
        'voucher_type',
        'narration',
        'total_debit',
        'total_credit',
        'bank_account_id',
        'cheque_no',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
            'total_debit' => 'float',
            'total_credit' => 'float',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'bank_account_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'voucher_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
