<?php

namespace Tests\Feature;

use App\Jobs\ImportRtlhExcelJob;
use App\Models\Rtlh;
use App\Models\RtlhArchive2017;
use App\Models\RtlhBukti;
use App\Models\RtlhCatatan;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\User;
use App\Models\Village;
use App\Services\Excel\SimpleXlsxService;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionRoleSeeder::class,
        BakawanStatusSeeder::class,
        BakawanMasterSeeder::class,
    ]);

    Village::create(['id' => '6371010001', 'district_id' => '637101', 'name' => 'MANTUIL']);
    Village::create(['id' => '6371020001', 'district_id' => '637102', 'name' => 'BANUA ANYAR']);

    // Seed minimum setup_rtlh parents matching legacy IDs 4, 5, 11, 160
    $now = now();
    DB::table('setup_rtlh')->insert([
        ['id' => 4, 'parent_id' => 1, 'name' => 'Jenis Kelamin', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 5, 'parent_id' => 1, 'name' => 'Jenis Pekerjaan', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 11, 'parent_id' => 2, 'name' => 'Bukti Kepemilikan', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 160, 'parent_id' => 1, 'name' => 'Pendidikan', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1001, 'parent_id' => 4, 'name' => 'Laki-laki', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1002, 'parent_id' => 5, 'name' => 'Buruh Harian', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1003, 'parent_id' => 160, 'name' => 'SLTA', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1004, 'parent_id' => 11, 'name' => 'SHM', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1005, 'parent_id' => 11, 'name' => 'Segel', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
    ]);
});

function makeRtlhUser(string $role, string $username, ?string $kecamatan = null, ?string $kelurahan = null): User
{
    $user = User::create([
        'name' => "User {$username}",
        'username' => $username,
        'email' => null,
        'id_kecamatan' => $kecamatan,
        'id_kelurahan' => $kelurahan,
        'password' => Hash::make('Password!123'),
        'password_changed_at' => now(),
    ]);
    $user->assignRole($role);

    return $user;
}

