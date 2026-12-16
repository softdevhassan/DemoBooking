<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_dispatch', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('dispatch_date')->index();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->enum('status', ['DRAFT', 'PENDING', 'DISPATCHED'])->default('DRAFT')->index();
            $table->json('json_values')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('challans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('challan_no')->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->string('loading_clerk')->nullable();
            $table->dateTime('challan_date')->index();
            $table->decimal('delivery_amount', 12, 2)->default(0.00);
            $table->json('station_delivery_rates')->nullable();
            $table->decimal('challan_amount', 12, 2)->default(0.00);
            $table->foreignId('dispatch_id')->nullable()->constrained('truck_dispatch')->nullOnDelete();
            $table->json('city_ids')->nullable();
            $table->text('special_notes')->nullable();
            $table->enum('status', ['INCOMPLETE', 'COMPLETED', 'PENDING'])->default('INCOMPLETE')->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('party_bills', function (Blueprint $table): void {
            $table->id();
            $table->string('bill_no', 50)->unique();
            $table->foreignId('party_id')->constrained('accounts')->restrictOnDelete();
            $table->date('bill_date')->index();
            $table->enum('billing_mode', ['range', 'monthly'])->default('range');
            $table->string('billing_month', 20)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedInteger('bilties_count')->default(0);
            $table->decimal('total_qty', 12, 2)->default(0.00);
            $table->decimal('total_weight', 12, 2)->default(0.00);
            $table->decimal('sub_total', 15, 2)->default(0.00);
            $table->decimal('srb_percentage', 5, 2)->default(0.00);
            $table->decimal('srb_amount', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2)->default(0.00);
            $table->boolean('has_home_delivery')->default(false);
            $table->decimal('total_home_delivery', 15, 2)->default(0.00);
            $table->json('home_delivery_data')->nullable();
            $table->string('invoice_title')->nullable();
            $table->json('bilty_ids')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bilties', function (Blueprint $table): void {
            $table->id();
            $table->string('bilty_no', 50)->index();
            $table->string('public_token', 64)->unique();
            $table->enum('bilty_status', ['PAID', 'TO_PAY'])->default('TO_PAY')->index();
            $table->enum('bilty_type', ['AUTOMATIC', 'MANUAL'])->default('AUTOMATIC')->index();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('forwarded_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('sender_id')->constrained('senders')->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained('receivers')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('branch_id')->default(1)->constrained('branches')->restrictOnDelete();
            $table->foreignId('challan_id')->nullable()->constrained('challans')->nullOnDelete();
            $table->foreignId('party_bill_id')->nullable()->constrained('party_bills')->nullOnDelete();
            $table->dateTime('bilty_date')->index();
            $table->decimal('lifter', 10, 2)->default(0.00);
            $table->decimal('mazdori', 10, 2)->default(0.00);
            $table->decimal('bilty', 10, 2)->default(0.00);
            $table->string('dc_mark')->nullable();
            $table->decimal('other_exp', 10, 2)->default(0.00);
            $table->decimal('home_delivery', 10, 2)->default(0.00);
            $table->text('bilty_remarks')->nullable();
            $table->decimal('sub_total', 12, 2)->default(0.00);
            $table->decimal('discount', 12, 2)->default(0.00);
            $table->decimal('paid', 12, 2)->default(0.00);
            $table->decimal('due', 12, 2)->storedAs('sub_total - discount - paid');
            $table->boolean('not_pay')->default(false)->index();
            $table->boolean('is_cancelled')->default(false)->index();
            $table->dateTime('received_datetime')->nullable()->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bilty_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bilty_id')->constrained('bilties')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('packing_unit_id')->constrained('packing_units')->restrictOnDelete();
            $table->decimal('qty', 10, 2)->default(0.00);
            $table->decimal('qty_rate', 10, 2)->default(0.00);
            $table->decimal('weight', 10, 2)->default(0.00);
            $table->decimal('weight_rate', 10, 2)->default(0.00);
            $table->string('details')->nullable();
            $table->decimal('item_total', 12, 2)->storedAs('qty * qty_rate + weight * weight_rate');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bilty_entries');
        Schema::dropIfExists('bilties');
        Schema::dropIfExists('party_bills');
        Schema::dropIfExists('challans');
        Schema::dropIfExists('truck_dispatch');
    }
};
