<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Staff accounts (admin only): list, add, edit and activate/deactivate.
 */
class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    /** List staff accounts, filtered by the optional ?q= search term. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::role($this->staffRoles())
            ->search($request->query('q'))
            ->with('roles')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    /** Show the empty form. */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'user' => new User(),
            'roles' => StaffRole::options(),
        ]);
    }

    /** Add a staff account (validated and authorized by the request). */
    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->create($request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'User created successfully.');
    }

    /** Show the form filled with the account's current values. */
    public function edit(User $user): View
    {
        $this->ensureStaff($user);
        Gate::authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => StaffRole::options(),
        ]);
    }

    /** Save changes (validated and authorized by the request). */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->ensureStaff($user);

        $this->users->update($user, $request->validated(), $request->user());

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    /** Activate or deactivate an account. */
    public function toggle(User $user): RedirectResponse
    {
        $this->ensureStaff($user);
        Gate::authorize('toggleActive', $user);

        $this->users->toggleActive($user);

        return redirect()
            ->route('users.index')
            ->with('success', $user->is_active ? 'Account activated.' : 'Account deactivated.');
    }

    /** The role values that count as staff. */
    private function staffRoles(): array
    {
        return array_column(StaffRole::cases(), 'value');
    }

    /** Customer accounts are managed from the Customers module, not here. */
    private function ensureStaff(User $user): void
    {
        abort_unless($user->hasAnyRole($this->staffRoles()), 404);
    }
}
