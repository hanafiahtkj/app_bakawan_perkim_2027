<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'superuser' => 'Superuser dengan akses penuh sistem',
            'Admin' => 'Administrator DPRKP Kota Banjarmasin',
            'TFL' => 'Tenaga Fasilitator Lapangan (Verifikator RTLH)',
            'Konsultan' => 'Konsultan Pendataan & Pengawasan RTLH',
            'General' => 'Operator Kelurahan / Kecamatan',
            'user' => 'Pengguna standar dengan akses terbatas',
        ];

        foreach ($roles as $name => $description) {
            Role::updateOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description],
            );
        }
    }
}
