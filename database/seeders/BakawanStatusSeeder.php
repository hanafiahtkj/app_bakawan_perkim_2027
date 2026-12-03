<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BakawanStatusSeeder extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('stts_verif')) {
            $verifStatuses = [
                1 => 'Diterima',
                2 => 'Ditolak',
                3 => 'Perlu perbaikan',
                4 => 'Sudah selesai diperbaiki',
            ];

            foreach ($verifStatuses as $id => $name) {
                $exists = DB::table('stts_verif')->where('id', $id)->exists();
                if (! $exists) {
                    DB::table('stts_verif')->insert(['id' => $id, 'name' => $name]);
                }
            }
        }

        if (Schema::hasTable('stts_realisasi')) {
            $realisasiStatuses = [
                1 => 'Selesai',
                2 => 'Batal',
            ];

            foreach ($realisasiStatuses as $id => $name) {
                $exists = DB::table('stts_realisasi')->where('id', $id)->exists();
                if (! $exists) {
                    DB::table('stts_realisasi')->insert(['id' => $id, 'name' => $name]);
                }
            }
        }
    }
}
