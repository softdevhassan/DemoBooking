<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string|null $company_name
 * @property string|null $company_address
 * @property string|null $company_phone
 * @property string|null $company_email
 * @property string|null $srb_registration_no
 * @property string|null $ntn_no
 * @property int $next_invoice_no
 * @property float $tax_rate
 * @property float $withholding_tax_rate
 * @property int|null $default_bill_account_id
 * @property string $default_bill_amount_type
 * @property int|null $default_srb_account_id
 * @property string $default_srb_amount_type
 * @property int|null $default_withholding_account_id
 * @property string $default_withholding_amount_type
 * @property string $fixed_description
 * @property int|null $updated_by
 */
class SrbSetting extends Model
{
    protected $fillable = [
        'company_name',
        'company_address',
        'company_phone',
        'company_email',
        'srb_registration_no',
        'ntn_no',
        'next_invoice_no',
        'tax_rate',
        'withholding_tax_rate',
        'default_bill_account_id',
        'default_bill_amount_type',
        'default_srb_account_id',
        'default_srb_amount_type',
        'default_withholding_account_id',
        'default_withholding_amount_type',
        'fixed_description',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'next_invoice_no' => 'integer',
            'tax_rate' => 'float',
            'withholding_tax_rate' => 'float',
        ];
    }

    public function defaultBillAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_bill_account_id');
    }

    public function defaultSrbAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_srb_account_id');
    }

    public function defaultWithholdingAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'default_withholding_account_id');
    }
}
