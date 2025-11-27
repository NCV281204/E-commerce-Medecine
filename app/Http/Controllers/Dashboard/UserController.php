<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\RolesEnum;
use Illuminate\Support\Facades\Auth;
use App\Exports\UserExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Check if the current user can modify a target user based on role hierarchy.
     *
     * @param  User  $targetUser
     * @return bool
     */
    private function canModifyUser(User $targetUser): bool
    {
        $currentUser = Auth::user();
        $targetUserRole = $targetUser->roles->first()->name ?? null;

        // Define role hierarchy - roles lower in the array cannot modify roles higher
        $roleHierarchy = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];

        // Get the current user's role hierarchy position
        $currentUserRole = $currentUser->roles->first()->name ?? null;
        $currentUserHierarchy = array_search($currentUserRole, $roleHierarchy);
        $targetUserHierarchy = array_search($targetUserRole, $roleHierarchy);

        // Can only modify users with lower hierarchy level
        if ($targetUserHierarchy !== false && $currentUserHierarchy !== false) {
            return $targetUserHierarchy > $currentUserHierarchy;
        }

        // If roles not found in hierarchy, allow modification (fallback)
        return true;
    }

    /**
     * Display a listing of the users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function index(Request $request)
    {
        // Exclude customers from this view as they are managed in CustomerController
        $query = User::query()
            ->with('roles')
            ->whereHas('roles', function($q) {
                $q->where('name', '!=', RolesEnum::CUSTOMER->value);
            });

        // Hide super admin users for non-super-admin viewers
        if (!Auth::user()?->hasRole(RolesEnum::SUPER_ADMIN->value)) {
            $query->whereDoesntHave('roles', function($q) {
                $q->where('name', RolesEnum::SUPER_ADMIN->value);
            });
        }

        // Handle search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Handle role filter
        if ($request->filled('role') && $request->role != 'all') {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Handle status filter
        if ($request->filled('status') && $request->status != 'all') {
            switch ($request->status) {
                case 'verified':
                    $query->whereNotNull('email_verified_at');
                    break;
                case 'unverified':
                    $query->whereNull('email_verified_at');
                    break;
            }
        }

        // Handle sorting
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $users = $query->paginate(10)->appends($request->query());
        $roles = Role::where('name', '!=', RolesEnum::CUSTOMER->value)->get();

        return Inertia::render('Dashboard/Users/Index', [
            'users'     => $users,
            'roles'     => $roles,
            'filters'   => $request->only(['search', 'role', 'status']),
        ]);
    }

    /**
     * Show the form for creating a new user.
     *
     * @return \Inertia\Response
     */
    public function create()
    {
        // Get assignable roles for current user based on role hierarchy
        $currentUser = Auth::user();
        $currentUserRole = $currentUser->roles->first()->name ?? null;
        
        // Define role hierarchy
        $roleHierarchy = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];
        
        // Get roles that current user can assign (lower hierarchy only)
        $rolesQuery = Role::query()->where('name', '!=', RolesEnum::CUSTOMER->value);
        
        if ($currentUserRole) {
            $currentUserHierarchy = array_search($currentUserRole, $roleHierarchy);
            
            // Only allow creating users with roles lower in the hierarchy
            if ($currentUserHierarchy !== false) {
                $allowedRoles = array_slice($roleHierarchy, $currentUserHierarchy + 1);
                if (!empty($allowedRoles)) {
                    $rolesQuery->whereIn('name', $allowedRoles);
                } else {
                    // If no lower roles exist, return empty roles list
                    $rolesQuery->whereRaw('1 = 0');
                }
            }
        } else {
            // No role detected, only allow lowest hierarchy
            $rolesQuery->where('name', '=', RolesEnum::MANAGER->value);
        }
        
        $roles = $rolesQuery->get();

        return Inertia::render('Dashboard/Users/Create', [
            'roles' => $roles
        ]);
    }

    /**
     * Store a newly created user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'  => ['required', 'string', new PasswordRules()],
            'phone'     => ['nullable', 'string', 'max:20'],
            'address'   => ['nullable', 'string'],
            'role'      => ['required', 'exists:roles,name'],
        ]);

        // Check role hierarchy - can only create users with lower privileges
        $currentUser = Auth::user();
        $currentUserRole = $currentUser->roles->first()->name ?? null;
        $roleHierarchy = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];
        
        if ($currentUserRole) {
            $currentUserHierarchy = array_search($currentUserRole, $roleHierarchy);
            $targetRoleHierarchy = array_search($validated['role'], $roleHierarchy);
            
            if ($currentUserHierarchy !== false && $targetRoleHierarchy !== false) {
                if ($targetRoleHierarchy <= $currentUserHierarchy) {
                    return redirect()->back()->withInput()
                        ->with('error', 'You are not authorized to create users with equal or higher privileges.');
                }
            }
        }

        DB::beginTransaction();

        try {
            // Create the user
            $user = User::create([
                'name'              => $validated['name'],
                'email'             => $validated['email'],
                'password'          => Hash::make($validated['password']),
                'phone'             => $validated['phone'] ?? null,
                'address'           => $validated['address'] ?? null,
                'email_verified_at' => now(),
            ]);

            // Assign role
            $user->assignRole($validated['role']);

            DB::commit();

            return redirect()->route('dashboard.users.index')
                ->with('success', 'User created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating user: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Inertia\Response | \Illuminate\Http\RedirectResponse
     */
    public function show(User $user)
    {
        // Make sure the user is not a customer
        if ($user->hasRole(RolesEnum::CUSTOMER->value)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'Please use customer management for this user.');
        }

        // Block access to super_admin for non-super-admin users
        if ($user->hasRole(RolesEnum::SUPER_ADMIN->value) && !Auth::user()?->hasRole(RolesEnum::SUPER_ADMIN->value)) {
            return redirect()->route('dashboard.users.index')->with('error', 'You are not allowed to view this user.');
        }

        $user->load(['roles']);

        return Inertia::render('Dashboard/Users/Show', [
            'user' => $user,
        ]);
    }

    /**
     * Show the form for editing the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Inertia\Response | \Illuminate\Http\RedirectResponse
     */
    public function edit(User $user)
    {
        // Make sure the user is not a customer
        if ($user->hasRole(RolesEnum::CUSTOMER->value)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'Please use customer management for this user.');
        }

        // Check role hierarchy - can only edit users with lower privileges
        if (!$this->canModifyUser($user)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'You are not authorized to edit users with equal or higher privileges.');
        }

        // Get assignable roles based on role hierarchy
        $currentUser = Auth::user();
        $currentUserRole = $currentUser->roles->first()->name ?? null;
        
        // Define role hierarchy
        $roleHierarchy = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];
        
        // Get roles that current user can assign (lower hierarchy only)
        $rolesQuery = Role::query()->where('name', '!=', RolesEnum::CUSTOMER->value);
        
        if ($currentUserRole) {
            $currentUserHierarchy = array_search($currentUserRole, $roleHierarchy);
            
            // Only allow assigning roles lower in the hierarchy
            if ($currentUserHierarchy !== false) {
                $allowedRoles = array_slice($roleHierarchy, $currentUserHierarchy + 1);
                if (!empty($allowedRoles)) {
                    $rolesQuery->whereIn('name', $allowedRoles);
                } else {
                    // If no lower roles exist, return empty roles list
                    $rolesQuery->whereRaw('1 = 0');
                }
            }
        } else {
            // No role detected, only allow lowest hierarchy
            $rolesQuery->where('name', '=', RolesEnum::MANAGER->value);
        }
        
        $roles = $rolesQuery->get();
        $user->load('roles');

        return Inertia::render('Dashboard/Users/Edit', [
            'user'      => $user,
            'userRole'  => $user->roles->first()->name ?? null,
            'roles'     => $roles,
        ]);
    }

    /**
     * Update the specified user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        // Make sure the user is not a customer
        if ($user->hasRole(RolesEnum::CUSTOMER->value)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'Please use customer management for this user.');
        }

        // Check role hierarchy - can only update users with lower privileges
        if (!$this->canModifyUser($user)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'You are not authorized to update users with equal or higher privileges.');
        }

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password'  => ['nullable', new PasswordRules()],
            'phone'     => ['nullable', 'string', 'max:20'],
            'address'   => ['nullable', 'string'],
            'role'      => ['required', 'exists:roles,name'],
        ]);

        // Check role hierarchy for the new role being assigned
        $currentUser = Auth::user();
        $currentUserRole = $currentUser->roles->first()->name ?? null;
        $roleHierarchy = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];
        
        if ($currentUserRole) {
            $currentUserHierarchy = array_search($currentUserRole, $roleHierarchy);
            $targetRoleHierarchy = array_search($validated['role'], $roleHierarchy);
            
            if ($currentUserHierarchy !== false && $targetRoleHierarchy !== false) {
                if ($targetRoleHierarchy <= $currentUserHierarchy) {
                    return redirect()->back()->withInput()
                        ->with('error', 'You are not authorized to assign roles with equal or higher privileges.');
                }
            }
        }

        DB::beginTransaction();

        try {
            // Update user data
            $userData = [
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'phone'     => $validated['phone'] ?? null,
                'address'   => $validated['address'] ?? null,
            ];

            // Only update password if provided
            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            // Update roles (remove existing and add new)
            $user->syncRoles([$validated['role']]);

            DB::commit();

            return redirect()->route('dashboard.users.index')
                ->with('success', 'User updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating user: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified user from storage.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(User $user)
    {
        // Make sure the user is not a customer
        if ($user->hasRole(RolesEnum::CUSTOMER->value)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'Please use customer management for this user.');
        }

        // Prevent deleting your own account
        if ($user->id === auth()->id()) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        // Check role hierarchy - can only delete users with lower privileges
        if (!$this->canModifyUser($user)) {
            return redirect()->route('dashboard.users.index')
                ->with('error', 'You are not authorized to delete users with equal or higher privileges.');
        }

        // Optional: prevent deleting the last super_admin account
        if ($user->hasRole(RolesEnum::SUPER_ADMIN->value)) {
            $superAdminCount = User::role(RolesEnum::SUPER_ADMIN->value)->count();
            if ($superAdminCount <= 1) {
                return redirect()->route('dashboard.users.index')->with('error', 'Cannot delete the last super_admin account.');
            }
        }

        DB::beginTransaction();

        try {
            // Delete the user
            $user->delete();

            DB::commit();

            return redirect()->route('dashboard.users.index')
                ->with('success', 'User deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('dashboard.users.index')
                ->with('error', 'Error deleting user: ' . $e->getMessage());
        }
    }

    /**
     * Export users to Excel or CSV
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request)
    {
        $format     = $request->format ?? 'xlsx';
        $filename   = 'users-' . date('Y-m-d') . '.' . $format;

        return Excel::download(new UserExport, $filename);
    }
}
