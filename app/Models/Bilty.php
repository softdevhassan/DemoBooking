<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $bilty_no
 * @property string $public_token
 * @property string $bilty_status
 * @property string $bilty_type
 * @property int $city_id
 * @property int|null $forwarded_city_id
 * @property int $sender_id
 * @property int $receiver_id
 * @property int $account_id
 * @property int $branch_id
 * @property int|null $challan_id
 * @property int|null $party_bill_id
 * @property \Illuminate\Support\Carbon $bilty_date
 * @property float $lifter
 * @property float $mazdori
 * @property float $bilty
 * @property string|null $dc_mark
 * @property float $other_exp
 * @property float $home_delivery
 * @property string|null $bilty_remarks
 * @property float $sub_total
 * @property float $discount
 * @property float $paid
 * @property float $due
 * @property bool $not_pay
 * @property bool $is_cancelled
 * @property \Illuminate\Support\Carbon|null $received_datetime
 * @property int|null $updated_by
 */
class Bilty extends Model
{
    protected $table = 'bilties';

    protected $fillable = [
        'bilty_no',
        'public_token',
        'bilty_status',
        'bilty_type',
        'city_id',
        'forwarded_city_id',
        'sender_id',
        'receiver_id',
        'account_id',
        'branch_id',
        'challan_id',
        'party_bill_id',
        'bilty_date',
        'lifter',
        'mazdori',
        'bilty',
        'dc_mark',
        'other_exp',
        'home_delivery',
        'bilty_remarks',
        'sub_total',
        'discount',
        'paid',
        'not_pay',
        'is_cancelled',
        'received_datetime',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'bilty_date' => 'datetime',
            'lifter' => 'float',
            'mazdori' => 'float',
            'bilty' => 'float',
            'other_exp' => 'float',
            'home_delivery' => 'float',
            'sub_total' => 'float',
            'discount' => 'float',
            'paid' => 'float',
            'due' => 'float',
            'not_pay' => 'boolean',
            'is_cancelled' => 'boolean',
            'received_datetime' => 'datetime',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function forwardedCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'forwarded_city_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Sender::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Receiver::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function challan(): BelongsTo
    {
        return $this->belongsTo(Challan::class);
    }

    public function partyBill(): BelongsTo
    {
        return $this->belongsTo(PartyBill::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(BiltyEntry::class, 'bilty_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
