<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\AccountingService;
use App\Services\NumberingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

final class AccountController extends Controller
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly NumberingService $numbering,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $type = $request->string('account_type')->trim()->toString();

        $accounts = $this->accounting->getAccountsWithBalances(
            $search !== '' ? $search : null,
            $type !== '' ? $type : null,
        );

        $parentOptions = Account::query()
            ->where('level', '<', 4)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title', 'level', 'account_type']);

        return view('accounting.accounts', [
            'accounts' => $accounts,
            'parentOptions' => $parentOptions,
            'search' => $search,
            'accountType' => $type,
        ]);
    }

    public function nextCode(Request $request): JsonResponse
    {
        $parentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;
        $parent = $parentId !== null ? Account::query()->find($parentId) : null;

        return response()->json([
            'data' => [
                'code' => $this->numbering->nextAccountCode($parentId),
                'account_type' => $parent?->account_type ?? 'ASSET',
                'level' => $parent ? min(4, $parent->level + 1) : 1,
            ],
            'message' => '',
            'status' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'account_code' => ['nullable', 'string', 'max:100', 'unique:accounts,account_code'],
            'account_title' => ['required', 'string', 'max:255'],
            'account_type' => ['required', Rule::in(['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])],
            'is_header' => ['nullable', 'boolean'],
            'is_srb_party' => ['nullable', 'boolean'],
            'srb_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wht_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'position' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            's_tax_no' => ['nullable', 'string', 'max:100'],
            'ntn_no' => ['nullable', 'string', 'max:100'],
            'cnic_no' => ['nullable', 'string', 'max:100'],
            'phone_no' => ['nullable', 'string', 'max:100'],
            'sms_cell_no' => ['nullable', 'string', 'max:100'],
            'mailing_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_type' => ['nullable', Rule::in(['DR', 'CR'])],
            'opening_date' => ['nullable', 'date'],
        ]);

        $validated['is_header'] = $request->boolean('is_header');
        $validated['is_srb_party'] = $request->boolean('is_srb_party');

        $account = $this->accounting->createAccount($validated, auth()->id());

        return redirect()
            ->route('accounts.index')
            ->with('success', "Account {$account->account_code} - {$account->account_title} created.");
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'account_code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('accounts', 'account_code')->ignore($account->id),
            ],
            'account_title' => ['required', 'string', 'max:255'],
            'account_type' => ['required', Rule::in(['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])],
            'is_header' => ['nullable', 'boolean'],
            'is_srb_party' => ['nullable', 'boolean'],
            'srb_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wht_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'position' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            's_tax_no' => ['nullable', 'string', 'max:100'],
            'ntn_no' => ['nullable', 'string', 'max:100'],
            'cnic_no' => ['nullable', 'string', 'max:100'],
            'phone_no' => ['nullable', 'string', 'max:100'],
            'sms_cell_no' => ['nullable', 'string', 'max:100'],
            'mailing_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_type' => ['nullable', Rule::in(['DR', 'CR'])],
            'opening_date' => ['nullable', 'date'],
        ]);

        $validated['is_header'] = $request->boolean('is_header');
        $validated['is_srb_party'] = $request->boolean('is_srb_party');

        $this->accounting->updateAccount($account, $validated, auth()->id());

        return redirect()
            ->route('accounts.index')
            ->with('success', "Account {$account->account_code} updated.");
    }

    public function destroy(Account $account): RedirectResponse
    {
        try {
            $code = $account->account_code;
            $this->accounting->deleteAccount($account);

            return redirect()
                ->route('accounts.index')
                ->with('success', "Account {$code} deleted.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('accounts.index')
                ->with('error', $e->getMessage());
        }
    }
}
