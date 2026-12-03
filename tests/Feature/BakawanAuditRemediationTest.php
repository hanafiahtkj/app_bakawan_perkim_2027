<?php

namespace Tests\Feature;

use App\Models\Rtlh;
use App\Models\RtlhArchive2017;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\RtlhVerif;
use App\Models\RtlhVerifFiles;
use App\Models\SetupRtlh;
use App\Models\SetupVerifField;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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
    Village::firstOrCreate(
        ['id' => '6371020001'],
        ['district_id' => '637102', 'name' => 'BANUA ANYAR'],
    );
});

function makeAuditUser(string $role, string $username, ?string $kecamatan = null, ?string $kelurahan = null): User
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

test('dashboard aligns general scope with visibleTo, returns district breakdown, and safely filters setup_rtlh categories', function () {
    $generalMantuilA = makeAuditUser('General', 'gen_mantuil_a', '637101', '6371010001');
    $generalMantuilB = makeAuditUser('General', 'gen_mantuil_b', '637101', '6371010001');
    $admin = makeAuditUser('Admin', 'admin_dash_audit');

    $atapCategory = SetupRtlh::create([
        'parent_id' => 3,
        'name' => 'Material Atap',
        'ref' => 'material_atap',
        'status' => 1,
    ]);
    $atapSeng = SetupRtlh::create(['parent_id' => $atapCategory->id, 'name' => 'Seng', 'status' => 1]);
    $atapGenteng = SetupRtlh::create(['parent_id' => $atapCategory->id, 'name' => 'Genteng', 'status' => 1]);

    // Unsafe SQL-injection ref must be ignored from categories and rejected by filterChart
    $unsafeCategory = SetupRtlh::create([
        'parent_id' => 3,
        'name' => 'Kategori Tidak Valid',
        'ref' => '1=1; DROP TABLE rtlh;--',
        'status' => 1,
    ]);

    $rtlh1 = Rtlh::create([
        'id_user' => $generalMantuilA->id,
        'nik' => '6371010000000001',
        'nama_lengkap' => 'Warga Mantuil 1',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Mantuil 1',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => null,
    ]);
    RtlhKondisiRumah::create(['id_rtlh' => $rtlh1->id, 'jml_kk' => 1, 'jml_penghuni' => 3]);
    RtlhKelayakanRumah::create(['id_rtlh' => $rtlh1->id, 'material_atap' => $atapSeng->id]);

    $rtlh2 = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371020000000002',
        'nama_lengkap' => 'Warga Banua Anyar 2',
        'id_kecamatan' => 637102,
        'id_kelurahan' => 6371020001,
        'alamat_lengkap' => 'Jl. Banua Anyar 2',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => 1,
    ]);
    RtlhKondisiRumah::create(['id_rtlh' => $rtlh2->id, 'jml_kk' => 1, 'jml_penghuni' => 2]);
    RtlhKelayakanRumah::create(['id_rtlh' => $rtlh2->id, 'material_atap' => $atapGenteng->id]);

    // General Mantuil B sees Mantuil A's kelurahan RTLH on Dashboard (aligned with visibleTo), not Banua Anyar
    $this->actingAs($generalMantuilB)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('summary.tot_all', 1)
            ->where('summary.tot_diterima', 1)
            ->has('districtBreakdown', 5)
            ->where('setupCategories.0.id', $atapCategory->id));

    $this->actingAs($generalMantuilB)
        ->getJson(route('dashboard.filter-chart', ['id_setup' => $atapCategory->id]))
        ->assertOk()
        ->assertJson([
            'status' => true,
            'category' => 'Material Atap',
            'data' => [
                'labels' => ['Seng', 'Genteng'],
                'totals' => [1, 0],
            ],
        ]);

    // Admin sees both districts aggregated and unsafe SQL ref rejected with 422
    $this->flushSession();
    $this->actingAs($admin)
        ->getJson(route('dashboard.filter-chart', ['id_setup' => $atapCategory->id]))
        ->assertOk()
        ->assertJsonPath('data.totals', [1, 1]);

    $this->actingAs($admin)
        ->getJson(route('dashboard.filter-chart', ['id_setup' => $unsafeCategory->id]))
        ->assertStatus(422);
});

