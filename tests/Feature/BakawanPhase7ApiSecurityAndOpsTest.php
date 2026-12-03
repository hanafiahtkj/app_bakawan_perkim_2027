<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\Rtlh;
use App\Models\RtlhBukti;
use App\Models\RtlhCatatan;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\SetupRtlh;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionRoleSeeder::class,
        BakawanStatusSeeder::class,
        BakawanMasterSeeder::class,
    ]);

    Village::firstOrCreate(
        ['id' => '6371010001'],
        ['district_id' => '637101', 'name' => 'MANTUIL'],
    );
});

function makePhase7User(string $role, string $username): User
{
    $user = User::create([
        'name' => "User {$username}",
        'username' => $username,
        'email' => null,
        'password' => Hash::make('Password!123'),
        'password_changed_at' => now(),
    ]);
    $user->assignRole($role);

    return $user;
}

function seedPhase7RtlhDataset(User $owner): array
{
    $atapRusak = SetupRtlh::create(['parent_id' => 1, 'name' => 'Atap Seng Rusak', 'stts' => 1]);
    $wcMilik = SetupRtlh::create(['parent_id' => 1, 'name' => 'Milik Sendiri', 'stts' => 1]);
    $buktiShm = SetupRtlh::create(['parent_id' => 1, 'name' => 'SHM', 'stts' => 1]);
    $buktiSk = SetupRtlh::create(['parent_id' => 1, 'name' => 'SK Tanah', 'stts' => 1]);

    // 1. RTLH terverifikasi (belum terealisasi) -> masuk geojson/rtlh & rtlh/list
    $verified = Rtlh::create([
        'id_user' => $owner->id,
        'nik' => '6371011234560011',
        'no_kk' => '6371011234569911',
        'nama_lengkap' => 'Ahmad Terverifikasi',
        'tgl_lahir' => '1985-04-12',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Mantuil No. 11',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => null,
    ]);
    Storage::fake('local');
    Storage::disk('local')->put('uploads/rtlh/rumah-11.jpg', 'img');
    Storage::disk('local')->put('uploads/rtlh/rumah-22.jpg', 'img');

    RtlhKondisiRumah::create([
        'id_rtlh' => $verified->id,
        'jml_kk' => 1,
        'jml_penghuni' => 4,
        'panjang' => 6,
        'lebar' => 5,
        'foto_bangunan' => 'uploads/rtlh/rumah-11.jpg',
        'koordinat_rumah' => '-3.329100, 114.590200',
    ]);
    RtlhKelayakanRumah::create([
        'id_rtlh' => $verified->id,
        'kondisi_atap' => $atapRusak->id,
        'stts_wc' => $wcMilik->id,
        'panjang' => 6,
        'lebar' => 5,
    ]);
    RtlhBukti::create(['id_rtlh' => $verified->id, 'id_setup_bukti' => $buktiShm->id]);
    RtlhBukti::create(['id_rtlh' => $verified->id, 'id_setup_bukti' => $buktiSk->id]);
    RtlhCatatan::create([
        'id_rtlh' => $verified->id,
        'id_user' => $owner->id,
        'catatan' => 'Layak diprioritaskan.',
    ]);

    // 2. RTLH penerima bantuan (terealisasi) -> masuk geojson/penerima-bantuan & rtlh/realisasi
    $realized = Rtlh::create([
        'id_user' => $owner->id,
        'nik' => '6371011234560022',
        'no_kk' => '6371011234569922',
        'nama_lengkap' => 'Siti Penerima Bantuan',
        'tgl_lahir' => '1980-08-20',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Kelayan Selatan No. 22',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => 1,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $realized->id,
        'jml_kk' => 1,
        'jml_penghuni' => 3,
        'panjang' => 7,
        'lebar' => 4,
        'foto_bangunan' => 'uploads/rtlh/rumah-22.jpg',
        'koordinat_rumah' => '-3.331500, 114.592100',
    ]);
    RtlhKelayakanRumah::create([
        'id_rtlh' => $realized->id,
        'kondisi_atap' => $atapRusak->id,
        'stts_wc' => $wcMilik->id,
        'panjang' => 7,
        'lebar' => 4,
    ]);

    // 3. RTLH menunggu verifikasi (stts_verif = null) -> hanya terhitung di status-summary
    $pending = Rtlh::create([
        'id_user' => $owner->id,
        'nik' => '6371011234560033',
        'nama_lengkap' => 'Budi Menunggu',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Basirih No. 33',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => null,
        'stts_realisasi' => null,
    ]);
    RtlhKondisiRumah::create([
        'id_rtlh' => $pending->id,
        'jml_kk' => 1,
        'jml_penghuni' => 2,
        'panjang' => 5,
        'lebar' => 4,
    ]);
    RtlhKelayakanRumah::create(['id_rtlh' => $pending->id]);

    return compact('verified', 'realized', 'pending');
}