test('rtlh crud stores normalized tables, re-encoded photo, enforces role transitions, and deletes cleanly', function () {
    Storage::fake('local');

    $general = makeRtlhUser('General', 'gen_mantuil', '637101', '6371010001');
    $admin = makeRtlhUser('Admin', 'admin_rtlh_crud');

    // General creates RTLH for their own kelurahan
    $response = $this->actingAs($general)->post(route('rtlh.store'), [
        'nik' => '6371011234560001',
        'no_kk' => '6371011234569999',
        'nama_lengkap' => 'Ahmad Rifani',
        'id_kecamatan' => '637101',
        'id_kelurahan' => '6371010001',
        'alamat_lengkap' => 'Jl. Mantuil Raya RT 05',
        'tgl_lahir' => '1980-05-12',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pendidikan' => 1003,
        'pernah_dibantu' => 0,
        'jml_kk' => 1,
        'jml_penghuni' => 4,
        'panjang1' => 6,
        'lebar1' => 5,
        'koordinat_rumah' => '-3.3412,114.5901',
        'bukti_kepemilikan' => [1004, 1005],
        'foto_bangunan' => UploadedFile::fake()->image('rumah.png', 1000, 800),
    ]);

    $rtlh = Rtlh::where('nik', '6371011234560001')->firstOrFail();
    $response->assertRedirect(route('rtlh.show', $rtlh->id));

    expect($rtlh->stts_verif)->toBeNull();
    expect($rtlh->bantuan_dari)->toBe('-');

    $kondisi = RtlhKondisiRumah::where('id_rtlh', $rtlh->id)->firstOrFail();
    expect($kondisi->foto_bangunan)->toStartWith("uploads/rtlh/{$rtlh->id}/");
    expect($kondisi->foto_bangunan)->toEndWith('.jpg');
    Storage::disk('local')->assertExists($kondisi->foto_bangunan);

    expect(RtlhKelayakanRumah::where('id_rtlh', $rtlh->id)->exists())->toBeTrue();
    expect(RtlhBukti::where('id_rtlh', $rtlh->id)->count())->toBe(2);

    // Show page renders
    $this->actingAs($general)
        ->get(route('rtlh.show', $rtlh->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Rtlh/ShowPage'));

    // Simulate TFL marking stts_verif = 3 (Perlu perbaikan), then General edits -> transitions to 4
    $rtlh->update(['stts_verif' => 3]);

    $this->actingAs($general)->put(route('rtlh.update', $rtlh->id), [
        'nik' => '6371011234560001',
        'nama_lengkap' => 'Ahmad Rifani Perbaikan',
        'id_kecamatan' => '637101',
        'id_kelurahan' => '6371010001',
        'alamat_lengkap' => 'Jl. Mantuil Raya RT 06',
        'tgl_lahir' => '1980-05-12',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pendidikan' => 1003,
        'pernah_dibantu' => 0,
        'jml_kk' => 2,
        'jml_penghuni' => 5,
        'bukti_kepemilikan' => [1004],
    ])->assertRedirect(route('rtlh.show', $rtlh->id));

    expect($rtlh->fresh()->stts_verif)->toBe(4);
    expect(RtlhBukti::where('id_rtlh', $rtlh->id)->count())->toBe(1);

    // Admin cannot delete by General, only Admin/delete-rtlh
    $this->actingAs($general)
        ->delete(route('rtlh.destroy', $rtlh->id))
        ->assertForbidden();

    $oldPhoto = $kondisi->foto_bangunan;
    $this->flushSession();
    $this->actingAs($admin)
        ->delete(route('rtlh.destroy', $rtlh->id))
        ->assertRedirect(route('rtlh.index'));

    $this->assertDatabaseMissing('rtlh', ['id' => $rtlh->id]);
    $this->assertDatabaseMissing('rtlh_kondisi_rumah', ['id_rtlh' => $rtlh->id]);
    $this->assertDatabaseMissing('rtlh_kelayakan_rumah', ['id_rtlh' => $rtlh->id]);
    Storage::disk('local')->assertMissing($oldPhoto);
});

test('role scoping prevents IDOR access across kelurahan and konsultan auto-verifies on create', function () {
    $generalMantuil = makeRtlhUser('General', 'gen_1', '637101', '6371010001');
    $generalBanua = makeRtlhUser('General', 'gen_2', '637102', '6371020001');
    $konsultan = makeRtlhUser('Konsultan', 'konsultan_1');

    // Konsultan creates RTLH -> stts_verif auto set to 1 (Diterima)
    $this->actingAs($konsultan)->post(route('rtlh.store'), [
        'nik' => '6371021234560002',
        'nama_lengkap' => 'Siti Rahmah',
        'id_kecamatan' => '637102',
        'id_kelurahan' => '6371020001',
        'alamat_lengkap' => 'Jl. Banua Anyar No 12',
        'tgl_lahir' => '1975-02-10',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pendidikan' => 1003,
        'pernah_dibantu' => 0,
        'jml_kk' => 1,
        'jml_penghuni' => 3,
    ])->assertRedirect();

    $rtlhBanua = Rtlh::where('nik', '6371021234560002')->firstOrFail();
    expect($rtlhBanua->stts_verif)->toBe(1);

    // General Mantuil tries to view/edit Banua Anyar RTLH -> Forbidden
    $this->flushSession();
    $this->actingAs($generalMantuil)
        ->get(route('rtlh.show', $rtlhBanua->id))
        ->assertForbidden();

    $this->actingAs($generalMantuil)
        ->get(route('rtlh.edit', $rtlhBanua->id))
        ->assertForbidden();

    // General Mantuil tries to submit RTLH for Banua Anyar -> validation error
    $this->actingAs($generalMantuil)->post(route('rtlh.store'), [
        'nik' => '6371021234560099',
        'nama_lengkap' => 'Cross Wilayah',
        'id_kecamatan' => '637102',
        'id_kelurahan' => '6371020001',
        'alamat_lengkap' => 'Jl. Banua Anyar',
        'tgl_lahir' => '1985-01-01',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pendidikan' => 1003,
        'pernah_dibantu' => 0,
        'jml_kk' => 1,
        'jml_penghuni' => 2,
    ])->assertSessionHasErrors('id_kelurahan');

    // General Banua CAN view Banua Anyar RTLH (same kelurahan)
    $this->flushSession();
    $this->actingAs($generalBanua)
        ->get(route('rtlh.show', $rtlhBanua->id))
        ->assertOk();
});

test('catatan, realisasi, and nik check work with proper authorization', function () {
    $general = makeRtlhUser('General', 'gen_note', '637101', '6371010001');
    $tfl = makeRtlhUser('TFL', 'tfl_real');

    $rtlh = Rtlh::create([
        'id_user' => $general->id,
        'nik' => '6371019999880001',
        'nama_lengkap' => 'Budi Santoso',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Kelayan A',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
    ]);

    RtlhArchive2017::create([
        'nik' => '6371019999880001',
        'nama_lengkap' => 'Budi Arsip 2017',
        'id_kecamatan2' => '637101',
        'id_kelurahan2' => '6371010001',
        'alamat_lengkap' => 'Jl. Kelayan Lama',
    ]);

    $this->actingAs($general)
        ->post(route('rtlh.catatan.store', $rtlh->id), ['catatan' => 'Berkas sudah lengkap.'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(RtlhCatatan::where('id_rtlh', $rtlh->id)->count())->toBe(1);

    // General cannot set realisasi
    $this->actingAs($general)
        ->patch(route('rtlh.realisasi.update', $rtlh->id), ['stts_realisasi' => 1])
        ->assertForbidden();

    // TFL can set realisasi
    $this->flushSession();
    $this->actingAs($tfl)
        ->patch(route('rtlh.realisasi.update', $rtlh->id), ['stts_realisasi' => 1])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($rtlh->fresh()->stts_realisasi)->toBe(1);

    // NIK check detects both RTLH & Archive 2017
    $this->actingAs($tfl)
        ->getJson(route('rtlh.check-nik', '6371019999880001'))
        ->assertOk()
        ->assertJson([
            'exists_rtlh' => true,
            'exists_archive_2017' => true,
        ]);
});

test('xlsx service exports exact strings, decodes legacy template, and queued import imports rows cleanly', function () {
    Storage::fake('local');

    $admin = makeRtlhUser('Admin', 'admin_excel');

    // Verify reading actual legacy Excel template header cleanly
    $xlsxService = app(SimpleXlsxService::class);
    $templateRows = iterator_to_array($xlsxService->readRows(public_path('excel/2020_Format_Standar_Data_RTLH.xlsx')));
    expect(count($templateRows))->toBeGreaterThanOrEqual(1);
    expect(count($templateRows[0]))->toBeGreaterThanOrEqual(45);

    // Prepare 1 existing RTLH to test export AND duplicate skip in import
    $existing = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371010000000001',
        'no_kk' => '6371010000000009',
        'nama_lengkap' => '=CMD|calc',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Pekauman',
        'tgl_lahir' => '1988-03-14',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $existing->id,
        'jml_kk' => 1,
        'jml_penghuni' => 3,
        'koordinat_rumah' => '-3.32,114.58',
    ]);
    RtlhKelayakanRumah::create(['id_rtlh' => $existing->id]);

    // Test JSON export
    $this->actingAs($admin)
        ->getJson(route('rtlh.export.json'))
        ->assertOk()
        ->assertJsonPath('rtlh.0.nik', '6371010000000001');

    // Test XLSX export and read back via SimpleXlsxService
    $exportResponse = $this->actingAs($admin)->get(route('rtlh.export.excel'));
    $exportResponse->assertOk();
    $exportedFile = $exportResponse->getFile()->getPathname();
    $exportedRows = iterator_to_array($xlsxService->readRows($exportedFile));
    expect($exportedRows)->toHaveCount(2);
    expect($exportedRows[1][0])->toBe('6371010000000001');
    expect($exportedRows[1][2])->toBe("'=CMD|calc"); // formula neutralized
    expect($exportedRows[1][23])->toBe('-3.32,114.58'); // negative lat/lng preserved

    // Build 50-column XLSX import payload (1 duplicate NIK, 1 new NIK)
    $headers = array_map(static fn (int $i): string => "Col{$i}", range(0, 49));
    $makeImportRow = static function (string $nik, string $nama): array {
        $row = array_fill(0, 50, '');
        $row[0] = '6371010001';
        $row[2] = $nama;
        $row[3] = '6371011111110000';
        $row[4] = $nik;
        $row[5] = 2;
        $row[6] = 'Jl. Import Mantuil';
        $row[7] = 42;
        $row[8] = 'SLTA';
        $row[9] = 'Laki-laki';
        $row[10] = 'Buruh Harian';
        $row[17] = 'Tidak';
        $row[34] = '6X8';
        $row[35] = '6X8';
        $row[36] = 4;
        $row[43] = '114.591';
        $row[44] = '-3.331';
        $row[45] = '15/08/1982';
        $row[49] = 'SHM,Segel';

        return $row;
    };

    $tmpUpload = tempnam(sys_get_temp_dir(), 'rtlh_test_in_').'.xlsx';
    $xlsxService->writeToFile($tmpUpload, $headers, [
        $makeImportRow('6371010000000001', 'Duplikat Harus Dilewati'),
        $makeImportRow('6371015555550002', 'Warga Baru Import'),
    ]);

    $uploaded = new UploadedFile($tmpUpload, 'import_rtlh.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $importRes = $this->actingAs($admin)->post(route('rtlh.import.store'), [
        'file' => $uploaded,
    ]);
    $importRes->assertRedirect(route('rtlh.import.index'));

    $batchId = session('import_batch_id');
    expect($batchId)->not->toBeNull();

    $state = Cache::get(ImportRtlhExcelJob::cacheKey($batchId));
    expect($state['status'])->toBe('completed');
    expect($state['processed'])->toBe(2);
    expect($state['imported'])->toBe(1);
    expect($state['skipped'])->toBe(1);

    $this->actingAs($admin)
        ->getJson(route('rtlh.import.status', $batchId))
        ->assertOk()
        ->assertJsonPath('status', 'completed')
        ->assertJsonPath('imported', 1);

    $imported = Rtlh::where('nik', '6371015555550002')->firstOrFail();
    expect($imported->nama_lengkap)->toBe('Warga Baru Import');
    expect($imported->id_kecamatan)->toBe(637101);
    expect(RtlhKondisiRumah::where('id_rtlh', $imported->id)->value('koordinat_rumah'))->toBe('-3.331,114.591');
    expect(RtlhBukti::where('id_rtlh', $imported->id)->count())->toBe(2);

    Storage::disk('local')->assertMissing("imports/rtlh/{$batchId}.xlsx");
    @unlink($tmpUpload);
});

test('archive 2017 is readable by permitted roles and forbidden for general role', function () {
    $general = makeRtlhUser('General', 'gen_arch', '637101', '6371010001');
    $konsultan = makeRtlhUser('Konsultan', 'kons_arch');

    $archive = RtlhArchive2017::create([
        'nik' => '6371017777770001',
        'nama_lengkap' => 'Arsip Warga 2017',
        'id_kecamatan2' => '637101',
        'id_kelurahan2' => '6371010001',
        'alamat_lengkap' => 'Jl. Martapura Lama',
        'jenis_kelamin' => 1001,
    ]);

    $this->actingAs($general)
        ->get(route('rtlh.archive2017.index'))
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($konsultan)
        ->get(route('rtlh.archive2017.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Rtlh/Archive2017Page')
            ->where('totalArchive', 1));

    $this->actingAs($konsultan)
        ->getJson(route('rtlh.archive2017.show', $archive->id))
        ->assertOk()
        ->assertJsonPath('nik', '6371017777770001')
        ->assertJsonPath('jenis_kelamin', 'Laki-laki');
});
