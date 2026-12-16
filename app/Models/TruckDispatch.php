<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property \Illuminate\Support\Carbon $dispatch_date
 * @property int $vehicle_id
 * @property string|null $remarks
 * @property string $status
 * @property array<string, mixed>|null $json_values
 * @property int|null $updated_by
 */
class TruckDispatch extends Model
{
    protected $table = 'truck_dispatch';

    protected $fillable = [
        'dispatch_date',
        'vehicle_id',
        'remarks',
        'status',
        'json_values',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'dispatch_date' => 'datetime',
            'json_values' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function challans(): HasMany
    {
        return $this->hasMany(Challan::class, 'dispatch_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
