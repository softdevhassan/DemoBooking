<?php

declare(strict_types=1);

use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\Accounting\CashbookController;
use App\Http\Controllers\Accounting\LedgerController;
use App\Http\Controllers\Accounting\PettyCashController;
use App\Http\Controllers\Accounting\VoucherController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\Billing\PartyBillController;
use App\Http\Controllers\Billing\SettlementController;
use App\Http\Controllers\Billing\SrbInvoiceController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BiltyController;
use App\Http\Controllers\ChallanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\CityController;
use App\Http\Controllers\Master\ItemController;
use App\Http\Controllers\Master\ItemRateController;
use App\Http\Controllers\Master\PackingUnitController;
use App\Http\Controllers\Master\ReceiverController;
use App\Http\Controllers\Master\SenderController;
use App\Http\Controllers\Master\VehicleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public & Brand Routes
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/brand/favicon', [BrandController::class, 'favicon'])->name('brand.favicon');
Route::get('/robots.txt', [BrandController::class, 'robots'])->name('robots');
Route::get('/track', [TrackController::class, 'index'])->name('track.index');

// Admin Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/auth/login', [LoginController::class, 'login'])->name('login.submit');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Admin Routes
Route::middleware('auth')->group(function (): void {
    Route::get('/search', SearchController::class)->name('search');
    Route::post('/alerts/read', [AlertController::class, 'markRead'])->name('alerts.read');
    Route::post('/alerts/read-all', [AlertController::class, 'markAllRead'])->name('alerts.read-all');

    // Profile (all authenticated users)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('access:dashboard')
        ->name('dashboard');

    // Settings
    Route::middleware('access:settings')->group(function (): void {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Users
    Route::middleware('access:users')->group(function (): void {
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
        Route::resource('users', UserController::class);
    });

    // Backups
    Route::middleware('access:backups')->prefix('backups')->name('backups.')->group(function (): void {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'store'])->name('store');
        Route::post('/upload', [BackupController::class, 'upload'])->name('upload');
        Route::post('/upload-restore', [BackupController::class, 'uploadAndRestore'])->name('upload-restore');
        Route::get('/{backup}/download', [BackupController::class, 'download'])->name('download');
        Route::post('/{backup}/restore', [BackupController::class, 'restore'])->name('restore');
        Route::delete('/{backup}', [BackupController::class, 'destroy'])->name('destroy');
    });

    // Master Data
    Route::middleware('access:branches')->resource('branches', BranchController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:cities')->resource('cities', CityController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:senders')->resource('senders', SenderController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:receivers')->resource('receivers', ReceiverController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:items')->resource('items', ItemController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:packing-units')->resource('packing-units', PackingUnitController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('access:vehicles')->resource('vehicles', VehicleController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/item-rates/lookup', [ItemRateController::class, 'lookup'])->name('item-rates.lookup');
    Route::middleware('access:item-rates')->resource('item-rates', ItemRateController::class)->only(['index', 'store', 'update', 'destroy']);

    // Bilties
    Route::middleware('access:bilties.create')->group(function (): void {
        Route::get('/bilties/create', [BiltyController::class, 'create'])->name('bilties.create');
        Route::post('/bilties', [BiltyController::class, 'store'])->name('bilties.store');
        Route::post('/bilties/fix-date', [BiltyController::class, 'fixDate'])->name('bilties.fix-date');
    });
    Route::middleware('access:bilties')->group(function (): void {
        Route::get('/bilties', [BiltyController::class, 'index'])->name('bilties.index');
        Route::get('/bilties/{bilty}', [BiltyController::class, 'show'])->name('bilties.show');
        Route::get('/bilties/{bilty}/edit', [BiltyController::class, 'edit'])->name('bilties.edit');
        Route::put('/bilties/{bilty}', [BiltyController::class, 'update'])->name('bilties.update');
        Route::delete('/bilties/{bilty}', [BiltyController::class, 'destroy'])->name('bilties.destroy');
        Route::get('/bilties/{bilty}/print', [BiltyController::class, 'print'])->name('bilties.print');
        Route::patch('/bilties/{bilty}/toggle-cancel', [BiltyController::class, 'toggleCancel'])->name('bilties.toggle-cancel');
    });

    // Challans
    Route::middleware('access:challans.create')->group(function (): void {
        Route::get('/challans/create', [ChallanController::class, 'create'])->name('challans.create');
        Route::post('/challans', [ChallanController::class, 'store'])->name('challans.store');
    });
    Route::middleware('access:challans.reverse')->group(function (): void {
        Route::get('/challans/reverse', [ChallanController::class, 'reverseIndex'])->name('challans.reverse');
        Route::post('/challans/{challan}/reverse', [ChallanController::class, 'reverseStore'])->name('challans.reverse.store');
    });
    Route::middleware('access:challans')->group(function (): void {
        Route::get('/challans', [ChallanController::class, 'index'])->name('challans.index');
        Route::get('/challans/{challan}/edit', [ChallanController::class, 'edit'])->name('challans.edit');
        Route::put('/challans/{challan}', [ChallanController::class, 'update'])->name('challans.update');
        Route::post('/challans/{challan}/attach-bilties', [ChallanController::class, 'attachBilties'])->name('challans.attach-bilties');
        Route::delete('/challans/{challan}/bilties/{bilty}', [ChallanController::class, 'detachBilty'])->name('challans.detach-bilty');
        Route::delete('/challans/{challan}', [ChallanController::class, 'destroy'])->name('challans.destroy');
        Route::get('/challans/{challan}/print', [ChallanController::class, 'print'])->name('challans.print');
    });

    // Truck Dispatch
    Route::middleware('access:dispatches')->prefix('dispatches')->name('dispatches.')->group(function (): void {
        Route::get('/', [DispatchController::class, 'index'])->name('index');
        Route::post('/', [DispatchController::class, 'store'])->name('store');
        Route::get('/{dispatch}/edit', [DispatchController::class, 'edit'])->name('edit');
        Route::put('/{dispatch}', [DispatchController::class, 'update'])->name('update');
        Route::post('/{dispatch}/attach-challans', [DispatchController::class, 'attachChallans'])->name('attach-challans');
        Route::delete('/{dispatch}/challans/{challan}', [DispatchController::class, 'detachChallan'])->name('detach-challan');
        Route::delete('/{dispatch}', [DispatchController::class, 'destroy'])->name('destroy');
        Route::get('/{dispatch}/print', [DispatchController::class, 'print'])->name('print');
    });

    // Accounting: COA, Vouchers, Cashbook, Petty Cash, Ledger
    Route::middleware('access:accounts')->prefix('accounts')->name('accounts.')->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('/next-code', [AccountController::class, 'nextCode'])->name('next-code');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::put('/{account}', [AccountController::class, 'update'])->name('update');
        Route::delete('/{account}', [AccountController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('access:vouchers.print')->get('/vouchers/batch-print', [VoucherController::class, 'batchPrint'])->name('vouchers.batch-print');
    Route::middleware('access:vouchers.create')->group(function (): void {
        Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
    });
    Route::middleware('access:vouchers')->prefix('vouchers')->name('vouchers.')->group(function (): void {
        Route::get('/', [VoucherController::class, 'index'])->name('index');
        Route::get('/{voucher:voucher_no}', [VoucherController::class, 'show'])->name('show');
        Route::get('/{voucher:voucher_no}/edit', [VoucherController::class, 'edit'])->name('edit');
        Route::put('/{voucher:voucher_no}', [VoucherController::class, 'update'])->name('update');
        Route::delete('/{voucher:voucher_no}', [VoucherController::class, 'destroy'])->name('destroy');
        Route::get('/{voucher:voucher_no}/print', [VoucherController::class, 'print'])->name('print');
    });

    Route::middleware('access:cashbook')->prefix('cashbook')->name('cashbook.')->group(function (): void {
        Route::get('/', [CashbookController::class, 'index'])->name('index');
        Route::post('/', [CashbookController::class, 'store'])->name('store');
        Route::put('/{voucher:voucher_no}', [CashbookController::class, 'update'])->name('update');
        Route::delete('/{voucher:voucher_no}', [CashbookController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('access:pettycash')->prefix('pettycash')->name('pettycash.')->group(function (): void {
        Route::get('/', [PettyCashController::class, 'index'])->name('index');
        Route::post('/', [PettyCashController::class, 'store'])->name('store');
        Route::put('/{voucher:voucher_no}', [PettyCashController::class, 'update'])->name('update');
        Route::delete('/{voucher:voucher_no}', [PettyCashController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('access:ledger')->get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');

    // Billing & Tax: SRB Invoices, Party Bills, Corporate Settlements
    Route::middleware('access:srb-invoices')->group(function (): void {
        Route::get('/srb-invoices', [SrbInvoiceController::class, 'index'])->name('srb-invoices.index');
        Route::post('/srb-invoices', [SrbInvoiceController::class, 'store'])->name('srb-invoices.store');
        Route::put('/srb-invoices/{srbInvoice:invoice_no}', [SrbInvoiceController::class, 'update'])->name('srb-invoices.update');
        Route::delete('/srb-invoices/{srbInvoice:invoice_no}', [SrbInvoiceController::class, 'destroy'])->name('srb-invoices.destroy');
        Route::get('/srb-invoices/{srbInvoice:invoice_no}/print', [SrbInvoiceController::class, 'print'])->name('srb-invoices.print');
        Route::put('/srb-invoices-settings', [SrbInvoiceController::class, 'updateSettings'])->name('srb-invoices.settings');
    });

    Route::middleware('access:party-bills')->prefix('party-bills')->name('party-bills.')->group(function (): void {
        Route::get('/', [PartyBillController::class, 'index'])->name('index');
        Route::get('/preview', [PartyBillController::class, 'preview'])->name('preview');
        Route::get('/{partyBill:bill_no}/edit-data', [PartyBillController::class, 'editData'])->name('edit-data');
        Route::post('/', [PartyBillController::class, 'store'])->name('store');
        Route::put('/{partyBill:bill_no}', [PartyBillController::class, 'update'])->name('update');
        Route::delete('/{partyBill:bill_no}', [PartyBillController::class, 'destroy'])->name('destroy');
        Route::get('/{partyBill:bill_no}/print', [PartyBillController::class, 'print'])->name('print');
        Route::get('/{partyBill:bill_no}/print-city', [PartyBillController::class, 'printCityWise'])->name('print-city');
    });

    Route::middleware('access:settlements')->prefix('settlements')->name('settlements.')->group(function (): void {
        Route::get('/', [SettlementController::class, 'index'])->name('index');
        Route::get('/party-summary', [SettlementController::class, 'partySummary'])->name('party-summary');
        Route::get('/calculate', [SettlementController::class, 'calculate'])->name('calculate');
        Route::post('/', [SettlementController::class, 'store'])->name('store');
        Route::get('/{voucher:voucher_no}', [SettlementController::class, 'show'])->name('show');
        Route::get('/{voucher:voucher_no}/print', [SettlementController::class, 'print'])->name('print');
        Route::delete('/{voucher:voucher_no}', [SettlementController::class, 'destroy'])->name('destroy');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/income-statement', [ReportController::class, 'incomeStatement'])->middleware('access:reports.income-statement')->name('income-statement');
        Route::get('/trial-balance-simple', [ReportController::class, 'trialBalanceSimple'])->middleware('access:reports.trial-balance-simple')->name('trial-balance-simple');
        Route::get('/trial-balance-comparative', [ReportController::class, 'trialBalanceComparative'])->middleware('access:reports.trial-balance-comparative')->name('trial-balance-comparative');
        Route::get('/daily-bilties', [ReportController::class, 'dailyBilties'])->middleware('access:reports.daily-bilties')->name('daily-bilties');
        Route::get('/pending-bilties', [ReportController::class, 'pendingBilties'])->middleware('access:reports.pending-bilties')->name('pending-bilties');
    });
});
