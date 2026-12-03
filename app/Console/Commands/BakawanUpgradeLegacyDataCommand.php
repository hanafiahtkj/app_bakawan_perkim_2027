<?php

namespace App\Console\Commands;

use App\Models\Personalisation;
use App\Models\Setting;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class BakawanUpgradeLegacyDataCommand extends Command
{
    protected $signature = 'bakawan:upgrade-legacy-data';

    protected $description = 'Backfill user slugs, normalize legacy user fields, and sync BAKAWAN PERKIM roles/permissions safely';

    public function handle(): int
    {
        if (! Schema::hasTable('users')) {
            $this->error('Users table does not exist. Run migrations first.');

            return self::FAILURE;
        }

        $this->info('Starting BAKAWAN legacy data upgrade...');

        DB::table('users')->where('email', '')->update(['email' => null]);

        $usedUsernames = DB::table('users')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->pluck('username')
            ->map(fn ($u) => Str::lower((string) $u))
            ->flip()
            ->all();

        $usedSlugs = DB::table('users')
            ->whereNotNull('user_slug')
            ->where('user_slug', '!=', '')
            ->pluck('user_slug')
            ->map(fn ($s) => Str::lower((string) $s))
            ->flip()
            ->all();

        $updatedUsers = 0;

        DB::table('users')
            ->orderBy('id')
            ->chunkById(200, function ($users) use (&$usedUsernames, &$usedSlugs, &$updatedUsers) {
                foreach ($users as $user) {
                    $updates = [];

                    $username = $user->username;
                    if ($username === null || trim((string) $username) === '') {
                        $base = $user->email ? Str::before($user->email, '@') : ($user->name ?: 'user');
                        $candidate = Str::slug($base) ?: 'user';
                        if (isset($usedUsernames[Str::lower($candidate)])) {
                            $candidate .= '-'.$user->id;
                        }
                        while (isset($usedUsernames[Str::lower($candidate)])) {
                            $candidate .= '-'.Str::lower(Str::random(4));
                        }
                        $username = $candidate;
                        $usedUsernames[Str::lower($username)] = true;
                        $updates['username'] = $username;
                    }

                    if ($user->user_slug === null || trim((string) $user->user_slug) === '') {
                        $slugBase = Str::slug((string) $username) ?: 'user';
                        $slug = $slugBase;
                        if (isset($usedSlugs[Str::lower($slug)])) {
                            $slug = $slugBase.'-'.$user->id;
                        }
                        while (isset($usedSlugs[Str::lower($slug)])) {
                            $slug = $slugBase.'-'.Str::lower(Str::random(4));
                        }
                        $usedSlugs[Str::lower($slug)] = true;
                        $updates['user_slug'] = $slug;
                    }

                    if (Schema::hasColumn('users', 'locale') && ($user->locale === null || trim((string) $user->locale) === '')) {
                        $updates['locale'] = 'id';
                    }

                    if ($updates !== []) {
                        DB::table('users')->where('id', $user->id)->update($updates);
                        $updatedUsers++;
                    }
                }
            });

        $this->info("Users normalized/backfilled: {$updatedUsers}");

        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
        $this->callSilent('db:seed', ['--class' => PermissionRoleSeeder::class, '--force' => true]);
        $this->callSilent('db:seed', ['--class' => SettingSeeder::class, '--force' => true]);
        $this->callSilent('db:seed', ['--class' => BakawanStatusSeeder::class, '--force' => true]);

        if (
            Schema::hasTable('settings')
            && Schema::hasColumn('settings', 'rtlh_baseline_offset')
            && Schema::hasTable('rtlh')
            && DB::table('rtlh')->count() > 0
        ) {
            $setting = Setting::first();
            if ($setting && (int) $setting->rtlh_baseline_offset === 0 && $setting->rtlh_baseline_label === null) {
                $setting->update([
                    'rtlh_baseline_offset' => 3470,
                    'rtlh_baseline_label' => 'Baseline historis SK RTLH',
                ]);
            }
        }

        if (Schema::hasTable('personalisations') && Personalisation::count() === 0) {
            Personalisation::create([
                'app_name' => 'BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni',
                'copyright_text' => '© 2027 BAKAWAN RTLH — DPRKP Kota Banjarmasin',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info('BAKAWAN legacy data upgrade completed successfully.');

        return self::SUCCESS;
    }
}
