<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $account_id
 * @property int $city_id
 * @property int $item_id
 * @property float $labour_rate
 * @property float $qty_rate
 * @property float $weight_rate
 * @property \Illuminate\Support\Carbon|null $effective_date
 * @property int|null $updated_by
 */
class ItemRate extends Model
{
    protected $fillable = [
        'account_id',
        'city_id',
        'item_id',
        'labour_rate',
        'qty_rate',
        'weight_rate',
        'effective_date',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'labour_rate' => 'float',
            'qty_rate' => 'float',
            'weight_rate' => 'float',
            'effective_date' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
