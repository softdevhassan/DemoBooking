<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $info
 * @property int|null $cash_account_id
 * @property int|null $petty_cash_account_id
 * @property int|null $expense_account_id
 * @property string $voucher_suffix
 * @property int|null $updated_by
 */
class Branch extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'info',
        'cash_account_id',
        'petty_cash_account_id',
        'expense_account_id',
        'voucher_suffix',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
