<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 100)->nullable();
            $table->text('address')->nullable();
            $table->text('info')->nullable();
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->unsignedBigInteger('petty_cash_account_id')->nullable();
            $table->unsignedBigInteger('expense_account_id')->nullable();
            $table->string('voucher_suffix', 10)->default('H');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('city_name');
            $table->string('warehouse')->nullable();
            $table->string('phone', 100)->nullable();
            $table->string('phone2', 100)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('senders', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 100)->nullable();
            $table->text('address')->nullable();
            $table->text('info')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receivers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 100)->nullable();
            $table->text('address')->nullable();
            $table->text('info')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('details')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('packing_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('details')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->string('vehicle_number');
            $table->string('driver_name')->nullable();
            $table->string('driver_phone', 100)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('packing_units');
        Schema::dropIfExists('items');
        Schema::dropIfExists('receivers');
        Schema::dropIfExists('senders');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('branches');
    }
};
