<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\SetupRtlh;
use App\Models\SetupVerif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BakawanMasterSeeder extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('indonesia_provinces')) {
            Province::firstOrCreate(
                ['id' => '63'],
                ['name' => 'KALIMANTAN SELATAN'],
            );
        }

        if (Schema::hasTable('indonesia_cities')) {
            City::firstOrCreate(
                ['id' => '6371'],
                ['province_id' => '63', 'name' => 'KOTA BANJARMASIN'],
            );
        }

        if (Schema::hasTable('indonesia_districts')) {
            $districts = [
                '637101' => 'BANJARMASIN SELATAN',
                '637102' => 'BANJARMASIN TIMUR',
                '637103' => 'BANJARMASIN BARAT',
                '637104' => 'BANJARMASIN UTARA',
                '637105' => 'BANJARMASIN TENGAH',
            ];

            foreach ($districts as $id => $name) {
                District::firstOrCreate(
                    ['id' => $id],
                    ['city_id' => '6371', 'name' => $name],
                );
            }
        }

        if (Schema::hasTable('setup_rtlh') && SetupRtlh::count() === 0) {
            $now = now();
            DB::table('setup_rtlh')->insert([
                ['id' => 1, 'parent_id' => 0, 'name' => 'Identitas Diri', 'ref' => null, 'ref2' => null, 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'parent_id' => 0, 'name' => 'Kondisi Rumah', 'ref' => null, 'ref2' => null, 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'parent_id' => 0, 'name' => 'Kelayakan Rumah', 'ref' => null, 'ref2' => null, 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Schema::hasTable('setup_verif') && SetupVerif::count() === 0) {
            $now = now();
            DB::table('setup_verif')->insert([
                ['id' => 1, 'parent_id' => 0, 'name' => 'Uploads', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'parent_id' => 0, 'name' => 'Data Verifikasi', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }
}
