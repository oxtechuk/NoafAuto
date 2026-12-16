<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\Contracts\ApiResponse;
use App\Http\Controllers\Api\ApiBaseController;
use App\Http\Requests\Api\V1\Roles\RoleRequest;
use App\Http\Resources\V1\RoleResource;
use App\Services\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends ApiBaseController
{
    private const RELATIONS = ['permissions'];

    public function index(Request $request): ApiResponse
    {
        Gate::authorize('viewAny', Role::class);

        $actor = $request->user('employee');

        $roles = Role::where('guard_name', 'employee')
            ->when(! $actor?->isAdmin(), fn ($q) => $q->where('name', '!=', 'admin'))
            ->with(self::RELATIONS)
            ->withCount('users')
            ->latest()
            ->get();

        return $this->respondSuccess(
            RoleResource::collection($roles)->resolve(),
            'Roles retrieved successfully'
        );
    }

    public function permissions(ModuleManager $moduleManager): ApiResponse
    {
        Gate::authorize('viewAny', Role::class);

        $modulesByKey = $moduleManager->all()->keyBy('key');
        foreach ($modulesByKey as $key => $mod) {
            Permission::firstOrCreate([
                'name' => "manage-module-{$key}",
                'guard_name' => 'employee',
            ]);
        }

        $permissions = Permission::where('guard_name', 'employee')
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name'])
            ->map(function (Permission $perm) use ($modulesByKey) {
                $item = [
                    'id' => $perm->id,
                    'name' => $perm->name,
                    'guard_name' => $perm->guard_name,
                ];
                if (str_starts_with($perm->name, 'manage-module-')) {
                    $key = substr($perm->name, strlen('manage-module-'));
                    if (isset($modulesByKey[$key])) {
                        $mod = $modulesByKey[$key];
                        $item['module'] = [
                            'key' => $key,
                            'name' => $mod['name'] ?? $key,
                            'description' => $mod['description'] ?? '',
                        ];
                    }
                }

                return $item;
            })
            ->values();

        return $this->respondSuccess($permissions, 'Permissions retrieved successfully');
    }

    public function store(RoleRequest $request): ApiResponse
    {
        Gate::authorize('create', Role::class);

        $actor = $request->user('employee');
        $name = trim((string) $request->input('name'));
        $permissions = array_values(array_filter(array_map('strval', (array) $request->input('permissions', []))));

        if (! $actor?->isAdmin()) {
            if (strtolower($name) === 'admin') {
                abort(403, 'Unauthorized to create admin role.');
            }
            foreach ($permissions as $permission) {
                if (! $actor?->checkPermissionTo($permission, 'employee')) {
                    abort(403, 'Unauthorized to grant permissions you do not hold.');
                }
            }
        }

        $role = Role::create([
            'name' => $name,
            'guard_name' => 'employee',
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($permissions);
        }

        return $this->respondCreated($this->roleData($role), 'Role created successfully');
    }

    public function show(Role $role): ApiResponse
    {
        Gate::authorize('view', $role);

        return $this->respondSuccess($this->roleData($role));
    }

    public function update(RoleRequest $request, Role $role): ApiResponse
    {
        Gate::authorize('update', $role);

        $actor = $request->user('employee');
        $name = trim((string) $request->input('name'));
        $permissions = array_values(array_filter(array_map('strval', (array) $request->input('permissions', []))));

        if ($role->name === 'admin' && strtolower($name) !== 'admin') {
            abort(403, 'Cannot rename primary admin role.');
        }

        if (! $actor?->isAdmin()) {
            if (strtolower($name) === 'admin') {
                abort(403, 'Unauthorized to assign admin role name.');
            }
            foreach ($permissions as $permission) {
                if (! $actor?->checkPermissionTo($permission, 'employee')) {
                    abort(403, 'Unauthorized to grant permissions you do not hold.');
                }
            }
        }

        $role->update(['name' => $name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($permissions);
        }

        return $this->respondSuccess($this->roleData($role), 'Role updated successfully');
    }

    public function destroy(Role $role): ApiResponse
    {
        Gate::authorize('delete', $role);

        if ($role->name === 'admin') {
            abort(403, 'Cannot delete primary admin role');
        }

        $role->delete();

        return $this->respondDeleted('Role deleted successfully');
    }

    public function storePermission(Request $request): ApiResponse
    {
        Gate::authorize('create', Role::class);

        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:permissions,name'],
        ]);

        $permission = Permission::create([
            'name' => trim((string) $request->input('name')),
            'guard_name' => 'employee',
        ]);

        return $this->respondCreated($permission, 'تم إنشاء الصلاحية بنجاح');
    }

    /**
     * @return array<string, mixed>
     */
    private function roleData(Role $role): array
    {
        $role->load(self::RELATIONS)->loadCount('users');

        return (new RoleResource($role))->resolve();
    }
}
