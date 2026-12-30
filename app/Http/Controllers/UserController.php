<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of users with optional filters.
     */
    public function index(Request $request): View
    {
        $roleId = $request->query('role_id', '');
        $daopCode = $request->query('daop_code', '');
        $status = $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $query = User::with('role');

        if ($roleId !== '') {
            $query->where('role_id', $roleId);
        }

        if ($daopCode !== '') {
            $query->where('daop_code', $daopCode);
        }

        if ($status === '1') {
            $query->where('is_active', true);
        } elseif ($status === '0') {
            $query->where('is_active', false);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('username', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        $users = $query->orderBy('name')->get();
        $roles = Role::orderBy('display_name')->get();
        $daopOptions = User::DAOP_OPTIONS;

        return view('user.index', compact('users', 'roles', 'daopOptions', 'roleId', 'daopCode', 'status', 'q'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $roles = Role::where('is_active', true)->orderBy('display_name')->get();
        $daopOptions = User::DAOP_OPTIONS;

        return view('user.create', compact('roles', 'daopOptions'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role_id' => $request->validated('role_id'),
            'daop_code' => $request->validated('daop_code') ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    /**
     * Display the specified user details.
     */
    public function show(User $user): View
    {
        $user->load('role');
        $availablePermissions = Role::AVAILABLE_PERMISSIONS;

        return view('user.show', compact('user', 'availablePermissions'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $roles = Role::orderBy('display_name')->get();
        $daopOptions = User::DAOP_OPTIONS;

        return view('user.edit', compact('user', 'roles', 'daopOptions'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        if ($user->id === $request->user()?->id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $data = [
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'email' => $request->validated('email'),
            'role_id' => $request->validated('role_id'),
            'daop_code' => $request->validated('daop_code') ?: null,
            'is_active' => $isActive,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Toggle active status of a user.
     */
    public function toggleStatus(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === $request->user()?->id && $user->is_active) {
            $message = 'Anda tidak dapat menonaktifkan akun Anda sendiri.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $message = $user->is_active ? 'Akun pengguna berhasil diaktifkan.' : 'Akun pengguna berhasil dinonaktifkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'is_active' => $user->is_active,
            ]);
        }

        return redirect()->route('admin.users.index')->with('success', $message);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
