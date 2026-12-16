<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Branch::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('info', 'like', "%{$search}%")
                        ->orWhere('voucher_suffix', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        $accountsById = Account::query()
            ->get(['id', 'account_code', 'account_title'])
            ->keyBy('id');

        if ($request->boolean('print')) {
            $allBranches = $query->get();

            return view('prints.master-list', [
                'title' => 'Branches Directory',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Branch Name', 'align' => 'left'],
                    ['label' => 'Phone', 'align' => 'left'],
                    ['label' => 'Address', 'align' => 'left'],
                    ['label' => 'Voucher Suffix', 'align' => 'center'],
                    ['label' => 'Cash Account', 'align' => 'left'],
                    ['label' => 'Petty Cash Account', 'align' => 'left'],
                    ['label' => 'Expense Account', 'align' => 'left'],
                ],
                'rows' => $allBranches->values()->map(function (Branch $branch, int $idx) use ($accountsById): array {
                    $cash = $branch->cash_account_id ? $accountsById->get($branch->cash_account_id) : null;
                    $petty = $branch->petty_cash_account_id ? $accountsById->get($branch->petty_cash_account_id) : null;
                    $expense = $branch->expense_account_id ? $accountsById->get($branch->expense_account_id) : null;

                    return [
                        (string) ($idx + 1),
                        $branch->name,
                        $branch->phone ?? '-',
                        $branch->address ?? '-',
                        $branch->voucher_suffix,
                        $cash ? "{$cash->account_code} - {$cash->account_title}" : '-',
                        $petty ? "{$petty->account_code} - {$petty->account_title}" : '-',
                        $expense ? "{$expense->account_code} - {$expense->account_title}" : '-',
                    ];
                })->all(),
            ]);
        }

        $branches = $query->paginate(100)->withQueryString();

        return view('master.branches', [
            'branches' => $branches,
            'accounts' => $accounts,
            'accountsById' => $accountsById,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'info' => ['nullable', 'string', 'max:2000'],
            'cash_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'petty_cash_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'expense_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'voucher_suffix' => ['required', 'string', 'max:10'],
        ]);

        Branch::create([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'cash_account_id' => $validated['cash_account_id'] ?? null,
            'petty_cash_account_id' => $validated['petty_cash_account_id'] ?? null,
            'expense_account_id' => $validated['expense_account_id'] ?? null,
            'voucher_suffix' => strtoupper(trim($validated['voucher_suffix'])),
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch created successfully.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'info' => ['nullable', 'string', 'max:2000'],
            'cash_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'petty_cash_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'expense_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'voucher_suffix' => ['required', 'string', 'max:10'],
        ]);

        $branch->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'cash_account_id' => $validated['cash_account_id'] ?? null,
            'petty_cash_account_id' => $validated['petty_cash_account_id'] ?? null,
            'expense_account_id' => $validated['expense_account_id'] ?? null,
            'voucher_suffix' => strtoupper(trim($validated['voucher_suffix'])),
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        try {
            DB::transaction(fn () => $branch->delete());
        } catch (\Throwable) {
            return redirect()->route('branches.index')->with('error', 'Cannot delete branch because it is currently in use.');
        }

        return redirect()->route('branches.index')->with('success', 'Branch deleted successfully.');
    }
}
