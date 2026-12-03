<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Setting::count() === 0) {
            Setting::create([
                'passwordless_login' => false,
                'password_expiry' => false,
                'two_factor_authentication' => false,
                'rtlh_baseline_offset' => 0,
                'rtlh_baseline_label' => null,
            ]);
        }
    }
}
