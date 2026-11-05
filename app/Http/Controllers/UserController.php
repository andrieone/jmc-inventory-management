<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a paginated list of users.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'role' => ['nullable', Rule::enum(Role::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');
        $role = $validated['role'] ?? '';

        $users = User::query()
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->whereLike('username', "%{$search}%")
                    ->orWhereLike('name', "%{$search}%"),
            ))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10, ['id', 'username', 'name', 'email', 'role', 'is_locked'])
            ->withQueryString();

        return Inertia::render('users/index', [
            'users' => $users,
            'roles' => Role::options(),
            'filters' => ['search' => $search, 'role' => $role],
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User berhasil ditambahkan.']);

        return back();
    }

    /**
     * Update the given user, keeping the password when none is provided.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->update(array_filter(
            $request->validated(),
            fn (mixed $value, string $key): bool => $key !== 'password' || filled($value),
            ARRAY_FILTER_USE_BOTH,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User berhasil diperbarui.']);

        return back();
    }

    /**
     * Lock or unlock the given user.
     */
    public function toggleLock(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Anda tidak dapat mengunci akun Anda sendiri.']);

            return back();
        }

        $user->update(['is_locked' => ! $user->is_locked]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $user->is_locked ? 'User berhasil dikunci.' : 'User berhasil dibuka kuncinya.',
        ]);

        return back();
    }

    /**
     * Delete the given user when they have no incoming goods.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.']);

            return back();
        }

        if ($user->incomingGoods()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'User memiliki data barang masuk dan tidak dapat dihapus. Kunci user tersebut sebagai gantinya.']);

            return back();
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User berhasil dihapus.']);

        return back();
    }
}
