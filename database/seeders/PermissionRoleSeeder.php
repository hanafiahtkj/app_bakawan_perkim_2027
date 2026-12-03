<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionRoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = $this->createPermissions();
        $roles = $this->createRoles();
        $this->assignPermissions($roles, $permissions);
    }

    private function createPermissions(): array
    {
        $permissionData = [
            'dashboard-view' => 'View Dashboard',

            // User Management
            'manage-users' => 'Manage user accounts',
            'view-users' => 'View user accounts',
            'edit-users' => 'Edit user accounts',
            'delete-users' => 'Delete user accounts',
            'edit-profile' => 'Edit own profile',
            'ban-users' => 'Ban/suspend user accounts',

            // System
            'access-dashboard' => 'Access admin dashboard',
            'manage-settings' => 'Manage system settings',
            'manage-security-settings' => 'Manage system security settings',
            'view-sessions' => 'View Sessions',
            'view-health' => 'View Health',

            // Audit & Monitoring
            'view-audits' => 'View system audit logs',

            // Backup Management
            'manage-backups' => 'Create and manage system backups',
            'view-backups' => 'View Backups',

            // Personalisation
            'manage-personalization' => 'Manage system appearance and branding',
            'view-personalisation' => 'View system appearance and branding',
            'update-personalisation' => 'Update system appearance and branding',
            'upload-personalisation-files' => 'Upload system appearance and branding files',
            'delete-personalisation-files' => 'Delete system appearance and branding files',

            // Roles & Permissions
            'manage-roles' => 'Manage user roles',
            'manage-permissions' => 'Manage user permissions',
            'view-permissions-roles' => 'View permissions and roles',

            // Login History
            'view-login-history' => 'View user login history',

            // App Notifications
            'view-notifications' => 'User Can View Notifications',
            'edit-notifications' => 'User Can Edit, Mark as Read, and Dismiss Notifications',
            'create-notifications' => 'User Can Create Notifications',
            'delete-notifications' => 'User Can Delete Notifications',
            'manage-notifications' => 'Admin Can Manage Notifications',

            // User Impersonation
            'impersonate-users' => 'Admin Can Impersonate Users',

            // BAKAWAN PERKIM Domain Permissions
            'view-rtlh' => 'Lihat data RTLH',
            'create-rtlh' => 'Tambah usulan data RTLH',
            'edit-rtlh' => 'Ubah data RTLH',
            'delete-rtlh' => 'Hapus data RTLH',
            'verify-rtlh' => 'Verifikasi lapangan data RTLH',
            'realize-rtlh' => 'Tetapkan realisasi bantuan RTLH',
            'import-rtlh' => 'Import data RTLH dari Excel',
            'export-rtlh' => 'Export data RTLH ke Excel',
            'view-rtlh-archive' => 'Lihat arsip data RTLH 2017',
            'view-gis' => 'Akses peta WebGIS RTLH',
            'manage-pemukiman' => 'Kelola data kawasan kumuh & bantaran sungai',
            'manage-setup' => 'Kelola master wilayah, setup RTLH & verifikasi',
            'manage-cms' => 'Kelola berita, galeri foto/video & syarat ketentuan',
            'manage-fcm' => 'Kelola pengiriman push notification FCM',
        ];

        $permissions = [];

        foreach ($permissionData as $name => $description) {
            $permissions[$name] = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description],
            );
        }

        return $permissions;
    }

    private function createRoles(): array
    {
        $roleData = [
            'superuser' => 'Superuser dengan akses penuh sistem',
            'Admin' => 'Administrator DPRKP Kota Banjarmasin',
            'TFL' => 'Tenaga Fasilitator Lapangan (Verifikator RTLH)',
            'Konsultan' => 'Konsultan Pendataan & Pengawasan RTLH',
            'General' => 'Operator Kelurahan / Kecamatan',
            'user' => 'Pengguna standar dengan akses terbatas',
        ];

        $roles = [];

        foreach ($roleData as $name => $description) {
            $roles[$name] = Role::updateOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description],
            );
        }

        return $roles;
    }

    private function assignPermissions(array $roles, array $permissions): void
    {
        $roles['superuser']->syncPermissions(array_values($permissions));
        $roles['Admin']->syncPermissions(array_values($permissions));

        $roles['TFL']->syncPermissions([
            $permissions['dashboard-view'],
            $permissions['edit-profile'],
            $permissions['view-notifications'],
            $permissions['edit-notifications'],
            $permissions['view-rtlh'],
            $permissions['edit-rtlh'],
            $permissions['verify-rtlh'],
            $permissions['realize-rtlh'],
            $permissions['export-rtlh'],
            $permissions['view-rtlh-archive'],
            $permissions['view-gis'],
        ]);

        $roles['Konsultan']->syncPermissions([
            $permissions['dashboard-view'],
            $permissions['edit-profile'],
            $permissions['view-notifications'],
            $permissions['edit-notifications'],
            $permissions['view-rtlh'],
            $permissions['create-rtlh'],
            $permissions['edit-rtlh'],
            $permissions['export-rtlh'],
            $permissions['view-rtlh-archive'],
            $permissions['view-gis'],
        ]);

        $roles['General']->syncPermissions([
            $permissions['dashboard-view'],
            $permissions['edit-profile'],
            $permissions['view-notifications'],
            $permissions['edit-notifications'],
            $permissions['view-rtlh'],
            $permissions['create-rtlh'],
            $permissions['edit-rtlh'],
            $permissions['export-rtlh'],
            $permissions['view-gis'],
        ]);

        $roles['user']->syncPermissions([
            $permissions['edit-profile'],
            $permissions['dashboard-view'],
            $permissions['view-notifications'],
            $permissions['edit-notifications'],
        ]);
    }
}
