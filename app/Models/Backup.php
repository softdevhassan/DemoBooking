<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $filename
 * @property string $type
 * @property int $size_bytes
 * @property string $checksum
 * @property int|null $created_by
 */
class Backup extends Model
{
    protected $fillable = [
        'filename',
        'type',
        'size_bytes',
        'checksum',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
