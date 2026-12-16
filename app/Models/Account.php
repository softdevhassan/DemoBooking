<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $account_code
 * @property string $account_title
 * @property int|null $parent_id
 * @property int $level
 * @property string $account_type
 * @property bool $is_srb_party
 * @property float $srb_percentage
 * @property float $wht_percentage
 * @property bool $is_header
 * @property int $position
 * @property string $status
 * @property string|null $s_tax_no
 * @property string|null $ntn_no
 * @property string|null $cnic_no
 * @property string|null $phone_no
 * @property string|null $sms_cell_no
 * @property string|null $mailing_email
 * @property string|null $address
 * @property int|null $updated_by
 */
class Account extends Model
{
    protected $fillable = [
        'account_code',
        'account_title',
        'parent_id',
        'level',
        'account_type',
        'is_srb_party',
        'srb_percentage',
        'wht_percentage',
        'is_header',
        'position',
        'status',
        's_tax_no',
        'ntn_no',
        'cnic_no',
        'phone_no',
        'sms_cell_no',
        'mailing_email',
        'address',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_srb_party' => 'boolean',
            'srb_percentage' => 'float',
            'wht_percentage' => 'float',
            'is_header' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id')->orderBy('position')->orderBy('account_code');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'account_id');
    }

    public function bilties(): HasMany
    {
        return $this->hasMany(Bilty::class, 'account_id');
    }

    public function partyBills(): HasMany
    {
        return $this->hasMany(PartyBill::class, 'party_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
