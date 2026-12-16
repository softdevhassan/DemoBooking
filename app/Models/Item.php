<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $details
 * @property int|null $updated_by
 */
class Item extends Model
{
    protected $fillable = [
        'name',
        'details',
        'updated_by',
    ];

    public function itemRates(): HasMany
    {
        return $this->hasMany(ItemRate::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