test('archive 2017 exports valid xlsx file for permitted roles and denies general role', function () {
    $general = makeAuditUser('General', 'gen_no_arch_exp', '637101', '6371010001');
    $tfl = makeAuditUser('TFL', 'tfl_arch_exp');

    RtlhArchive2017::create([
        'nik' => '6371011999000001',
        'nama_lengkap' => 'Arsip Klasik Mantuil',
        'id_kecamatan2' => '637101',
        'id_kelurahan2' => '6371010001',
        'alamat_lengkap' => 'Jl. Mantuil Lama',
    ]);

    $this->actingAs($general)->get(route('rtlh.archive2017.export'))->assertForbidden();

    $this->flushSession();
    $response = $this->actingAs($tfl)->get(route('rtlh.archive2017.export', [
        'search' => 'Arsip Klasik',
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('content-disposition'))->toContain('arsip_rtlh_2017_');

    $binary = $response->getFile()->getContent();
    expect(substr($binary, 0, 2))->toBe('PK');
});

test('rtlh house photos and verification files are served via authorized private routes and signed api urls', function () {
    Storage::fake('local');

    $generalMantuil = makeAuditUser('General', 'gen_media_mantuil', '637101', '6371010001');
    $generalBanua = makeAuditUser('General', 'gen_media_banua', '637102', '6371020001');
    $tfl = makeAuditUser('TFL', 'tfl_media');

    $rtlhA = Rtlh::create([
        'id_user' => $generalMantuil->id,
        'nik' => '6371018888000001',
        'nama_lengkap' => 'Pemilik Foto Privat',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Mantuil 88',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
    ]);

    $fotoFile = UploadedFile::fake()->image('rumah_privat.png', 400, 300);
    $fotoPath = "uploads/rtlh/{$rtlhA->id}/privat.jpg";
    Storage::disk('local')->put($fotoPath, file_get_contents($fotoFile->getRealPath()));

    $kondisiA = RtlhKondisiRumah::create([
        'id_rtlh' => $rtlhA->id,
        'jml_kk' => 1,
        'jml_penghuni' => 3,
        'foto_bangunan' => $fotoPath,
    ]);

    $rtlhB = Rtlh::create([
        'id_user' => $generalBanua->id,
        'nik' => '6371028888000002',
        'nama_lengkap' => 'Pemilik RTLH B',
        'id_kecamatan' => 637102,
        'id_kelurahan' => 6371020001,
        'alamat_lengkap' => 'Jl. Banua 88',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
    ]);

    $setupField = SetupVerifField::create([
        'id_setup' => 1,
        'name' => 'Dokumen KTP',
        'type' => 'file',
        'value' => '',
        'status' => 1,
        'sort_order' => 1,
    ]);

    $verifA = RtlhVerif::create([
        'id_rtlh' => $rtlhA->id,
        'id_user' => $tfl->id,
        'nik' => $rtlhA->nik,
        'nama_lengkap' => $rtlhA->nama_lengkap,
        'alamat_lengkap' => $rtlhA->alamat_lengkap,
        'jenis_pekerjaan' => 1,
        'stts_verif' => 1,
    ]);

    $verifPath = "uploads/rtlh/{$rtlhA->id}/verif/ktp.pdf";
    Storage::disk('local')->put($verifPath, "%PDF-1.4\n%%EOF");
    $verifFile = RtlhVerifFiles::create([
        'id_rtlh' => $rtlhA->id,
        'id_rtlh_verif' => $verifA->id,
        'type' => 'pdf',
        'id_setup' => $setupField->id,
        'files' => $verifPath,
    ]);

    // Model accessors resolve to authorized media routes instead of /storage/
    expect($kondisiA->foto_bangunan_url)->toBe(route('rtlh.media.foto', $rtlhA->id));
    expect($verifFile->file_url)->toBe(route('rtlh.media.verif', ['rtlh' => $rtlhA->id, 'file' => $verifFile->id]));

    // Guest cannot access authorized media routes
    $this->get(route('rtlh.media.foto', $rtlhA->id))->assertRedirect('/login');
    $this->get(route('rtlh.media.verif', ['rtlh' => $rtlhA->id, 'file' => $verifFile->id]))->assertRedirect('/login');

    // Cross-kelurahan user gets 403
    $this->actingAs($generalBanua)->get(route('rtlh.media.foto', $rtlhA->id))->assertForbidden();
    $this->actingAs($generalBanua)->get(route('rtlh.media.verif', ['rtlh' => $rtlhA->id, 'file' => $verifFile->id]))->assertForbidden();

    // Cross-RTLH file lookup on owned RTLH B gets 404
    $this->actingAs($generalBanua)->get(route('rtlh.media.verif', ['rtlh' => $rtlhB->id, 'file' => $verifFile->id]))->assertNotFound();

    // Owner and TFL can download/view authorized media files
    $this->flushSession();
    $this->actingAs($generalMantuil)->get(route('rtlh.media.foto', $rtlhA->id))->assertOk();
    $this->flushSession();
    $this->actingAs($tfl)->get(route('rtlh.media.verif', ['rtlh' => $rtlhA->id, 'file' => $verifFile->id]))->assertOk();

    // Signed external API photo route blocks unsigned requests and serves valid signed URLs
    $this->get(route('api.media.rtlh-foto', $rtlhA->id))->assertForbidden();
    $signedUrl = URL::temporarySignedRoute('api.media.rtlh-foto', now()->addMinutes(10), ['rtlh' => $rtlhA->id]);
    $this->get($signedUrl)->assertOk();
});

test('public registration and email password reset remain disabled per no-email product policy', function () {
    expect(config('guacpanel.registration_enabled'))->toBeFalse();
    expect(config('guacpanel.password_reset_enabled'))->toBeFalse();
});

test('login page excludes non-socialite services such as fcm and secure upload rejects missing or php urls', function () {
    config(['services.fcm.enabled' => true]);

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Auth/Login')
            ->missing('providersConfig.providers.fcm'));

    $service = app(\App\Services\Media\SecureUploadService::class);
    expect($service->resolveUrl('uploads/foto/tidak-ada.jpg'))->toBeNull();
    expect($service->resolveUrl('uploads/foto/1772616202_.php'))->toBeNull();
});

test('all registered controller routes point to existing controller classes and methods', function () {
    foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
        $action = $route->getActionName();
        if ($action === 'Closure' || ! str_contains($action, '@')) {
            continue;
        }
        [$class, $method] = explode('@', $action);
        expect(class_exists($class))->toBeTrue("Missing controller class {$class} for {$route->uri()}");
        expect(method_exists($class, $method))->toBeTrue("Missing method {$action} for {$route->uri()}");
    }
});
