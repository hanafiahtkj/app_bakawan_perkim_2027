<?php

namespace Database\Seeders;

use App\Models\Personalisation;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::withoutSyncingToSearch(function () {
            if (config('seeders.users.superAdmin.enabled')) {
                $seededSuperAdminEmail = config('seeders.users.superAdmin.email');
                $superuser = User::where('email', $seededSuperAdminEmail)->first();
                if ($superuser === null) {
                    $superuser = User::create([
                        'name' => config('seeders.users.superAdmin.name'),
                        'username' => 'superadmin',
                        'email' => $seededSuperAdminEmail,
                        'password' => bcrypt(config('seeders.users.superAdmin.password')),
                        'password_changed_at' => now(),
                        'email_verified_at' => now(),
                    ]);
                    $superuser->assignRole(config('seeders.users.superAdmin.role'));
                }
            }

            if (config('seeders.users.regular.enabled')) {
                $seededRegularEmail = config('seeders.users.regular.email');
                $regularUser = User::where('email', $seededRegularEmail)->first();
                if ($regularUser === null) {
                    $regularUser = User::create([
                        'name' => config('seeders.users.regular.name'),
                        'username' => 'operator',
                        'email' => $seededRegularEmail,
                        'password' => bcrypt(config('seeders.users.regular.password')),
                        'password_changed_at' => now(),
                        'email_verified_at' => now(),
                    ]);
                    $regularUser->assignRole('General');
                }
            }
        });

        if (Personalisation::count() === 0) {
            Personalisation::create([
                'app_name' => 'BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni',
                'copyright_text' => '© 2027 BAKAWAN RTLH — DPRKP Kota Banjarmasin',
            ]);
        }
    }
}
