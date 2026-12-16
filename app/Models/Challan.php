<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $challan_no
 * @property int $vehicle_id
 * @property string|null $loading_clerk
 * @property \Illuminate\Support\Carbon $challan_date
 * @property float $delivery_amount
 * @property array<string, mixed>|null $station_delivery_rates
 * @property float $challan_amount
 * @property int|null $dispatch_id
 * @property array<int, int>|null $city_ids
 * @property string|null $special_notes
 * @property string $status
 * @property int|null $updated_by
 */
class Challan extends Model
{
    protected $fillable = [
        'challan_no',
        'vehicle_id',
        'loading_clerk',
        'challan_date',
        'delivery_amount',
        'station_delivery_rates',
        'challan_amount',
        'dispatch_id',
        'city_ids',
        'special_notes',
        'status',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'challan_no' => 'integer',
            'challan_date' => 'datetime',
            'delivery_amount' => 'float',
            'station_delivery_rates' => 'array',
            'challan_amount' => 'float',
            'city_ids' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(TruckDispatch::class, 'dispatch_id');
    }

    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class, 'challan_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
