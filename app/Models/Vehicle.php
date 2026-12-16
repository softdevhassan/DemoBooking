<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $vehicle_number
 * @property string|null $driver_name
 * @property string|null $driver_phone
 * @property int|null $updated_by
 */
class Vehicle extends Model
{
    protected $fillable = [
        'vehicle_number',
        'driver_name',
        'driver_phone',
        'updated_by',
    ];

    public function challans(): HasMany
    {
        return $this->hasMany(Challan::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(TruckDispatch::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
