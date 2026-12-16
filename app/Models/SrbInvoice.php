<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $invoice_no
 * @property \Illuminate\Support\Carbon $invoice_date
 * @property string|null $reference_no
 * @property int $party_account_id
 * @property float $bill_amount
 * @property float $tax_rate
 * @property float $tax_amount
 * @property float $invoice_amount
 * @property float $withholding_tax_rate
 * @property float $withholding_tax_amount
 * @property float $total_amount
 * @property string $description
 * @property string|null $narration
 * @property int|null $voucher_id
 * @property int|null $updated_by
 */
class SrbInvoice extends Model
{
    protected $fillable = [
        'invoice_no',
        'invoice_date',
        'reference_no',
        'party_account_id',
        'bill_amount',
        'tax_rate',
        'tax_amount',
        'invoice_amount',
        'withholding_tax_rate',
        'withholding_tax_amount',
        'total_amount',
        'description',
        'narration',
        'voucher_id',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'bill_amount' => 'float',
            'tax_rate' => 'float',
            'tax_amount' => 'float',
            'invoice_amount' => 'float',
            'withholding_tax_rate' => 'float',
            'withholding_tax_amount' => 'float',
            'total_amount' => 'float',
        ];
    }

    public function partyAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'party_account_id');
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