test('unauthenticated or invalid bearer tokens are rejected with 401 on all 7 api endpoints', function () {
    $endpoints = [
        '/api/geojson/rtlh',
        '/api/geojson/penerima-bantuan',
        '/api/rtlhRealisasi',
        '/api/rtlh/status-summary',
        '/api/rtlh/list',
        '/api/rtlh/realisasi',
        '/api/recent-activity',
    ];

    foreach ($endpoints as $endpoint) {
        $this->getJson($endpoint)->assertUnauthorized();
        $this->withToken('invalid-static-token')->getJson($endpoint)->assertUnauthorized();
    }
});

test('sanctum scoped tokens enforce scope boundaries and return backward-compatible payloads', function () {
    $admin = makePhase7User('Admin', 'admin_api_scope');
    $dataset = seedPhase7RtlhDataset($admin);

    PushNotification::create(['id_user' => $admin->id, 'title' => 'Verifikasi Baru', 'body' => 'Data masuk A']);
    PushNotification::create(['id_user' => $admin->id, 'title' => 'Verifikasi Baru', 'body' => 'Data masuk A']);
    PushNotification::create(['id_user' => $admin->id, 'title' => 'Realisasi Selesai', 'body' => 'Bantuan cair']);

    $gisToken = $admin->createToken('GIS Client', ['gis:read'])->plainTextToken;
    $rtlhToken = $admin->createToken('RTLH Client', ['rtlh:read'])->plainTextToken;
    $expiredToken = $admin->createToken('Expired Client', ['gis:read'], now()->subMinute())->plainTextToken;

    // Expired Sanctum token ditolak 401
    $this->withToken($expiredToken)->getJson('/api/geojson/rtlh')->assertUnauthorized();

    // GIS scope berhasil di 3 endpoint GIS, ditolak 403 di endpoint RTLH
    $gisRes = $this->withToken($gisToken)->getJson('/api/geojson/rtlh');
    $gisRes->assertOk()
        ->assertHeader('X-Auth-Mode', 'sanctum')
        ->assertJsonPath('type', 'FeatureCollection')
        ->assertJsonCount(1, 'features')
        ->assertJsonPath('features.0.properties.nama_lengkap', 'Ahmad Terverifikasi')
        ->assertJsonPath('features.0.properties.luas_rumah', 30)
        ->assertJsonPath('features.0.properties.kondisi_atap', 'Atap Seng Rusak')
        ->assertJsonPath('features.0.geometry.type', 'Point');

    $coords = $gisRes->json('features.0.geometry.coordinates');
    expect($coords[0])->toBe(114.5902);
    expect($coords[1])->toBe(-3.3291);
    expect($gisRes->json('features.0.properties.foto_bangunan'))->toStartWith('http');

    $this->withToken($gisToken)->getJson('/api/geojson/penerima-bantuan')
        ->assertOk()
        ->assertJsonCount(1, 'features')
        ->assertJsonPath('features.0.properties.nama_lengkap', 'Siti Penerima Bantuan');

    $this->withToken($gisToken)->getJson('/api/rtlhRealisasi')
        ->assertOk()
        ->assertJsonFragment(['total' => 1]);

    $this->withToken($gisToken)->getJson('/api/rtlh/status-summary')->assertForbidden();
    $this->withToken($gisToken)->getJson('/api/rtlh/list')->assertForbidden();
    $this->withToken($gisToken)->getJson('/api/recent-activity')->assertForbidden();

    // RTLH scope berhasil di 4 endpoint RTLH, ditolak 403 di endpoint GIS
    $this->withToken($rtlhToken)->getJson('/api/geojson/rtlh')->assertForbidden();

    $this->withToken($rtlhToken)->getJson('/api/rtlh/status-summary')
        ->assertOk()
        ->assertHeader('X-Auth-Mode', 'sanctum')
        ->assertExactJson([
            'tot_all' => 3,
            'tot_menunggu' => 1,
            'tot_diterima' => 2,
            'tot_ditolak' => 0,
            'tot_perbaikan' => 0,
            'tot_realisasi' => 1,
        ]);

    $listRes = $this->withToken($rtlhToken)->getJson('/api/rtlh/list?per_page=5');
    $listRes->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $dataset['verified']->id)
        ->assertJsonPath('data.0.tgl_lahir', '12-04-1985')
        ->assertJsonPath('data.0.kelurahan', 'MANTUIL')
        ->assertJsonPath('data.0.bukti_kepemilikan', 'SHM,SK Tanah')
        ->assertJsonCount(1, 'data.0.catatan');

    $this->withToken($rtlhToken)->getJson('/api/rtlh/realisasi?per_page=5')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $dataset['realized']->id);

    $this->withToken($rtlhToken)->getJson('/api/recent-activity?limit=1')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.title', 'Realisasi Selesai');
});

