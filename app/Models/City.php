<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $city_name
 * @property string|null $warehouse
 * @property string|null $phone
 * @property string|null $phone2
 * @property int|null $updated_by
 */
class City extends Model
{
    protected $fillable = [
        'city_name',
        'warehouse',
        'phone',
        'phone2',
        'updated_by',
    ];

    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class);
    }

    public function warehouseUsers(): HasMany
    {
        return $this->hasMany(WarehouseUser::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
