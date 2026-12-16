<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Services\NavService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);

        if ($request->boolean('print')) {
            $users = $query->orderBy('name')->get();

            return view('prints.users', [
                'users' => $users,
                'single' => false,
            ]);
        }

        $users = $query->orderByDesc('id')->paginate(100)->withQueryString();
        $branches = Branch::query()->orderBy('name')->get(['id', 'name']);

        return view('users.index', [
            'users' => $users,
            'branches' => $branches,
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'status' => (string) $request->query('status', ''),
                'role' => (string) $request->query('role', ''),
                'branch_id' => (string) $request->query('branch_id', ''),
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $users = $this->filteredQuery($request)->orderBy('name')->get();

        $export = new class($users) implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
        {
            /**
             * @param  Collection<int, User>  $users
             */
            public function __construct(private readonly Collection $users) {}

            public function collection(): Collection
            {
                return $this->users;
            }

            /**
             * @return array<int, string>
             */
            public function headings(): array
            {
                return [
                    'ID',
                    'Name',
                    'Username',
                    'Email',
                    'Phone',
                    'Branch',
                    'Role',
                    'Status',
                    'Created At',
                ];
            }

            /**
             * @param  User  $row
             * @return array<int, string|int>
             */
            public function map($row): array
            {
                return [
                    $row->id,
                    $row->name,
                    $row->username,
                    $row->email,
                    $row->phone ?? '-',
                    $row->branch?->name ?? 'All Branches',
                    $row->is_super ? 'Super Admin' : 'Standard User',
                    $row->is_active ? 'Active' : 'Inactive',
                    $row->created_at?->format('Y-m-d H:i') ?? '-',
                ];
            }
        };

        return Excel::download($export, 'users-'.now()->format('Ymd-His').'.xlsx');
    }

    public function create(NavService $navService): View
    {
        return view('users.form', [
            'user' => new User(['is_active' => true]),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'permissionGroups' => $this->permissionGroups($navService),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_super' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
            'allowed_routes' => ['nullable', 'array'],
            'allowed_routes.*' => ['string', 'max:100'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $isSuper = $request->boolean('is_super');
        $allowedRoutes = $isSuper
            ? []
            : array_values(array_unique(array_filter(array_map('strval', $validated['allowed_routes'] ?? []))));

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_super' => $isSuper,
            'is_system' => false,
            'is_active' => $request->boolean('is_active', true),
            'must_change_password' => $request->boolean('must_change_password'),
            'allowed_routes' => $allowedRoutes,
            'details' => $validated['details'] ?? null,
        ]);

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'User created successfully.');
    }

    public function show(Request $request, User $user, NavService $navService): View
    {
        $user->load('branch');

        if ($request->boolean('print')) {
            return view('prints.users', [
                'users' => collect([$user]),
                'single' => true,
            ]);
        }

        return view('users.show', [
            'user' => $user,
            'permissionGroups' => $this->permissionGroups($navService),
        ]);
    }

    public function edit(User $user, NavService $navService): View
    {
        return view('users.form', [
            'user' => $user,
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'permissionGroups' => $this->permissionGroups($navService),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_super' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
            'allowed_routes' => ['nullable', 'array'],
            'allowed_routes.*' => ['string', 'max:100'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $isSuper = $user->is_system ? true : $request->boolean('is_super');
        $isActive = $user->is_system ? true : $request->boolean('is_active');

        $allowedRoutes = $isSuper
            ? []
            : array_values(array_unique(array_filter(array_map('strval', $validated['allowed_routes'] ?? []))));

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'is_super' => $isSuper,
            'is_active' => $isActive,
            'must_change_password' => $request->boolean('must_change_password'),
            'allowed_routes' => $allowedRoutes,
            'details' => $validated['details'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is_system) {
            return redirect()
                ->route('users.index')
                ->with('error', 'The system administrator account cannot be deleted.');
        }

        if ($request->user()?->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete your own active account.');
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * @return Builder<User>
     */
    private function filteredQuery(Request $request): Builder
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $role = (string) $request->query('role', '');
        $branchId = $request->query('branch_id', '');

        return User::query()
            ->with('branch')
            ->when($q !== '', function (Builder $builder) use ($q): void {
                $builder->where(function (Builder $sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->when($status === 'active', fn (Builder $b) => $b->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $b) => $b->where('is_active', false))
            ->when($role === 'super', fn (Builder $b) => $b->where('is_super', true))
            ->when($role === 'standard', fn (Builder $b) => $b->where('is_super', false))
            ->when($branchId !== '' && is_numeric($branchId), fn (Builder $b) => $b->where('branch_id', (int) $branchId));
    }

    /**
     * @return array<int, array{group: string, items: array<int, array{slug: string, name: string}>}>
     */
    private function permissionGroups(NavService $navService): array
    {
        $groups = [];
        $seenSlugs = [];

        foreach ($navService->allSlugs() as $section) {
            $items = [];
            foreach ($section['items'] ?? [] as $item) {
                $slug = (string) ($item['slug'] ?? '');
                if ($slug === '' || isset($seenSlugs[$slug])) {
                    continue;
                }
                $seenSlugs[$slug] = true;
                $items[] = [
                    'slug' => $slug,
                    'name' => (string) ($item['name'] ?? $slug),
                ];
            }

            if ($items !== []) {
                $groups[] = [
                    'group' => (string) ($section['group'] ?? 'General'),
                    'items' => $items,
                ];
            }
        }

        return $groups;
    }
}
