<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $path
 * @property int $hits
 * @property \Illuminate\Support\Carbon $last_seen_at
 */
class NotFoundLog extends Model
{
    protected $fillable = [
        'path',
        'hits',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }
}
