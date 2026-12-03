<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\User;
use App\Models\Village;
use App\Services\DataTableService;
use App\Services\Media\SecureUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function __construct(private DataTableService $dataTable)
    {
        $this->middleware('permission:view-users|manage-users');
    }

    public function index(Request $request, SecureUploadService $uploadService)
    {
        $query = User::query()->with(['roles:id,name', 'permissions:id,name', 'kecamatan:id,name', 'kelurahan:id,name']);

        if ($idKecamatan = $request->input('id_kecamatan')) {
            $query->where('id_kecamatan', $idKecamatan);
        }

        if ($idKelurahan = $request->input('id_kelurahan')) {
            $query->where('id_kelurahan', $idKelurahan);
        }

        if ($roleFilter = $request->input('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $roleFilter)->orWhere('roles.name', $roleFilter));
        }

        $result = $this->dataTable->process(
            query: $query,
            request: $request,
            config: [
                'searchable' => ['name', 'username', 'email', 'no_wa', 'roles.name'],
                'sortable' => [
                    'name' => ['type' => 'simple'],
                    'username' => ['type' => 'simple'],
                    'email' => ['type' => 'simple'],
                    'created_at' => ['type' => 'simple'],
                ],
                'resource' => 'users',
                'transform' => function ($user) use ($uploadService) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'no_wa' => $user->no_wa,
                        'pekerjaan' => $user->pekerjaan,
                        'id_kecamatan' => $user->id_kecamatan,
                        'id_kelurahan' => $user->id_kelurahan,
                        'kecamatan_name' => $user->kecamatan?->name,
                        'kelurahan_name' => $user->kelurahan?->name,
                        'foto_url' => $uploadService->resolveUrl($user->foto),
                        'email_verified_at' => $user->email_verified_at,
                        'email_verified_at_formatted' => $user->email_verified_at_formatted,
                        'email_verified_at_full' => $user->email_verified_at_full,
                        'password_expiry_at' => $user->password_expiry_at,
                        'password_changed_at' => $user->password_changed_at,
                        'disable_account' => $user->disable_account,
                        'account_locked' => $user->account_locked,
                        'force_password_change' => $user->force_password_change,
                        'created_at_full' => $user->created_at_full,
                        'created_at' => $user->created_at,
                        'updated_at' => $user->updated_at,
                        'deleted_at' => $user->deleted_at,
                        'created_at_formatted' => $user->created_at_formatted,
                        'deleted_at_formatted' => $user->deleted_at_formatted,
                        'deleted_at_full' => $user->deleted_at_full,
                        'auto_destroy' => $user->auto_destroy,
                        'auto_destroy_date' => $user->auto_destroy_date,
                        'auto_destroy_date_formatted' => $user->auto_destroy_date_formatted,
                        'auto_destroy_date_full' => $user->auto_destroy_date_full,
                        'restore_date' => $user->restore_date,
                        'restore_date_formatted' => $user->restore_date_formatted,
                        'restore_date_full' => $user->restore_date_full,
                        'roles' => $user->roles,
                        'permissions' => $user->permissions,
                        'is_superuser' => $user->isSuperUser(),
                    ];
                },
            ],
        );

        $deletedUsers = User::query()->onlyDeleted()->count();
        $kecamatan = Schema::hasTable('indonesia_districts')
            ? District::query()->where('city_id', '6371')->orderBy('name')->get(['id', 'name'])
            : collect();

        return Inertia::render('Admin/User/IndexUserPage', [
            'users' => $result['data'],
            'deletedUsers' => $deletedUsers,
            'roles' => [
                'data' => Role::select(['id', 'name'])->get(),
            ],
            'kecamatan' => $kecamatan,
            'filters' => array_merge($result['filters'] ?? [], [
                'id_kecamatan' => $request->input('id_kecamatan', ''),
                'id_kelurahan' => $request->input('id_kelurahan', ''),
                'role' => $request->input('role', ''),
            ]),
        ]);
    }

    public function store(Request $request, SecureUploadService $uploadService)
    {
        abort_unless($request->user()?->hasAnyPermission(['manage-users', 'edit-users']), 403);

        if (trim((string) $request->input('email', '')) === '') {
            $request->merge(['email' => null]);
        }

        $selectedRole = $request->filled('role') ? Role::find($request->input('role')) : null;
        $isGeneralRole = $selectedRole && strcasecmp($selectedRole->name, 'General') === 0;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:4', 'max:100', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role' => ['nullable', 'exists:roles,id'],
            'id_kecamatan' => [$isGeneralRole ? 'required' : 'nullable', 'string', 'max:10', Rule::exists('indonesia_districts', 'id')],
            'id_kelurahan' => [$isGeneralRole ? 'required' : 'nullable', 'string', 'max:10', Rule::exists('indonesia_villages', 'id')],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'pekerjaan' => ['nullable', 'string', 'max:120'],
            'force_password_change' => ['boolean'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        $validatedData = $request->validate($rules);

        $forceChange = array_key_exists('force_password_change', $validatedData)
            ? (bool) $validatedData['force_password_change']
            : true;

        $fotoPath = $request->hasFile('foto')
            ? $uploadService->storeImage($request->file('foto'), 'foto', 600)
            : null;

        $user = User::create([
            'name' => $validatedData['name'],
            'username' => $validatedData['username'],
            'email' => $validatedData['email'] ?? null,
            'password' => Hash::make($validatedData['password']),
            'id_kecamatan' => $validatedData['id_kecamatan'] ?? null,
            'id_kelurahan' => $validatedData['id_kelurahan'] ?? null,
            'no_wa' => $validatedData['no_wa'] ?? null,
            'pekerjaan' => $validatedData['pekerjaan'] ?? null,
            'foto' => $fotoPath,
            'profile_image_type' => $fotoPath ? 'foto' : 'avatar',
            'force_password_change' => $forceChange,
            'password_changed_at' => $forceChange ? null : now(),
            'email_verified_at' => now(),
        ]);

        if ($selectedRole) {
            $user->assignRole($selectedRole);
        }

        return redirect()->back()->with('success', __('notifications.admin.new_user_created_successfully'));
    }

    public function edit(Request $request, $id, SecureUploadService $uploadService)
    {
        abort_unless($request->user()?->hasAnyPermission(['manage-users', 'edit-users']), 403);

        $user = User::with(['permissions:id,name', 'roles:id,name'])->findOrFail($id);

        $kecamatan = Schema::hasTable('indonesia_districts')
            ? District::query()->where('city_id', '6371')->orderBy('name')->get(['id', 'name'])
            : collect();

        $kelurahan =
            $user->id_kecamatan && Schema::hasTable('indonesia_villages')
                ? Village::query()->where('district_id', $user->id_kecamatan)->orderBy('name')->get(['id', 'name'])
                : collect();

        return Inertia::render('Admin/User/EditUserPage', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'no_wa' => $user->no_wa,
                'pekerjaan' => $user->pekerjaan,
                'id_kecamatan' => $user->id_kecamatan,
                'id_kelurahan' => $user->id_kelurahan,
                'foto_url' => $uploadService->resolveUrl($user->foto),
                'email_verified_at' => $user->email_verified_at,
                'email_verified_at_formatted' => $user->email_verified_at_formatted,
                'email_verified_at_full' => $user->email_verified_at_full,
                'password_expiry_at' => $user->password_expiry_at,
                'password_changed_at' => $user->password_changed_at,
                'disable_account' => $user->disable_account,
                'force_password_change' => $user->force_password_change,
                'created_at_full' => $user->created_at_full,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'deleted_at' => $user->deleted_at,
                'created_at_formatted' => $user->created_at_formatted,
                'deleted_at_formatted' => $user->deleted_at_formatted,
                'deleted_at_full' => $user->deleted_at_full,
                'auto_destroy' => $user->auto_destroy,
                'auto_destroy_date' => $user->auto_destroy_date,
                'auto_destroy_date_formatted' => $user->auto_destroy_date_formatted,
                'auto_destroy_date_full' => $user->auto_destroy_date_full,
                'restore_date' => $user->restore_date,
                'restore_date_formatted' => $user->restore_date_formatted,
                'restore_date_full' => $user->restore_date_full,
                'roles' => $user->roles,
                'permissions' => $user->permissions->map(
                    fn ($permission) => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                    ],
                ),
                'is_superuser' => $user->isSuperUser(),
            ],
            'kecamatan' => $kecamatan,
            'kelurahan' => $kelurahan,
            'permissions' => [
                'data' => Permission::select(['id', 'name'])->get(),
            ],
            'roles' => [
                'data' => Role::select(['id', 'name'])->get(),
            ],
        ]);
    }

    public function update(Request $request, $id, SecureUploadService $uploadService)
    {
        abort_unless($request->user()?->hasAnyPermission(['manage-users', 'edit-users']), 403);

        $user = User::findOrFail($id);

        if (trim((string) $request->input('email', '')) === '') {
            $request->merge(['email' => null]);
        }

        if ($user->isSuperUser()) {
            $currentRoleId = $user->roles->first()?->id;
            $isRoleBeingChanged = $request->filled('role') && $request->role != $currentRoleId;

            if ($request->disable_account || $request->force_password_change || $isRoleBeingChanged) {
                return redirect()->back()->with('error', __('notifications.errors.su_status_cannot_be_modified'));
            }
        }

        $selectedRole = $request->filled('role') ? Role::find($request->input('role')) : $user->roles->first();
        $isGeneralRole = $selectedRole && strcasecmp($selectedRole->name, 'General') === 0;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'role' => ['nullable', 'exists:roles,id'],
            'id_kecamatan' => [$isGeneralRole ? 'required' : 'nullable', 'string', 'max:10', Rule::exists('indonesia_districts', 'id')],
            'id_kelurahan' => [$isGeneralRole ? 'required' : 'nullable', 'string', 'max:10', Rule::exists('indonesia_villages', 'id')],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'pekerjaan' => ['nullable', 'string', 'max:120'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['exists:permissions,id'],
            'disable_account' => ['boolean'],
            'auto_destroy' => ['boolean'],
            'force_password_change' => ['boolean'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        $validatedData = $request->validate($rules);

        if ($request->boolean('force_password_change') && $request->boolean('disable_account')) {
            return back()->withErrors([
                'error' => __('notifications.errors.user_cannot_be_disabled_and_force_change_pw'),
            ]);
        }

        $attributes = [
            'name' => $validatedData['name'],
            'username' => $validatedData['username'] ?? $user->username,
            'email' => array_key_exists('email', $validatedData) ? $validatedData['email'] : $user->email,
            'id_kecamatan' => $validatedData['id_kecamatan'] ?? null,
            'id_kelurahan' => $validatedData['id_kelurahan'] ?? null,
            'no_wa' => $validatedData['no_wa'] ?? null,
            'pekerjaan' => $validatedData['pekerjaan'] ?? null,
            'force_password_change' => $request->boolean('force_password_change'),
            'disable_account' => $request->boolean('disable_account'),
            'auto_destroy' => $request->boolean('auto_destroy'),
        ];

        if ($request->filled('password')) {
            $attributes['password'] = Hash::make($validatedData['password']);
            if ($user->id !== Auth::id()) {
                $attributes['password_changed_at'] = null;
                $attributes['force_password_change'] = true;
            } else {
                $attributes['password_changed_at'] = now();
            }
        }

        if ($request->hasFile('foto')) {
            $oldFoto = $user->foto;
            $attributes['foto'] = $uploadService->storeImage($request->file('foto'), 'foto', 600);
            $attributes['profile_image_type'] = 'foto';
            if ($oldFoto && $oldFoto !== $attributes['foto']) {
                $uploadService->deleteSafely($oldFoto);
            }
        }

        $user->update($attributes);

        if ($request->filled('role')) {
            $user->syncRoles([$request->role]);
        }

        if ($request->has('permissions')) {
            $user->syncPermissions($request->permissions ?? []);
        }

        return redirect()->back()->with('success', __('notifications.admin.user_account_updated_successfully'));
    }

    public function destroy(Request $request, $id)
    {
        abort_unless($request->user()?->hasAnyPermission(['manage-users', 'delete-users']), 403);

        $user = User::findOrFail($id);

        if (! $user->canBeDeleted()) {
            return redirect()->back()->with('error', __('notifications.errors.su_cannot_be_deleted'));
        }

        $user->delete();

        return redirect()
            ->route('admin.user.deleted.index')
            ->with('success', __('notifications.admin.user_deleted_successully'));
    }
}
