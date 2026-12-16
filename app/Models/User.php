<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string $email
 * @property string|null $phone
 * @property string $password
 * @property string|null $avatar
 * @property int|null $branch_id
 * @property bool $is_super
 * @property bool $is_system
 * @property bool $is_active
 * @property bool $must_change_password
 * @property array<int, string>|null $allowed_routes
 * @property string|null $details
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'avatar',
        'branch_id',
        'is_super',
        'is_system',
        'is_active',
        'must_change_password',
        'allowed_routes',
        'details',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'allowed_routes' => 'array',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function alertReads(): HasMany
    {
        return $this->hasMany(AlertRead::class);
    }

    public function hasRouteAccess(string $slug): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->is_super) {
            return true;
        }

        return in_array($slug, $this->allowed_routes ?? [], true);
    }
}
