<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Idempotently create all legacy BAKAWAN domain tables matching exact production schema.
     */
    public function up(): void
    {
        if (! Schema::hasTable('setup_rtlh')) {
            Schema::create('setup_rtlh', function (Blueprint $table) {
                $table->id();
                $table->integer('parent_id')->default(0);
                $table->string('name');
                $table->string('ref', 100)->nullable();
                $table->string('ref2', 100)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('setup_verif')) {
            Schema::create('setup_verif', function (Blueprint $table) {
                $table->id();
                $table->integer('parent_id')->default(0);
                $table->string('name');
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('setup_verif_field')) {
            Schema::create('setup_verif_field', function (Blueprint $table) {
                $table->id();
                $table->integer('id_setup');
                $table->string('name');
                $table->char('type', 32);
                $table->text('value');
                $table->tinyInteger('status');
                $table->integer('sort_order');
            });
        }

        if (! Schema::hasTable('setup_verif_field_value')) {
            Schema::create('setup_verif_field_value', function (Blueprint $table) {
                $table->id();
                $table->integer('setup_verif_field_id');
                $table->string('name');
                $table->integer('sort_order');
            });
        }

        if (! Schema::hasTable('stts_verif')) {
            Schema::create('stts_verif', function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }

        if (! Schema::hasTable('stts_realisasi')) {
            Schema::create('stts_realisasi', function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }

        if (! Schema::hasTable('rtlh')) {
            Schema::create('rtlh', function (Blueprint $table) {
                $table->id();
                $table->integer('id_user');
                $table->string('nik');
                $table->string('no_kk')->nullable();
                $table->string('nama_lengkap');
                $table->integer('id_kecamatan');
                $table->bigInteger('id_kelurahan');
                $table->string('alamat_lengkap');
                $table->date('tgl_lahir')->nullable();
                $table->integer('jenis_kelamin');
                $table->integer('jenis_pekerjaan');
                $table->integer('jml_penghasilan')->nullable();
                $table->integer('pernah_dibantu');
                $table->string('bantuan_dari');
                $table->integer('umur')->nullable();
                $table->integer('pendidikan')->nullable();
                $table->integer('kawasan_rumah')->nullable();
                $table->integer('stts_verif')->nullable();
                $table->integer('stts_realisasi')->nullable();
                $table->integer('is_old')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rtlh_kondisi_rumah')) {
            Schema::create('rtlh_kondisi_rumah', function (Blueprint $table) {
                $table->id();
                $table->integer('id_rtlh');
                $table->integer('jml_kk');
                $table->integer('jml_penghuni');
                $table->integer('panjang')->nullable();
                $table->integer('lebar')->nullable();
                $table->integer('stts_tanah')->nullable();
                $table->integer('stts_rumah')->nullable();
                $table->integer('stts_tanah_lain')->nullable();
                $table->integer('stts_rumah_lain')->nullable();
                $table->integer('bukti_kepemilikan')->nullable();
                $table->string('foto_bangunan')->nullable();
                $table->string('koordinat_rumah')->nullable();
            });
        }

        if (! Schema::hasTable('rtlh_kelayakan_rumah')) {
            Schema::create('rtlh_kelayakan_rumah', function (Blueprint $table) {
                $table->id();
                $table->integer('id_rtlh');
                $table->integer('pondasi')->nullable();
                $table->integer('kondisi_kolom')->nullable();
                $table->integer('kondisi_konstruksi')->nullable();
                $table->integer('jendela')->nullable();
                $table->integer('ventilasi')->nullable();
                $table->integer('stts_wc')->nullable();
                $table->integer('jarak_air_tpa')->nullable();
                $table->integer('sumber_air_minum')->nullable();
                $table->integer('sumber_listrik')->nullable();
                $table->integer('panjang')->nullable();
                $table->integer('lebar')->nullable();
                $table->integer('material_atap')->nullable();
                $table->integer('kondisi_atap')->nullable();
                $table->integer('material_dinding')->nullable();
                $table->integer('kondisi_dinding')->nullable();
                $table->integer('material_lantai')->nullable();
                $table->integer('kondisi_lantai')->nullable();
                $table->integer('jenis_kloset')->nullable();
                $table->integer('jenis_tpa')->nullable();
                $table->integer('kondisi_plafon')->nullable();
                $table->integer('kondisi_balok')->nullable();
                $table->integer('kondisi_sloof')->nullable();
                $table->integer('fungsi_ruang')->nullable();
            });
        }

        if (! Schema::hasTable('rtlh_bukti')) {
            Schema::create('rtlh_bukti', function (Blueprint $table) {
                $table->id();
                $table->integer('id_rtlh');
                $table->integer('id_setup_bukti');
            });
        }

        if (! Schema::hasTable('rtlh_verif')) {
            Schema::create('rtlh_verif', function (Blueprint $table) {
                $table->id();
                $table->integer('id_rtlh');
                $table->integer('id_user');
                $table->string('nik');
                $table->string('nama_lengkap');
                $table->string('alamat_lengkap');
                $table->integer('jenis_pekerjaan');
                $table->integer('jml_penghasilan')->nullable();
                $table->string('koordinat_rumah')->nullable();
                $table->text('custom_field')->nullable();
                $table->text('catatan')->nullable();
                $table->integer('stts_verif');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rtlh_verif_files')) {
            Schema::create('rtlh_verif_files', function (Blueprint $table) {
                $table->id();
                $table->integer('id_rtlh');
                $table->integer('id_rtlh_verif');
                $table->string('type')->nullable();
                $table->integer('id_setup');
                $table->string('files');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rtlh_catatan')) {
            Schema::create('rtlh_catatan', function (Blueprint $table) {
                $table->id();
                $table->integer('id_user');
                $table->integer('id_rtlh');
                $table->string('catatan');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('__rtlh')) {
            Schema::create('__rtlh', function (Blueprint $table) {
                $table->id();
                $table->string('nik');
                $table->string('nama_lengkap')->nullable();
                $table->char('id_kecamatan2', 10)->nullable();
                $table->char('id_kelurahan2', 10)->nullable();
                $table->string('alamat_lengkap')->nullable();
                $table->date('tgl_lahir')->nullable();
                $table->integer('jenis_kelamin')->nullable();
                $table->integer('jenis_pekerjaan')->nullable();
                $table->integer('jml_penghasilan')->nullable();
                $table->integer('pernah_dibantu')->nullable();
                $table->string('bantuan_dari')->nullable();
                $table->integer('stts_verif')->nullable();
                $table->integer('stts_realisasi')->nullable();
                $table->integer('jml_kk')->nullable();
                $table->integer('jml_penghuni')->nullable();
                $table->integer('panjang1')->nullable();
                $table->integer('lebar1')->nullable();
                $table->integer('stts_tanah')->nullable();
                $table->integer('stts_rumah')->nullable();
                $table->integer('stts_tanah_lain')->nullable();
                $table->integer('stts_rumah_lain')->nullable();
                $table->string('foto_bangunan')->nullable();
                $table->string('koordinat_rumah')->nullable();
                $table->integer('pondasi')->nullable();
                $table->integer('kondisi_kolom')->nullable();
                $table->integer('kondisi_konstruksi')->nullable();
                $table->integer('jendela')->nullable();
                $table->integer('ventilasi')->nullable();
                $table->integer('stts_wc')->nullable();
                $table->integer('jarak_air_tpa')->nullable();
                $table->integer('sumber_air_minum')->nullable();
                $table->integer('sumber_listrik')->nullable();
                $table->integer('material_atap')->nullable();
                $table->integer('kondisi_atap')->nullable();
                $table->integer('material_dinding')->nullable();
                $table->integer('kondisi_dinding')->nullable();
                $table->integer('material_lantai')->nullable();
                $table->integer('kondisi_lantai')->nullable();
                $table->integer('umur')->nullable();
                $table->integer('pendidikan')->nullable();
                $table->integer('kawasan_rumah')->nullable();
            });
        }

        if (! Schema::hasTable('kawasan_kumuh')) {
            Schema::create('kawasan_kumuh', function (Blueprint $table) {
                $table->id();
                $table->char('id_kecamatan', 10)->nullable();
                $table->char('id_kelurahan', 10)->nullable();
                $table->integer('jml_rumah');
                $table->integer('jml_kk');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bantaran_sungai')) {
            Schema::create('bantaran_sungai', function (Blueprint $table) {
                $table->id();
                $table->char('id_kecamatan', 10)->nullable();
                $table->char('id_kelurahan', 10)->nullable();
                $table->string('jenis');
                $table->string('jenis_penanganan');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('posts')) {
            Schema::create('posts', function (Blueprint $table) {
                $table->id();
                $table->integer('id_user');
                $table->string('title');
                $table->text('content');
                $table->char('status', 10);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gallery_directory')) {
            Schema::create('gallery_directory', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('path');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gallery_files')) {
            Schema::create('gallery_files', function (Blueprint $table) {
                $table->id();
                $table->integer('id_directory');
                $table->string('path');
                $table->string('file_name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gallery_video')) {
            Schema::create('gallery_video', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('url');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('push_notifications')) {
            Schema::create('push_notifications', function (Blueprint $table) {
                $table->id();
                $table->integer('id_user');
                $table->string('title');
                $table->string('body');
                $table->string('img')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notifications');
        Schema::dropIfExists('gallery_video');
        Schema::dropIfExists('gallery_files');
        Schema::dropIfExists('gallery_directory');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('bantaran_sungai');
        Schema::dropIfExists('kawasan_kumuh');
        Schema::dropIfExists('__rtlh');
        Schema::dropIfExists('rtlh_catatan');
        Schema::dropIfExists('rtlh_verif_files');
        Schema::dropIfExists('rtlh_verif');
        Schema::dropIfExists('rtlh_bukti');
        Schema::dropIfExists('rtlh_kelayakan_rumah');
        Schema::dropIfExists('rtlh_kondisi_rumah');
        Schema::dropIfExists('rtlh');
        Schema::dropIfExists('stts_realisasi');
        Schema::dropIfExists('stts_verif');
        Schema::dropIfExists('setup_verif_field_value');
        Schema::dropIfExists('setup_verif_field');
        Schema::dropIfExists('setup_verif');
        Schema::dropIfExists('setup_rtlh');
    }
};
