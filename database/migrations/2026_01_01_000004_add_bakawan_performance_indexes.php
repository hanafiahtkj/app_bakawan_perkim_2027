<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add non-destructive performance indexes compatible with MySQL 5.7+.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (Schema::hasTable('rtlh')) {
            if (! Schema::hasIndex('rtlh', 'rtlh_nik_idx')) {
                if ($driver === 'mysql') {
                    DB::statement('CREATE INDEX rtlh_nik_idx ON rtlh (nik(32))');
                } else {
                    Schema::table('rtlh', fn (Blueprint $t) => $t->index('nik', 'rtlh_nik_idx'));
                }
            }

            if (! Schema::hasIndex('rtlh', 'rtlh_no_kk_idx')) {
                if ($driver === 'mysql') {
                    DB::statement('CREATE INDEX rtlh_no_kk_idx ON rtlh (no_kk(32))');
                } else {
                    Schema::table('rtlh', fn (Blueprint $t) => $t->index('no_kk', 'rtlh_no_kk_idx'));
                }
            }

            $this->ensureIndex('rtlh', 'rtlh_id_user_idx', ['id_user']);
            $this->ensureIndex('rtlh', 'rtlh_wilayah_idx', ['id_kecamatan', 'id_kelurahan']);
            $this->ensureIndex('rtlh', 'rtlh_status_idx', ['stts_verif', 'stts_realisasi']);
            $this->ensureIndex('rtlh', 'rtlh_created_at_idx', ['created_at']);
        }

        if (Schema::hasTable('__rtlh') && ! Schema::hasIndex('__rtlh', 'archive_rtlh_nik_idx')) {
            if ($driver === 'mysql') {
                DB::statement('CREATE INDEX archive_rtlh_nik_idx ON __rtlh (nik(32))');
            } else {
                Schema::table('__rtlh', fn (Blueprint $t) => $t->index('nik', 'archive_rtlh_nik_idx'));
            }
        }

        $this->ensureIndex('rtlh_kondisi_rumah', 'rtlh_kondisi_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_kelayakan_rumah', 'rtlh_kelayakan_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_bukti', 'rtlh_bukti_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_catatan', 'rtlh_catatan_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_verif', 'rtlh_verif_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_verif', 'rtlh_verif_id_user_idx', ['id_user']);
        $this->ensureIndex('rtlh_verif', 'rtlh_verif_stts_idx', ['stts_verif']);
        $this->ensureIndex('rtlh_verif_files', 'rtlh_verif_files_id_rtlh_idx', ['id_rtlh']);
        $this->ensureIndex('rtlh_verif_files', 'rtlh_verif_files_id_verif_idx', ['id_rtlh_verif']);
        $this->ensureIndex('setup_rtlh', 'setup_rtlh_parent_status_idx', ['parent_id', 'status']);
        $this->ensureIndex('push_notifications', 'push_notif_user_created_idx', ['id_user', 'created_at']);
    }

    private function ensureIndex(string $table, string $indexName, array $columns): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }

    public function down(): void
    {
        // Indexes can remain or be dropped manually if ever needed.
    }
};
