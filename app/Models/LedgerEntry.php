<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property string $transaction_type
 * @property int $transaction_by_id
 * @property int $account_id
 * @property int|null $voucher_id
 * @property float $debit_amount
 * @property float $credit_amount
 * @property string|null $entry_type
 * @property string|null $description
 * @property int|null $updated_by
 */
class LedgerEntry extends Model
{
    protected $table = 'ledger';

    protected $fillable = [
        'transaction_date',
        'transaction_type',
        'transaction_by_id',
        'account_id',
        'voucher_id',
        'debit_amount',
        'credit_amount',
        'entry_type',
        'description',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'debit_amount' => 'float',
            'credit_amount' => 'float',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
