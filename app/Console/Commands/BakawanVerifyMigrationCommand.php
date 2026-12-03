<?php

namespace App\Console\Commands;

use App\Models\Rtlh;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class BakawanVerifyMigrationCommand extends Command
{
    protected $signature = 'bakawan:verify-migration';

    protected $description = 'Verify BAKAWAN PERKIM database schema, row counts, and Eloquent relation integrity';

    public function handle(): int
    {
        $requiredTables = [
            'users',
            'roles',
            'permissions',
            'model_has_roles',
            'rtlh',
            'rtlh_kondisi_rumah',
            'rtlh_kelayakan_rumah',
            'rtlh_bukti',
            'rtlh_verif',
            'rtlh_verif_files',
            'rtlh_catatan',
            '__rtlh',
            'setup_rtlh',
            'setup_verif',
            'setup_verif_field',
            'setup_verif_field_value',
            'stts_verif',
            'stts_realisasi',
            'indonesia_provinces',
            'indonesia_cities',
            'indonesia_districts',
            'indonesia_villages',
            'kawasan_kumuh',
            'bantaran_sungai',
            'posts',
            'gallery_directory',
            'gallery_files',
            'gallery_video',
            'push_notifications',
            'audits',
            'login_history',
            'sessions',
            'settings',
            'personalisations',
            'app_notifications',
            'app_notification_reads',
        ];

        $failures = [];
        $rows = [];

        foreach ($requiredTables as $table) {
            if (! Schema::hasTable($table)) {
                $failures[] = "Missing table: {$table}";
                $rows[] = [$table, 'MISSING'];

                continue;
            }
            $count = DB::table($table)->count();
            $rows[] = [$table, number_format($count)];
        }

        $this->table(['Table', 'Row Count'], $rows);

        if (Schema::hasTable('users')) {
            $missingSlug = DB::table('users')
                ->whereNull('user_slug')
                ->orWhere('user_slug', '')
                ->count();
            if ($missingSlug > 0) {
                $failures[] = "Users missing user_slug: {$missingSlug}";
            }

            $missingUsername = DB::table('users')
                ->whereNull('username')
                ->orWhere('username', '')
                ->count();
            if ($missingUsername > 0) {
                $failures[] = "Users missing username: {$missingUsername}";
            }
        }

        foreach (['superuser', 'Admin', 'General', 'TFL', 'Konsultan'] as $roleName) {
            if (! Role::where('name', $roleName)->exists()) {
                $failures[] = "Missing required role: {$roleName}";
            }
        }

        try {
            if (User::count() > 0) {
                $sampleUser = User::with('roles')->first();
                $sampleUser?->getAllPermissions();
            }

            if (Rtlh::count() > 0) {
                Rtlh::with(['kondisiRumah', 'kelayakanRumah', 'kecamatan', 'kelurahan', 'verifications'])->first();
            }
        } catch (\Throwable $e) {
            $failures[] = 'Eloquent relation check failed: '.$e->getMessage();
        }

        if ($failures !== []) {
            foreach ($failures as $failure) {
                $this->error($failure);
            }

            return self::FAILURE;
        }

        $this->info('All BAKAWAN PERKIM migration verification checks passed.');

        return self::SUCCESS;
    }
}
