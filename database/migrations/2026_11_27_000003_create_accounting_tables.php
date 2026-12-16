<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('account_code', 100)->unique();
            $table->string('account_title');
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->enum('account_type', ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])->default('ASSET');
            $table->boolean('is_srb_party')->default(false);
            $table->decimal('srb_percentage', 5, 2)->default(0.00);
            $table->decimal('wht_percentage', 5, 2)->default(7.00);
            $table->boolean('is_header')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->string('s_tax_no', 100)->nullable();
            $table->string('ntn_no', 100)->nullable();
            $table->string('cnic_no', 100)->nullable();
            $table->string('phone_no', 100)->nullable();
            $table->string('sms_cell_no', 100)->nullable();
            $table->string('mailing_email')->nullable();
            $table->text('address')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['account_type', 'level']);
        });

        Schema::create('item_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->decimal('labour_rate', 12, 2)->default(0.00);
            $table->decimal('qty_rate', 12, 2)->default(0.00);
            $table->decimal('weight_rate', 12, 2)->default(0.00);
            $table->date('effective_date')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['account_id', 'city_id', 'item_id']);
        });

        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('voucher_no', 100)->unique();
            $table->date('voucher_date')->index();
            $table->enum('voucher_type', ['JV', 'CV', 'DV', 'CB', 'PC'])->default('JV')->index();
            $table->text('narration')->nullable();
            $table->decimal('total_debit', 15, 2)->default(0.00);
            $table->decimal('total_credit', 15, 2)->default(0.00);
            $table->foreignId('bank_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('cheque_no', 100)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ledger', function (Blueprint $table): void {
            $table->id();
            $table->date('transaction_date')->index();
            $table->string('transaction_type', 50)->index();
            $table->unsignedBigInteger('transaction_by_id')->default(1);
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->cascadeOnDelete();
            $table->decimal('debit_amount', 15, 2)->default(0.00);
            $table->decimal('credit_amount', 15, 2)->default(0.00);
            $table->enum('entry_type', ['DR', 'CR'])->nullable();
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['account_id', 'transaction_date']);
        });

        Schema::create('srb_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name')->nullable();
            $table->text('company_address')->nullable();
            $table->string('company_phone', 100)->nullable();
            $table->string('company_email')->nullable();
            $table->string('srb_registration_no', 100)->nullable();
            $table->string('ntn_no', 100)->nullable();
            $table->unsignedInteger('next_invoice_no')->default(1);
            $table->decimal('tax_rate', 5, 2)->default(15.00);
            $table->decimal('withholding_tax_rate', 5, 2)->default(20.00);
            $table->foreignId('default_bill_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->enum('default_bill_amount_type', ['DR', 'CR'])->default('CR');
            $table->foreignId('default_srb_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->enum('default_srb_amount_type', ['DR', 'CR'])->default('DR');
            $table->foreignId('default_withholding_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->enum('default_withholding_amount_type', ['DR', 'CR'])->default('CR');
            $table->string('fixed_description')->default('INTER CITY GOODS TRANSPORT SERVICES');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('srb_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_no', 100)->unique();
            $table->date('invoice_date')->index();
            $table->string('reference_no', 100)->nullable();
            $table->foreignId('party_account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('bill_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(15.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('invoice_amount', 12, 2)->default(0.00);
            $table->decimal('withholding_tax_rate', 5, 2)->default(20.00);
            $table->decimal('withholding_tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->string('description')->default('INTER CITY GOODS TRANSPORT SERVICES');
            $table->text('narration')->nullable();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('srb_invoices');
        Schema::dropIfExists('srb_settings');
        Schema::dropIfExists('ledger');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('item_rates');
        Schema::dropIfExists('accounts');
    }
};
