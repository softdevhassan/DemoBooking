<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\BiltyEntry;
use App\Models\Branch;
use App\Models\Challan;
use App\Models\City;
use App\Models\Item;
use App\Models\ItemRate;
use App\Models\LedgerEntry;
use App\Models\PackingUnit;
use App\Models\PartyBill;
use App\Models\Receiver;
use App\Models\Sender;
use App\Models\Setting;
use App\Models\SrbInvoice;
use App\Models\SrbSetting;
use App\Models\TruckDispatch;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@demobooking.com',
                'phone' => '0300-8201001',
                'password' => Hash::make('admin123'),
                'is_super' => true,
                'is_system' => true,
                'is_active' => true,
                'must_change_password' => true,
                'allowed_routes' => [],
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'ops_clerk'],
            [
                'name' => 'Bilal Ahmed',
                'email' => 'ops@demobooking.com',
                'phone' => '0321-5550101',
                'password' => Hash::make('StaffPass123!'),
                'is_super' => false,
                'is_system' => false,
                'is_active' => true,
                'must_change_password' => false,
                'allowed_routes' => ['dashboard', 'bilties', 'bilties.create', 'challans', 'challans.create'],
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'accountant'],
            [
                'name' => 'Sanaullah Khan',
                'email' => 'accounts@demobooking.com',
                'phone' => '0333-5550202',
                'password' => Hash::make('AccountsPass123!'),
                'is_super' => false,
                'is_system' => false,
                'is_active' => true,
                'must_change_password' => false,
                'allowed_routes' => ['dashboard', 'accounts', 'cashbook', 'pettycash', 'vouchers', 'vouchers.create', 'vouchers.print', 'ledger', 'party-bills', 'settlements', 'srb-invoices'],
            ]
        );

        $settings = [
            'brand_name' => 'Demo Booking',
            'full_name' => 'Demo Booking',
            'short_name' => 'DB',
            'tagline' => 'Inter-City Goods Transport & Logistics',
            'phones' => json_encode(['021-32351001', '0300-8201001']),
            'email' => 'info@demobooking.com',
            'address' => 'Plot 12, Truck Stand, Hawksbay Road, Karachi',
            'default_accent' => '#3B82F6',
            'print_bilty_margin_top' => '58mm',
            'print_challan_margin_top' => '1.4in',
            'print_dispatch_margin_top' => '1.4in',
            'print_voucher_margin_top' => '1.5in',
        ];
        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // 4-Level Chart of Accounts
        $coa = [
            ['code' => '1', 'title' => 'Assets', 'parent' => null, 'level' => 1, 'type' => 'ASSET', 'header' => true],
            ['code' => '1.1', 'title' => 'Current Assets', 'parent' => '1', 'level' => 2, 'type' => 'ASSET', 'header' => true],
            ['code' => '1.1.1', 'title' => 'Cash & Bank Balances', 'parent' => '1.1', 'level' => 3, 'type' => 'ASSET', 'header' => true],
            ['code' => '1.1.1.1', 'title' => 'Cashbook Head Office', 'parent' => '1.1.1', 'level' => 4, 'type' => 'ASSET', 'header' => false],
            ['code' => '1.1.1.4', 'title' => 'Petty Cash Head Office', 'parent' => '1.1.1', 'level' => 4, 'type' => 'ASSET', 'header' => false],
            ['code' => '1.1.1.5', 'title' => 'Meezan Bank Main A/C', 'parent' => '1.1.1', 'level' => 4, 'type' => 'ASSET', 'header' => false],
            ['code' => '1.1.1.6', 'title' => 'HBL Freight Collection A/C', 'parent' => '1.1.1', 'level' => 4, 'type' => 'ASSET', 'header' => false],
            ['code' => '1.1.3', 'title' => 'Trade Receivables & Parties', 'parent' => '1.1', 'level' => 3, 'type' => 'ASSET', 'header' => true],
            ['code' => '1.1.3.18', 'title' => 'Head Office To-Pay A/C', 'parent' => '1.1.3', 'level' => 4, 'type' => 'ASSET', 'header' => false],
            ['code' => '1.1.3.19', 'title' => 'Al-Noor Trading Co.', 'parent' => '1.1.3', 'level' => 4, 'type' => 'ASSET', 'header' => false, 'srb' => true, 'srb_pct' => 15.0, 'wht_pct' => 7.0],
            ['code' => '1.1.3.20', 'title' => 'Indus Foods Ltd.', 'parent' => '1.1.3', 'level' => 4, 'type' => 'ASSET', 'header' => false, 'srb' => true, 'srb_pct' => 15.0, 'wht_pct' => 7.0],
            ['code' => '1.1.3.21', 'title' => 'Crescent Pharma Distributors', 'parent' => '1.1.3', 'level' => 4, 'type' => 'ASSET', 'header' => false, 'srb' => false, 'srb_pct' => 0.0, 'wht_pct' => 7.0],

            ['code' => '2', 'title' => 'Liabilities', 'parent' => null, 'level' => 1, 'type' => 'LIABILITY', 'header' => true],
            ['code' => '2.1', 'title' => 'Current Liabilities', 'parent' => '2', 'level' => 2, 'type' => 'LIABILITY', 'header' => true],
            ['code' => '2.1.1', 'title' => 'Accounts Payable', 'parent' => '2.1', 'level' => 3, 'type' => 'LIABILITY', 'header' => true],
            ['code' => '2.1.1.1', 'title' => 'Vehicle Contractors Payable', 'parent' => '2.1.1', 'level' => 4, 'type' => 'LIABILITY', 'header' => false],
            ['code' => '2.1.1.2', 'title' => 'Pakistan Railways Payable', 'parent' => '2.1.1', 'level' => 4, 'type' => 'LIABILITY', 'header' => false],

            ['code' => '3', 'title' => 'Equity', 'parent' => null, 'level' => 1, 'type' => 'EQUITY', 'header' => true],
            ['code' => '3.1', 'title' => 'Owner Capital', 'parent' => '3', 'level' => 2, 'type' => 'EQUITY', 'header' => true],
            ['code' => '3.1.1', 'title' => 'Capital Account', 'parent' => '3.1', 'level' => 3, 'type' => 'EQUITY', 'header' => true],
            ['code' => '3.1.1.1', 'title' => 'Demo Booking Capital', 'parent' => '3.1.1', 'level' => 4, 'type' => 'EQUITY', 'header' => false],

            ['code' => '4', 'title' => 'Expenses', 'parent' => null, 'level' => 1, 'type' => 'EXPENSE', 'header' => true],
            ['code' => '4.1', 'title' => 'Operating Expenses', 'parent' => '4', 'level' => 2, 'type' => 'EXPENSE', 'header' => true],
            ['code' => '4.1.1', 'title' => 'Main Freight Expenses', 'parent' => '4.1', 'level' => 3, 'type' => 'EXPENSE', 'header' => true],
            ['code' => '4.1.1.5', 'title' => 'Bilty & Loading Expense', 'parent' => '4.1.1', 'level' => 4, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.1.1.6', 'title' => 'Diesel & Fuel Expense', 'parent' => '4.1.1', 'level' => 4, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.1.1.7', 'title' => 'Railway & Yard Expenses', 'parent' => '4.1.1', 'level' => 4, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.1.2', 'title' => 'Other Expenses', 'parent' => '4.1', 'level' => 3, 'type' => 'EXPENSE', 'header' => true],
            ['code' => '4.1.2.1', 'title' => 'Office & Godown Rent', 'parent' => '4.1.2', 'level' => 4, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.1.2.2', 'title' => 'Tea & Refreshment Expense', 'parent' => '4.1.2', 'level' => 4, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.2', 'title' => 'Tax Deductions', 'parent' => '4.1', 'level' => 2, 'type' => 'EXPENSE', 'header' => true],
            ['code' => '4.2.1', 'title' => 'SRB Sales Tax Withheld', 'parent' => '4.2', 'level' => 3, 'type' => 'EXPENSE', 'header' => false],
            ['code' => '4.2.2', 'title' => 'Income Tax WHT', 'parent' => '4.2', 'level' => 3, 'type' => 'EXPENSE', 'header' => false],

            ['code' => '5', 'title' => 'Revenue', 'parent' => null, 'level' => 1, 'type' => 'REVENUE', 'header' => true],
            ['code' => '5.1', 'title' => 'Transport Revenue', 'parent' => '5', 'level' => 2, 'type' => 'REVENUE', 'header' => true],
            ['code' => '5.1.1', 'title' => 'Freight & Bilty Income', 'parent' => '5.1', 'level' => 3, 'type' => 'REVENUE', 'header' => false],
            ['code' => '5.1.2', 'title' => 'SRB Transport Services Revenue', 'parent' => '5.1', 'level' => 3, 'type' => 'REVENUE', 'header' => false],
        ];

        $accMap = [];
        foreach ($coa as $pos => $row) {
            $parentId = $row['parent'] ? ($accMap[$row['parent']] ?? null) : null;
            $acc = Account::query()->updateOrCreate(
                ['account_code' => $row['code']],
                [
                    'account_title' => $row['title'],
                    'parent_id' => $parentId,
                    'level' => $row['level'],
                    'account_type' => $row['type'],
                    'is_header' => $row['header'],
                    'is_srb_party' => $row['srb'] ?? false,
                    'srb_percentage' => $row['srb_pct'] ?? 0.00,
                    'wht_percentage' => $row['wht_pct'] ?? 7.00,
                    'position' => $pos + 1,
                    'status' => 'ACTIVE',
                    'ntn_no' => ($row['srb'] ?? false) ? '4120987-1' : null,
                    's_tax_no' => ($row['srb'] ?? false) ? 'S-9988776-1' : null,
                    'updated_by' => $admin->id,
                ]
            );
            $accMap[$row['code']] = $acc->id;
        }

        $branch = Branch::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Head Office Karachi',
                'phone' => '021-32351001',
                'address' => 'Plot 12, Truck Stand, Hawksbay Road, Karachi',
                'cash_account_id' => $accMap['1.1.1.1'],
                'petty_cash_account_id' => $accMap['1.1.1.4'],
                'expense_account_id' => $accMap['4.1.1.5'],
                'voucher_suffix' => 'H',
                'updated_by' => $admin->id,
            ]
        );

        User::query()->update(['branch_id' => $branch->id]);

        SrbSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Demo Booking',
                'company_address' => 'Plot 12, Truck Stand, Hawksbay Road, Karachi',
                'company_phone' => '021-32351001',
                'company_email' => 'info@demobooking.com',
                'srb_registration_no' => 'S-1234567-8',
                'ntn_no' => '1234567-8',
                'next_invoice_no' => 3,
                'tax_rate' => 15.00,
                'withholding_tax_rate' => 20.00,
                'default_bill_account_id' => $accMap['5.1.2'],
                'default_bill_amount_type' => 'CR',
                'default_srb_account_id' => $accMap['4.2.1'],
                'default_srb_amount_type' => 'DR',
                'default_withholding_account_id' => $accMap['4.2.1'],
                'default_withholding_amount_type' => 'CR',
                'fixed_description' => 'INTER CITY GOODS TRANSPORT SERVICES',
                'updated_by' => $admin->id,
            ]
        );

        $cityModels = [];
        foreach ([
            ['city_name' => 'Lahore', 'warehouse' => 'Badami Bagh Truck Stand, Lahore', 'phone' => '042-37721001', 'phone2' => '0300-4401001'],
            ['city_name' => 'Islamabad', 'warehouse' => 'Sector I-11/4 Goods Adda, Islamabad', 'phone' => '051-4441002', 'phone2' => '0300-5501002'],
            ['city_name' => 'Multan', 'warehouse' => 'Vehari Chowk Transport Nagar, Multan', 'phone' => '061-6771003', 'phone2' => '0300-6601003'],
            ['city_name' => 'Faisalabad', 'warehouse' => 'Sargodha Road Goods Terminal, Faisalabad', 'phone' => '041-8811004', 'phone2' => '0300-7701004'],
            ['city_name' => 'Karachi', 'warehouse' => 'Plot 12, Truck Stand, Hawksbay Road, Karachi', 'phone' => '021-32351001', 'phone2' => '0300-8201001'],
        ] as $c) {
            $cityModels[] = City::query()->firstOrCreate(['city_name' => $c['city_name']], $c + ['updated_by' => $admin->id]);
        }

        $itemModels = [];
        foreach (['General Carton', 'Textile Bales', 'Food & Beverages', 'Machinery Parts'] as $name) {
            $itemModels[] = Item::query()->firstOrCreate(['name' => $name], ['details' => 'Standard commercial cargo', 'updated_by' => $admin->id]);
        }

        $unitModels = [];
        foreach (['Carton', 'Bundle', 'Bag', 'Drum', 'Crate'] as $name) {
            $unitModels[] = PackingUnit::query()->firstOrCreate(['name' => $name], ['updated_by' => $admin->id]);
        }

        $senders = [];
        foreach ([
            ['name' => 'Karachi Traders', 'phone' => '0300-1112233', 'address' => 'SITE Area, Karachi'],
            ['name' => 'Al-Noor Exports', 'phone' => '0321-2223344', 'address' => 'Korangi Industrial Area, Karachi'],
            ['name' => 'Indus Packaging Co.', 'phone' => '0333-3334455', 'address' => 'Landhi Industrial Area, Karachi'],
        ] as $s) {
            $senders[] = Sender::query()->firstOrCreate(['name' => $s['name']], $s + ['updated_by' => $admin->id]);
        }

        $receivers = [];
        foreach ([
            ['name' => 'Lahore Distributors', 'phone' => '0321-4445566', 'address' => 'Shah Alam Market, Lahore'],
            ['name' => 'Capital Enterprises', 'phone' => '0301-5556677', 'address' => 'Blue Area, Islamabad'],
            ['name' => 'Multan Cotton Mills', 'phone' => '0345-6667788', 'address' => 'Bosan Road, Multan'],
        ] as $r) {
            $receivers[] = Receiver::query()->firstOrCreate(['name' => $r['name']], $r + ['updated_by' => $admin->id]);
        }

        $vehicles = [];
        foreach ([
            ['vehicle_number' => 'KHI-4821', 'driver_name' => 'Muhammad Akram', 'driver_phone' => '0345-7778899'],
            ['vehicle_number' => 'LES-9012', 'driver_name' => 'Tariq Mahmood', 'driver_phone' => '0300-8889900'],
            ['vehicle_number' => 'KHI-7734', 'driver_name' => 'Zulfiqar Ali', 'driver_phone' => '0312-9990011'],
        ] as $v) {
            $vehicles[] = Vehicle::query()->firstOrCreate(['vehicle_number' => $v['vehicle_number']], $v + ['updated_by' => $admin->id]);
        }

        foreach ([
            [$accMap['1.1.3.19'], $cityModels[0]->id, $itemModels[0]->id, 250.0, 15.0, 20.0],
            [$accMap['1.1.3.19'], $cityModels[1]->id, $itemModels[1]->id, 400.0, 22.0, 30.0],
            [$accMap['1.1.3.20'], $cityModels[2]->id, $itemModels[2]->id, 300.0, 18.0, 25.0],
            [$accMap['1.1.3.21'], $cityModels[3]->id, $itemModels[3]->id, 550.0, 30.0, 40.0],
        ] as [$accId, $cId, $iId, $qRate, $wRate, $lRate]) {
            ItemRate::query()->firstOrCreate(
                ['account_id' => $accId, 'city_id' => $cId, 'item_id' => $iId],
                ['qty_rate' => $qRate, 'weight_rate' => $wRate, 'labour_rate' => $lRate, 'effective_date' => now()->toDateString(), 'updated_by' => $admin->id]
            );
        }

        if (Bilty::query()->count() === 0) {
            // 1. TO_PAY Bilty attached to COMPLETED Challan + DISPATCHED Truck Dispatch
            $b1 = Bilty::query()->create([
                'bilty_no' => 'A-0001',
                'public_token' => Str::random(32),
                'bilty_status' => 'TO_PAY',
                'bilty_type' => 'AUTOMATIC',
                'city_id' => $cityModels[0]->id,
                'sender_id' => $senders[0]->id,
                'receiver_id' => $receivers[0]->id,
                'account_id' => $accMap['1.1.3.18'],
                'branch_id' => $branch->id,
                'bilty_date' => now()->subDays(3),
                'lifter' => 200,
                'mazdori' => 300,
                'bilty' => 100,
                'sub_total' => 5600,
                'discount' => 0,
                'paid' => 600,
                'not_pay' => false,
                'updated_by' => $admin->id,
            ]);
            BiltyEntry::query()->create([
                'bilty_id' => $b1->id,
                'item_id' => $itemModels[0]->id,
                'packing_unit_id' => $unitModels[0]->id,
                'qty' => 20,
                'qty_rate' => 250,
                'weight' => 0,
                'weight_rate' => 0,
                'details' => 'Electronics cartons',
            ]);

            // 2. TO_PAY Bilty (Al-Noor Trading Co.)
            $b2 = Bilty::query()->create([
                'bilty_no' => 'A-0002',
                'public_token' => Str::random(32),
                'bilty_status' => 'TO_PAY',
                'bilty_type' => 'AUTOMATIC',
                'city_id' => $cityModels[1]->id,
                'sender_id' => $senders[1]->id,
                'receiver_id' => $receivers[1]->id,
                'account_id' => $accMap['1.1.3.19'],
                'branch_id' => $branch->id,
                'bilty_date' => now()->subDays(2),
                'home_delivery' => 500,
                'sub_total' => 12000,
                'discount' => 0,
                'paid' => 0,
                'updated_by' => $admin->id,
            ]);
            BiltyEntry::query()->create([
                'bilty_id' => $b2->id,
                'item_id' => $itemModels[1]->id,
                'packing_unit_id' => $unitModels[1]->id,
                'qty' => 30,
                'qty_rate' => 400,
                'weight' => 0,
                'weight_rate' => 0,
                'details' => 'Textile bales for testing',
            ]);

            // 3. PAID_CASH Bilty (Pending Challan)
            $b3 = Bilty::query()->create([
                'bilty_no' => 'A-0003',
                'public_token' => Str::random(32),
                'bilty_status' => 'PAID',
                'bilty_type' => 'AUTOMATIC',
                'city_id' => $cityModels[2]->id,
                'sender_id' => $senders[2]->id,
                'receiver_id' => $receivers[2]->id,
                'account_id' => $accMap['1.1.3.20'],
                'branch_id' => $branch->id,
                'bilty_date' => now()->subDay(),
                'sub_total' => 9000,
                'discount' => 0,
                'paid' => 9000,
                'not_pay' => false,
                'updated_by' => $admin->id,
            ]);
            BiltyEntry::query()->create([
                'bilty_id' => $b3->id,
                'item_id' => $itemModels[2]->id,
                'packing_unit_id' => $unitModels[2]->id,
                'qty' => 30,
                'qty_rate' => 300,
                'weight' => 0,
                'weight_rate' => 0,
                'details' => 'Food cartons prepaid',
            ]);

            // 4. MANUAL TO_PAY Bilty (Unchallaned)
            $b4 = Bilty::query()->create([
                'bilty_no' => 'M-1042',
                'public_token' => Str::random(32),
                'bilty_status' => 'TO_PAY',
                'bilty_type' => 'MANUAL',
                'city_id' => $cityModels[3]->id,
                'sender_id' => $senders[0]->id,
                'receiver_id' => $receivers[2]->id,
                'account_id' => $accMap['1.1.3.18'],
                'branch_id' => $branch->id,
                'bilty_date' => now()->subHours(10),
                'lifter' => 150,
                'mazdori' => 250,
                'sub_total' => 8650,
                'discount' => 0,
                'paid' => 0,
                'not_pay' => false,
                'updated_by' => $admin->id,
            ]);
            BiltyEntry::query()->create([
                'bilty_id' => $b4->id,
                'item_id' => $itemModels[3]->id,
                'packing_unit_id' => $unitModels[4]->id,
                'qty' => 15,
                'qty_rate' => 550,
                'weight' => 0,
                'weight_rate' => 0,
                'details' => 'Machinery spare crates',
            ]);

            // Challans (COMPLETED + INCOMPLETE)
            $dispatch = TruckDispatch::query()->create([
                'dispatch_date' => now()->subDays(2),
                'vehicle_id' => $vehicles[0]->id,
                'remarks' => 'Karachi to Lahore Express',
                'status' => 'DISPATCHED',
                'json_values' => [
                    'collective' => [
                        'challan_ki_raqam' => 4500,
                        'gariyon_ka_kharcha' => 2500,
                        'kabil_ada_raqam' => 2000,
                        'selected_city_id' => $cityModels[0]->id,
                    ],
                ],
                'updated_by' => $admin->id,
            ]);

            $ch1 = Challan::query()->create([
                'challan_no' => 1,
                'vehicle_id' => $vehicles[0]->id,
                'loading_clerk' => 'Aslam',
                'challan_date' => now()->subDays(2),
                'delivery_amount' => 500,
                'challan_amount' => 4500,
                'dispatch_id' => $dispatch->id,
                'city_ids' => [$cityModels[0]->id],
                'status' => 'COMPLETED',
                'updated_by' => $admin->id,
            ]);
            $b1->update(['challan_id' => $ch1->id]);

            $ch2 = Challan::query()->create([
                'challan_no' => 2,
                'vehicle_id' => $vehicles[1]->id,
                'loading_clerk' => 'Nadeem',
                'challan_date' => now()->subDay(),
                'delivery_amount' => 0,
                'challan_amount' => 0,
                'city_ids' => [$cityModels[1]->id],
                'status' => 'INCOMPLETE',
                'updated_by' => $admin->id,
            ]);
            $b2->update(['challan_id' => $ch2->id]);

            // Party Bill
            $pb1 = PartyBill::query()->create([
                'bill_no' => 'B-0001',
                'party_id' => $accMap['1.1.3.19'],
                'bill_date' => now()->subDay()->toDateString(),
                'billing_mode' => 'range',
                'period_start' => now()->subDays(7)->toDateString(),
                'period_end' => now()->toDateString(),
                'bilties_count' => 1,
                'total_qty' => 30,
                'total_weight' => 0,
                'sub_total' => 12000,
                'srb_percentage' => 15.0,
                'srb_amount' => 1800,
                'has_home_delivery' => true,
                'total_home_delivery' => 500,
                'home_delivery_data' => [(string) $b2->id => 500],
                'grand_total' => 14300,
                'invoice_title' => 'Monthly Freight Bill - Al-Noor Trading Co.',
                'bilty_ids' => [$b2->id],
                'created_by' => $admin->id,
            ]);
            $b2->update(['party_bill_id' => $pb1->id]);

            $partyBillVoucher = Voucher::query()->create([
                'voucher_no' => 'JV'.now()->format('ymd').'002',
                'voucher_date' => $pb1->bill_date->toDateString(),
                'voucher_type' => 'JV',
                'narration' => 'Party bill '.$pb1->bill_no,
                'total_debit' => 14300,
                'total_credit' => 14300,
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => $pb1->bill_date->toDateString(), 'transaction_type' => 'JV',
                'account_id' => $accMap['1.1.3.19'], 'voucher_id' => $partyBillVoucher->id,
                'debit_amount' => 14300, 'credit_amount' => 0, 'entry_type' => 'DR',
                'description' => 'Party receivable '.$pb1->bill_no, 'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => $pb1->bill_date->toDateString(), 'transaction_type' => 'JV',
                'account_id' => $accMap['5.1.1'], 'voucher_id' => $partyBillVoucher->id,
                'debit_amount' => 0, 'credit_amount' => 12500, 'entry_type' => 'CR',
                'description' => 'Freight revenue '.$pb1->bill_no, 'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => $pb1->bill_date->toDateString(), 'transaction_type' => 'JV',
                'account_id' => $accMap['4.2.1'], 'voucher_id' => $partyBillVoucher->id,
                'debit_amount' => 0, 'credit_amount' => 1800, 'entry_type' => 'CR',
                'description' => 'SRB payable '.$pb1->bill_no, 'updated_by' => $admin->id,
            ]);
            $pb1->update(['voucher_id' => $partyBillVoucher->id]);

            // SRB Invoice
            SrbInvoice::query()->create([
                'invoice_no' => 'SRB-0001',
                'invoice_date' => now()->toDateString(),
                'reference_no' => 'B-0001',
                'party_account_id' => $accMap['1.1.3.19'],
                'bill_amount' => 12000,
                'tax_rate' => 15.00,
                'tax_amount' => 1800,
                'invoice_amount' => 13800,
                'withholding_tax_rate' => 20.00,
                'withholding_tax_amount' => 360,
                'total_amount' => 13440,
                'description' => 'INTER CITY GOODS TRANSPORT SERVICES',
                'narration' => 'SRB Tax Invoice for Al-Noor Trading Co.',
                'updated_by' => $admin->id,
            ]);

            // Vouchers: CBH, PCB, JV, CV
            $vCb = Voucher::query()->create([
                'voucher_no' => 'CBH001',
                'voucher_date' => now()->toDateString(),
                'voucher_type' => 'CB',
                'narration' => 'Opening capital deposit',
                'total_debit' => 100000,
                'total_credit' => 100000,
                'bank_account_id' => $accMap['1.1.1.1'],
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'CB',
                'account_id' => $accMap['1.1.1.1'],
                'voucher_id' => $vCb->id,
                'debit_amount' => 100000,
                'credit_amount' => 0,
                'entry_type' => 'DR',
                'description' => 'Opening cash receipt',
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'CB',
                'account_id' => $accMap['3.1.1.1'],
                'voucher_id' => $vCb->id,
                'debit_amount' => 0,
                'credit_amount' => 100000,
                'entry_type' => 'CR',
                'description' => 'Owner capital contribution',
                'updated_by' => $admin->id,
            ]);

            $vPc = Voucher::query()->create([
                'voucher_no' => 'PCB001',
                'voucher_date' => now()->toDateString(),
                'voucher_type' => 'PC',
                'narration' => 'Petty cash imprest from Head Office Cash',
                'total_debit' => 15000,
                'total_credit' => 15000,
                'bank_account_id' => $accMap['1.1.1.4'],
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'PC',
                'account_id' => $accMap['1.1.1.4'],
                'voucher_id' => $vPc->id,
                'debit_amount' => 15000,
                'credit_amount' => 0,
                'entry_type' => 'DR',
                'description' => 'Petty cash imprest received',
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'PC',
                'account_id' => $accMap['1.1.1.1'],
                'voucher_id' => $vPc->id,
                'debit_amount' => 0,
                'credit_amount' => 15000,
                'entry_type' => 'CR',
                'description' => 'Transferred to petty cash',
                'updated_by' => $admin->id,
            ]);

            $vCv = Voucher::query()->create([
                'voucher_no' => 'CV'.now()->format('ymd').'001',
                'voucher_date' => now()->toDateString(),
                'voucher_type' => 'CV',
                'narration' => 'Freight payment received from Indus Foods Ltd.',
                'total_debit' => 9000,
                'total_credit' => 9000,
                'bank_account_id' => $accMap['1.1.1.5'],
                'cheque_no' => 'CHQ-78210',
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'CV',
                'account_id' => $accMap['1.1.1.5'],
                'voucher_id' => $vCv->id,
                'debit_amount' => 9000,
                'credit_amount' => 0,
                'entry_type' => 'DR',
                'description' => 'Cheque deposited in Meezan Bank',
                'updated_by' => $admin->id,
            ]);
            LedgerEntry::query()->create([
                'transaction_date' => now()->toDateString(),
                'transaction_type' => 'CV',
                'account_id' => $accMap['1.1.3.20'],
                'voucher_id' => $vCv->id,
                'debit_amount' => 0,
                'credit_amount' => 9000,
                'entry_type' => 'CR',
                'description' => 'Freight settlement Indus Foods Ltd.',
                'updated_by' => $admin->id,
            ]);

        }

    }
}
