<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $bill_no
 * @property int $party_id
 * @property \Illuminate\Support\Carbon $bill_date
 * @property string $billing_mode
 * @property string|null $billing_month
 * @property \Illuminate\Support\Carbon|null $period_start
 * @property \Illuminate\Support\Carbon|null $period_end
 * @property int $bilties_count
 * @property float $total_qty
 * @property float $total_weight
 * @property float $sub_total
 * @property float $srb_percentage
 * @property float $srb_amount
 * @property float $grand_total
 * @property bool $has_home_delivery
 * @property float $total_home_delivery
 * @property array<string|int, float>|null $home_delivery_data
 * @property string|null $invoice_title
 * @property array<int, int>|null $bilty_ids
 * @property string|null $notes
 * @property int|null $created_by
 */
class PartyBill extends Model
{
    protected $fillable = [
        'bill_no',
        'party_id',
        'voucher_id',
        'bill_date',
        'billing_mode',
        'billing_month',
        'period_start',
        'period_end',
        'bilties_count',
        'total_qty',
        'total_weight',
        'sub_total',
        'srb_percentage',
        'srb_amount',
        'grand_total',
        'has_home_delivery',
        'total_home_delivery',
        'home_delivery_data',
        'invoice_title',
        'bilty_ids',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'bilties_count' => 'integer',
            'total_qty' => 'float',
            'total_weight' => 'float',
            'sub_total' => 'float',
            'srb_percentage' => 'float',
            'srb_amount' => 'float',
            'grand_total' => 'float',
            'has_home_delivery' => 'boolean',
            'total_home_delivery' => 'float',
            'home_delivery_data' => 'array',
            'bilty_ids' => 'array',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'party_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class, 'party_bill_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
