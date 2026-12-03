<?php

namespace Tests\Feature;

use App\Models\BantaranSungai;
use App\Models\KawasanKumuh;
use App\Models\Rtlh;
use App\Models\RtlhKondisiRumah;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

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
});

function makeGisUser(string $role, string $username, ?string $kecamatan = null, ?string $kelurahan = null): User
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

test('rbac enforces webgis and pemukiman permissions', function () {
    $basicUser = makeGisUser('user', 'basic_no_gis');
    $general = makeGisUser('General', 'gen_has_gis', '637101', '6371010001');
    $admin = makeGisUser('Admin', 'admin_gis_all');

    $this->actingAs($basicUser)->get(route('webgis.index'))->assertForbidden();
    $this->actingAs($basicUser)->get(route('webgis.map.rtlh'))->assertForbidden();
    $this->actingAs($basicUser)->get(route('admin.pemukiman.kawasan-kumuh.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($general)->get(route('webgis.index'))->assertOk();
    $this->actingAs($general)->get(route('admin.pemukiman.kawasan-kumuh.index'))->assertForbidden();
    $this->actingAs($general)->get(route('admin.pemukiman.bantaran-sungai.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($admin)->get(route('admin.pemukiman.kawasan-kumuh.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.pemukiman.bantaran-sungai.index'))->assertOk();
});

test('webgis returns role-scoped valid geojson markers without raw html popups and skips malformed coordinates', function () {
    $generalMantuil = makeGisUser('General', 'gen_mantuil_gis', '637101', '6371010001');
    $admin = makeGisUser('Admin', 'admin_gis_points');

    // Verified RTLH waiting realization in Mantuil with valid coord
    $rtlhMantuil = Rtlh::create([
        'id_user' => $generalMantuil->id,
        'nik' => '6371011000000001',
        'nama_lengkap' => '<b>Warga Mantuil</b>',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Mantuil',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => null,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $rtlhMantuil->id,
        'jml_kk' => 1,
        'jml_penghuni' => 3,
        'koordinat_rumah' => '-3.3412,114.5901',
    ]);

    // Realized RTLH in Banua Anyar with valid coord
    $rtlhBanua = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371022000000002',
        'nama_lengkap' => 'Warga Banua Realisasi',
        'id_kecamatan' => 637102,
        'id_kelurahan' => 6371020001,
        'alamat_lengkap' => 'Jl. Banua Anyar',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => 1,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $rtlhBanua->id,
        'jml_kk' => 1,
        'jml_penghuni' => 4,
        'koordinat_rumah' => '-3.3105,114.6112',
    ]);

    // Malformed coordinate must be skipped cleanly
    $rtlhBadCoord = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371023000000003',
        'nama_lengkap' => 'Bad Coord',
        'id_kecamatan' => 637102,
        'id_kelurahan' => 6371020001,
        'alamat_lengkap' => 'Jl. Rusak',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => null,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $rtlhBadCoord->id,
        'jml_kk' => 1,
        'jml_penghuni' => 2,
        'koordinat_rumah' => 'not-a-coord,invalid',
    ]);

    // Admin sees Mantuil in map.rtlh (skips bad coord), and Banua in map.realisasi
    $resRtlh = $this->actingAs($admin)->getJson(route('webgis.map.rtlh'))->assertOk();
    $resRtlh->assertJsonCount(1, 'data.features');
    $resRtlh->assertJsonPath('data.features.0.geometry.coordinates', [114.5901, -3.3412]);
    expect($resRtlh->json('data.features.0.properties'))->not->toHaveKey('map_popup_content');

    $this->actingAs($admin)
        ->getJson(route('webgis.map.realisasi'))
        ->assertOk()
        ->assertJsonCount(1, 'data.features')
        ->assertJsonPath('data.features.0.properties.nik', '6371022000000002');

    // General Mantuil does NOT see Banua Anyar realized marker
    $this->flushSession();
    $this->actingAs($generalMantuil)
        ->getJson(route('webgis.map.realisasi'))
        ->assertOk()
        ->assertJsonCount(0, 'data.features');
});

test('geojson layer endpoint strictly validates allowlist and serves all four banjarmasin layers', function () {
    $admin = makeGisUser('Admin', 'admin_geojson');

    foreach (['kecamatan', 'kelurahan', 'kumuh', 'kumuh-2022'] as $layer) {
        $this->actingAs($admin)
            ->get(route('webgis.geojson', $layer))
            ->assertOk();
    }

    $this->actingAs($admin)->get(route('webgis.geojson', 'unknown-layer'))->assertNotFound();
    $this->actingAs($admin)->get('/webgis/geojson/..%2F.env')->assertNotFound();
});

test('admin can manage kawasan kumuh and bantaran sungai with validation and auditing', function () {
    config(['audit.console' => true]);

    $admin = makeGisUser('Admin', 'admin_pemukiman');

    // Kawasan Kumuh CRUD
    $this->actingAs($admin)
        ->post(route('admin.pemukiman.kawasan-kumuh.store'), [
            'id_kecamatan' => '637101',
            'id_kelurahan' => '6371020001', // mismatch district!
            'jml_rumah' => 45,
            'jml_kk' => 60,
        ])
        ->assertSessionHasErrors('id_kelurahan');

    $this->actingAs($admin)
        ->post(route('admin.pemukiman.kawasan-kumuh.store'), [
            'id_kecamatan' => '637101',
            'id_kelurahan' => '6371010001',
            'jml_rumah' => 45,
            'jml_kk' => 60,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $kumuh = KawasanKumuh::firstOrFail();
    expect($kumuh->jml_rumah)->toBe(45);

    $this->actingAs($admin)
        ->put(route('admin.pemukiman.kawasan-kumuh.update', $kumuh->id), [
            'id_kecamatan' => '637102',
            'id_kelurahan' => '6371020001',
            'jml_rumah' => 52,
            'jml_kk' => 70,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($kumuh->fresh()->jml_rumah)->toBe(52);

    $this->assertDatabaseHas('audits', [
        'auditable_type' => KawasanKumuh::class,
        'auditable_id' => $kumuh->id,
        'event' => 'updated',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.pemukiman.kawasan-kumuh.destroy', $kumuh->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(KawasanKumuh::count())->toBe(0);

    // Bantaran Sungai CRUD
    $this->actingAs($admin)
        ->post(route('admin.pemukiman.bantaran-sungai.store'), [
            'id_kecamatan' => '637101',
            'id_kelurahan' => '6371010001',
            'jenis' => 'Sungai Martapura',
            'jenis_penanganan' => 'Normalisasi & Bedah Rumah',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $bantaran = BantaranSungai::firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.pemukiman.bantaran-sungai.update', $bantaran->id), [
            'id_kecamatan' => '637101',
            'id_kelurahan' => '6371010001',
            'jenis' => 'Sungai Kelayan',
            'jenis_penanganan' => 'Relokasi Bertahap',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($bantaran->fresh()->jenis)->toBe('Sungai Kelayan');

    $this->actingAs($admin)
        ->delete(route('admin.pemukiman.bantaran-sungai.destroy', $bantaran->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(BantaranSungai::count())->toBe(0);
});
