<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve existing records as To Pay while removing the retired mode.
        DB::table('bilties')->where('not_pay', true)->update([
            'not_pay' => false,
            'bilty_status' => 'TO_PAY',
        ]);
    }

    public function down(): void
    {
        // The retired mode is intentionally not restored.
    }
};
