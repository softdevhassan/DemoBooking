<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $info
 * @property int|null $updated_by
 */
class Receiver extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'info',
        'updated_by',
    ];

    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
