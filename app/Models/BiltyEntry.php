<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $bilty_id
 * @property int $item_id
 * @property int $packing_unit_id
 * @property float $qty
 * @property float $qty_rate
 * @property float $weight
 * @property float $weight_rate
 * @property string|null $details
 * @property float $item_total
 */
class BiltyEntry extends Model
{
    protected $fillable = [
        'bilty_id',
        'item_id',
        'packing_unit_id',
        'qty',
        'qty_rate',
        'weight',
        'weight_rate',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'qty_rate' => 'float',
            'weight' => 'float',
            'weight_rate' => 'float',
            'item_total' => 'float',
        ];
    }

    public function bilty(): BelongsTo
    {
        return $this->belongsTo(Bilty::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function packingUnit(): BelongsTo
    {
        return $this->belongsTo(PackingUnit::class);
    }
}