test('legacy env transition tokens work with deprecation header when enabled and fail when disabled', function () {
    $admin = makePhase7User('Admin', 'admin_legacy_tok');
    seedPhase7RtlhDataset($admin);

    config([
        'bakawan.api.allow_legacy_tokens' => true,
        'bakawan.api.legacy_gis_token' => 'legacy-gis-secret-token',
        'bakawan.api.legacy_rtlh_token' => 'legacy-rtlh-secret-token',
    ]);

    $this->withToken('legacy-gis-secret-token')
        ->getJson('/api/geojson/rtlh')
        ->assertOk()
        ->assertHeader('Deprecation', 'true')
        ->assertHeader('X-Auth-Mode', 'legacy-transition');

    $this->withToken('legacy-rtlh-secret-token')
        ->getJson('/api/rtlh/status-summary')
        ->assertOk()
        ->assertHeader('Deprecation', 'true')
        ->assertHeader('X-Auth-Mode', 'legacy-transition');

    // Cross-scope tetap ditolak (401 karena token tidak cocok scope target)
    $this->withToken('legacy-gis-secret-token')
        ->getJson('/api/rtlh/status-summary')
        ->assertUnauthorized();

    // Nonaktifkan transisi legacy -> seluruh legacy token harus 401
    config(['bakawan.api.allow_legacy_tokens' => false]);

    $this->withToken('legacy-gis-secret-token')->getJson('/api/geojson/rtlh')->assertUnauthorized();
    $this->withToken('legacy-rtlh-secret-token')->getJson('/api/rtlh/status-summary')->assertUnauthorized();
});

test('admin can manage scoped api tokens via ui with rbac enforcement', function () {
    $general = makePhase7User('General', 'gen_no_tokens');
    $admin = makePhase7User('Admin', 'admin_tokens_mgr');

    $this->actingAs($general)->get(route('admin.api-tokens.index'))->assertForbidden();
    $this->actingAs($general)->post(route('admin.api-tokens.store'), [
        'name' => 'Unauthorized',
        'abilities' => ['gis:read'],
    ])->assertForbidden();

    $this->flushSession();

    $this->actingAs($admin)->get(route('admin.api-tokens.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Security/ApiTokensPage')
            ->has('endpoints', 7));

    $storeResponse = $this->actingAs($admin)->post(route('admin.api-tokens.store'), [
        'name' => 'Portal GIS External',
        'abilities' => ['gis:read'],
        'expires_in_days' => 30,
    ]);

    $storeResponse->assertRedirect(route('admin.api-tokens.index'));
    $createdSession = session('api_token_created');
    expect($createdSession['token'])->toBeString()->not->toBeEmpty();

    $tokenRecord = PersonalAccessToken::query()->where('name', 'Portal GIS External')->firstOrFail();

    // Token baru langsung bisa mengakses endpoint sesuai scope
    $this->withToken($createdSession['token'])
        ->getJson('/api/geojson/rtlh')
        ->assertOk();

    // Cabut token lalu pastikan langsung ditolak 401
    $this->actingAs($admin)
        ->delete(route('admin.api-tokens.destroy', $tokenRecord->id))
        ->assertRedirect(route('admin.api-tokens.index'));

    expect(PersonalAccessToken::find($tokenRecord->id))->toBeNull();

    $this->withToken($createdSession['token'])
        ->getJson('/api/geojson/rtlh')
        ->assertUnauthorized();
});

test('security headers, csp policy, and email-notification deactivation flags are enforced', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("default-src 'self'");

    expect($response->headers->get('Permissions-Policy'))->toContain('geolocation=(self)');

    foreach (config('backup.notifications.notifications') as $channels) {
        expect($channels)->not->toContain('mail');
    }

    expect(config('health.notifications.enabled'))->toBeFalse();
    expect(config('exceptions.emailExceptionEnabled'))->toBeFalse();
});

test('admin can run spatie health checks and download backups from local disk while non-admin is forbidden', function () {
    Storage::fake('local');

    $general = makePhase7User('General', 'gen_no_ops');
    $admin = makePhase7User('Admin', 'admin_ops_mgr');

    $this->actingAs($general)->get(route('admin.health.index'))->assertForbidden();
    $this->actingAs($general)->get(route('admin.backup.index'))->assertForbidden();
    $this->actingAs($general)->post(route('admin.backup.create'))->assertForbidden();

    $this->flushSession();

    // Spatie Health refresh + view
    $this->actingAs($admin)->post(route('admin.health.refresh'))->assertRedirect();
    $this->actingAs($admin)->get(route('admin.health.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Monitoring/IndexPage')
            ->has('healthChecks.results'));

    // Backup listing + download dari disk local
    $backupName = config('backup.backup.name');
    $backupPath = "{$backupName}/bakawan-test-archive.zip";
    Storage::disk('local')->put($backupPath, 'PK-DUMMY-ZIP-CONTENT');

    $this->actingAs($admin)->get(route('admin.backup.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/IndexBackupPage')
            ->where('backupInfo.0.count', 1));

    $downloadResponse = $this->actingAs($admin)
        ->get(route('admin.backup.download', ['path' => base64_encode($backupPath)]));

    $downloadResponse->assertOk();
    expect($downloadResponse->headers->get('content-disposition'))->toContain('bakawan-test-archive.zip');
});
