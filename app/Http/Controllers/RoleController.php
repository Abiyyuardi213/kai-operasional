<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Display a listing of roles with optional filters.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        $penggunaan = $request->query('penggunaan', '');
        $q = trim((string) $request->query('q', ''));

        $query = Role::withCount('users');

        if ($status === '1') {
            $query->where('is_active', true);
        } elseif ($status === '0') {
            $query->where('is_active', false);
        }

        if ($penggunaan === 'digunakan') {
            $query->has('users');
        } elseif ($penggunaan === 'belum') {
            $query->doesntHave('users');
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('role_name', 'like', '%'.$q.'%')
                    ->orWhere('display_name', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%');
            });
        }

        $roles = $query->orderBy('id')->get();

        return view('role.index', compact('roles', 'status', 'penggunaan', 'q'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): View
    {
        $availablePermissions = Role::AVAILABLE_PERMISSIONS;

        return view('role.create', compact('availablePermissions'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        Role::create([
            'role_name' => $request->validated('role_name'),
            'display_name' => $request->validated('display_name'),
            'description' => $request->validated('description'),
            'is_admin_panel' => $request->boolean('is_admin_panel'),
            'is_active' => $request->boolean('is_active', true),
            'permissions' => array_values($request->validated('permissions', [])),
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Peran baru berhasil ditambahkan.');
    }

    /**
     * Display the specified role and its assigned users.
     */
    public function show(Role $role): View
    {
        $role->loadCount('users')->load(['users' => fn ($query) => $query->orderBy('name')]);
        $availablePermissions = Role::AVAILABLE_PERMISSIONS;

        return view('role.show', compact('role', 'availablePermissions'));
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): View
    {
        $availablePermissions = Role::AVAILABLE_PERMISSIONS;

        return view('role.edit', compact('role', 'availablePermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $isActive = $request->boolean('is_active');
        $isAdminPanel = $request->boolean('is_admin_panel');

        if ($role->isSuperAdmin()) {
            $isActive = true;
            $isAdminPanel = true;
        }

        if ($role->id === $request->user()?->role_id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan peran yang sedang Anda gunakan.',
            ]);
        }

        $role->update([
            'role_name' => $role->isSuperAdmin() ? 'superadmin' : $request->validated('role_name'),
            'display_name' => $request->validated('display_name'),
            'description' => $request->validated('description'),
            'is_admin_panel' => $isAdminPanel,
            'is_active' => $isActive,
            'permissions' => $role->isSuperAdmin()
                ? array_keys(Role::AVAILABLE_PERMISSIONS)
                : array_values($request->validated('permissions', [])),
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Peran berhasil diperbarui.');
    }

    /**
     * Toggle active status of a role.
     */
    public function toggleStatus(Request $request, Role $role): JsonResponse|RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return $this->statusErrorResponse($request, 'Peran Super Admin tidak dapat dinonaktifkan.');
        }

        if ($role->id === $request->user()?->role_id && $role->is_active) {
            return $this->statusErrorResponse($request, 'Anda tidak dapat menonaktifkan peran sendiri.');
        }

        $role->update(['is_active' => ! $role->is_active]);

        $message = $role->is_active ? 'Peran berhasil diaktifkan.' : 'Peran berhasil dinonaktifkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'is_active' => $role->is_active,
            ]);
        }

        return redirect()->route('admin.roles.index')->with('success', $message);
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return back()->with('error', 'Peran Super Admin dilindungi dan tidak dapat dihapus.');
        }

        if ($role->id === $request->user()?->role_id) {
            return back()->with('error', 'Anda tidak dapat menghapus peran yang sedang digunakan.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Peran tidak dapat dihapus karena masih digunakan oleh pengguna.');
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Peran berhasil dihapus.');
    }

    /**
     * Return consistent error response for status toggle failures.
     */
    private function statusErrorResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
