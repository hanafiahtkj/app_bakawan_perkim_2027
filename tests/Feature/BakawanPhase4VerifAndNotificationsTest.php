<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\PushNotification;
use App\Models\Rtlh;
use App\Models\RtlhBukti;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\RtlhVerif;
use App\Models\RtlhVerifFiles;
use App\Models\SetupVerifField;
use App\Models\SetupVerifFieldValue;
use App\Models\User;
use App\Models\Village;
use App\Services\Notifications\FcmV1Service;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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

    $now = now();
    DB::table('setup_rtlh')->insert([
        ['id' => 4, 'parent_id' => 1, 'name' => 'Jenis Kelamin', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 5, 'parent_id' => 1, 'name' => 'Jenis Pekerjaan', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 6, 'parent_id' => 1, 'name' => 'Penghasilan', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1001, 'parent_id' => 4, 'name' => 'Laki-laki', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1002, 'parent_id' => 5, 'name' => 'Buruh Harian', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ['id' => 1006, 'parent_id' => 6, 'name' => 'Dibawah UMK', 'status' => 1, 'created_at' => $now, 'updated_at' => $now],
    ]);

    $this->uploadFieldPhoto = SetupVerifField::create([
        'id_setup' => 1,
        'name' => 'Foto Tampak Depan',
        'type' => 'file',
        'value' => '',
        'status' => 1,
        'sort_order' => 1,
    ]);

    $this->uploadFieldPdf = SetupVerifField::create([
        'id_setup' => 1,
        'name' => 'Dokumen Sertifikat',
        'type' => 'file',
        'value' => '',
        'status' => 1,
        'sort_order' => 2,
    ]);

    $this->radioField = SetupVerifField::create([
        'id_setup' => 2,
        'name' => 'Sudah Berkeluarga',
        'type' => 'radio',
        'value' => '',
        'status' => 1,
        'sort_order' => 1,
    ]);

    $this->optYa = SetupVerifFieldValue::create([
        'setup_verif_field_id' => $this->radioField->id,
        'name' => 'Ya',
        'sort_order' => 1,
    ]);

    $this->optTidak = SetupVerifFieldValue::create([
        'setup_verif_field_id' => $this->radioField->id,
        'name' => 'Tidak',
        'sort_order' => 2,
    ]);
});

function makeVerifUser(string $role, string $username, ?string $kecamatan = null, ?string $kelurahan = null): User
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

function makeSampleRtlh(User $owner, string $nik = '6371011234560001'): Rtlh
{
    $rtlh = Rtlh::create([
        'id_user' => $owner->id,
        'nik' => $nik,
        'nama_lengkap' => 'Pemohon Uji Verif',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Mantuil No 10',
        'jenis_kelamin' => 1001,
        'jenis_pekerjaan' => 1002,
        'jml_penghasilan' => 1006,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
    ]);

    RtlhKondisiRumah::create([
        'id_rtlh' => $rtlh->id,
        'jml_kk' => 1,
        'jml_penghuni' => 4,
    ]);

    RtlhKelayakanRumah::create([
        'id_rtlh' => $rtlh->id,
    ]);

    RtlhBukti::create([
        'id_rtlh' => $rtlh->id,
        'id_setup_bukti' => 1,
    ]);

    return $rtlh;
}

test('rbac enforces verification and admin fcm broadcast permissions', function () {
    $general = makeVerifUser('General', 'gen_rbac_v', '637101', '6371010001');
    $konsultan = makeVerifUser('Konsultan', 'kons_rbac_v');
    $tfl = makeVerifUser('TFL', 'tfl_rbac_v');
    $admin = makeVerifUser('Admin', 'admin_rbac_v');

    $rtlh = makeSampleRtlh($general);

    $this->actingAs($general)->get(route('rtlh.verif.show', $rtlh->id))->assertForbidden();
    $this->actingAs($general)->get(route('admin.fcm.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($konsultan)->get(route('rtlh.verif.show', $rtlh->id))->assertForbidden();

    $this->flushSession();
    $this->actingAs($tfl)->get(route('rtlh.verif.show', $rtlh->id))->assertOk();
    $this->actingAs($tfl)->get(route('admin.fcm.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($admin)->get(route('admin.fcm.index'))->assertOk();
});

test('tfl can verify rtlh with custom_field json, valid image & pdf evidence, reject spoofed pdf, notify users, and cancel', function () {
    Storage::fake('local');

    $general = makeVerifUser('General', 'gen_owner_v', '637101', '6371010001');
    $tfl = makeVerifUser('TFL', 'tfl_verifier');
    $admin = makeVerifUser('Admin', 'admin_observer');

    $rtlh = makeSampleRtlh($general, '6371014444550001');

    // Spoofed PDF header must fail validation
    $spoofedPdf = UploadedFile::fake()->createWithContent(
        'spoof.pdf',
        '<html><script>alert(1)</script></html>',
        'application/pdf',
    );

    $this->actingAs($tfl)
        ->post(route('rtlh.verif.store', $rtlh->id), [
            'nama_lengkap' => 'Pemohon Uji Verif',
            'alamat_lengkap' => 'Jl. Mantuil No 10',
            'jenis_pekerjaan' => 1002,
            'jml_penghasilan' => 1006,
            'stts_verif' => 1,
            'uploads' => [
                $this->uploadFieldPdf->id => $spoofedPdf,
            ],
        ])
        ->assertSessionHasErrors("uploads.{$this->uploadFieldPdf->id}");

    // Valid photo + valid %PDF- evidence upload
    $validPhoto = UploadedFile::fake()->image('depan.png', 1000, 800);
    $validPdf = UploadedFile::fake()->createWithContent(
        'sertifikat.pdf',
        "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF",
        'application/pdf',
    );

    $this->actingAs($tfl)
        ->post(route('rtlh.verif.store', $rtlh->id), [
            'nama_lengkap' => 'Pemohon Uji Terverifikasi',
            'alamat_lengkap' => 'Jl. Mantuil Baru No 10',
            'jenis_pekerjaan' => 1002,
            'jml_penghasilan' => 1006,
            'koordinat_rumah' => '-3.3186,114.5944',
            'stts_verif' => 1,
            'catatan' => 'Layak dibantu tahun anggaran berjalan.',
            'custom_field' => [
                (string) $this->radioField->id => (string) $this->optYa->id,
            ],
            'uploads' => [
                $this->uploadFieldPhoto->id => $validPhoto,
                $this->uploadFieldPdf->id => $validPdf,
            ],
        ])
        ->assertRedirect(route('rtlh.show', $rtlh->id))
        ->assertSessionHas('success');

    $rtlh->refresh();
    expect($rtlh->stts_verif)->toBe(1);
    expect($rtlh->nama_lengkap)->toBe('Pemohon Uji Terverifikasi');

    $verif = RtlhVerif::where('id_rtlh', $rtlh->id)->firstOrFail();
    expect($verif->custom_field)->toBe([
        (string) $this->radioField->id => (string) $this->optYa->id,
    ]);

    $photoRecord = RtlhVerifFiles::where('id_rtlh', $rtlh->id)
        ->where('id_setup', $this->uploadFieldPhoto->id)
        ->firstOrFail();
    $pdfRecord = RtlhVerifFiles::where('id_rtlh', $rtlh->id)
        ->where('id_setup', $this->uploadFieldPdf->id)
        ->firstOrFail();

    expect($photoRecord->files)->toEndWith('.jpg');
    expect($pdfRecord->files)->toEndWith('.pdf');
    expect($pdfRecord->is_pdf)->toBeTrue();
    Storage::disk('local')->assertExists($photoRecord->files);
    Storage::disk('local')->assertExists($pdfRecord->files);

    // Owner and Admin both received notifications in push_notifications and app_notifications
    expect(PushNotification::where('id_user', $general->id)->count())->toBe(1);
    expect(PushNotification::where('id_user', $admin->id)->count())->toBe(1);
    expect(AppNotification::where('user_id', $general->id)->count())->toBe(1);

    // Re-verifying only replacing photo keeps untouched PDF evidence intact
    $replacementPhoto = UploadedFile::fake()->image('depan_v2.png', 900, 700);
    $oldPhotoPath = $photoRecord->files;

    $this->actingAs($tfl)
        ->post(route('rtlh.verif.store', $rtlh->id), [
            'nama_lengkap' => 'Pemohon Uji Terverifikasi',
            'alamat_lengkap' => 'Jl. Mantuil Baru No 10',
            'jenis_pekerjaan' => 1002,
            'stts_verif' => 3,
            'catatan' => 'Mohon perjelas foto KTP.',
            'custom_field' => [
                (string) $this->radioField->id => (string) $this->optTidak->id,
            ],
            'uploads' => [
                $this->uploadFieldPhoto->id => $replacementPhoto,
            ],
        ])
        ->assertRedirect(route('rtlh.show', $rtlh->id));

    Storage::disk('local')->assertMissing($oldPhotoPath);
    Storage::disk('local')->assertExists($pdfRecord->fresh()->files);
    expect(RtlhVerifFiles::where('id_rtlh', $rtlh->id)->count())->toBe(2);

    // Cancel verification resets status & deletes verification files
    $this->actingAs($tfl)
        ->delete(route('rtlh.verif.cancel', $rtlh->id))
        ->assertRedirect(route('rtlh.show', $rtlh->id))
        ->assertSessionHas('success');

    expect($rtlh->fresh()->stts_verif)->toBeNull();
    expect(RtlhVerif::where('id_rtlh', $rtlh->id)->count())->toBe(0);
    expect(RtlhVerifFiles::where('id_rtlh', $rtlh->id)->count())->toBe(0);
    Storage::disk('local')->assertMissing($pdfRecord->files);
});

test('fcm token registration deduplicates across users and recent notifications endpoint works', function () {
    $userA = makeVerifUser('General', 'device_user_a');
    $userB = makeVerifUser('TFL', 'device_user_b');

    $sharedToken = str_repeat('fcm_device_token_', 4);

    $this->actingAs($userA)
        ->postJson(route('fcm.token.store'), ['token' => $sharedToken])
        ->assertOk()
        ->assertJson(['status' => true, 'token' => $sharedToken]);

    expect($userA->fresh()->fcm_token)->toBe($sharedToken);

    $this->flushSession();
    $this->actingAs($userB)
        ->postJson(route('fcm.token.store'), ['token' => $sharedToken])
        ->assertOk();

    expect($userA->fresh()->fcm_token)->toBeNull();
    expect($userB->fresh()->fcm_token)->toBe($sharedToken);

    PushNotification::create([
        'id_user' => $userB->id,
        'title' => 'Info Lapangan',
        'body' => 'Cek usulan baru.',
    ]);

    $this->actingAs($userB)
        ->getJson(route('fcm.notifications.recent'))
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Info Lapangan');
});

test('fcm http v1 service signs oauth jwt, sends notifications, and clears unregistered tokens', function () {
    $rsaKey = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    $privateKeyPem = '';
    openssl_pkey_export($rsaKey, $privateKeyPem);

    $credentials = [
        'type' => 'service_account',
        'project_id' => 'bakawan-test-2027',
        'client_email' => 'firebase-adminsdk@bakawan-test-2027.iam.gserviceaccount.com',
        'private_key' => $privateKeyPem,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ];

    config([
        'services.fcm.enabled' => true,
        'services.fcm.project_id' => 'bakawan-test-2027',
        'services.fcm.credentials_json' => json_encode($credentials),
    ]);

    $validUser = makeVerifUser('TFL', 'tfl_valid_fcm');
    $staleUser = makeVerifUser('General', 'gen_stale_fcm');

    $validToken = 'valid-token-1234567890';
    $staleToken = 'stale-token-9876543210';

    $validUser->update(['fcm_token' => $validToken]);
    $staleUser->update(['fcm_token' => $staleToken]);

    Http::fake(function ($request) use ($staleToken) {
        if ($request->url() === 'https://oauth2.googleapis.com/token') {
            return Http::response([
                'access_token' => 'ya29.mock-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200);
        }

        if ($request->url() === 'https://fcm.googleapis.com/v1/projects/bakawan-test-2027/messages:send') {
            $token = $request->data()['message']['token'] ?? '';
            if ($token === $staleToken) {
                return Http::response([
                    'error' => ['status' => 'NOT_FOUND', 'message' => 'UNREGISTERED'],
                ], 404);
            }

            return Http::response(['name' => 'projects/bakawan-test-2027/messages/1'], 200);
        }

        return Http::response([], 500);
    });

    $service = app(FcmV1Service::class);
    expect($service->isConfigured())->toBeTrue();

    $result = $service->sendToTokens(
        [$validToken, $staleToken],
        'VERIFIKASI RTLH',
        'Status diperbarui.',
        ['rtlh_id' => 99],
    );

    expect($result)->toBe(['sent' => 1, 'failed' => 1, 'skipped' => 0]);
    expect($validUser->fresh()->fcm_token)->toBe($validToken);
    expect($staleUser->fresh()->fcm_token)->toBeNull();
});

test('admin can broadcast notification to targeted role', function () {
    $admin = makeVerifUser('Admin', 'admin_broadcaster');
    $tfl = makeVerifUser('TFL', 'tfl_receiver');
    $general = makeVerifUser('General', 'gen_non_receiver');

    $this->actingAs($admin)
        ->post(route('admin.fcm.send'), [
            'target' => 'TFL',
            'title' => 'Rapat Koordinasi TFL',
            'body' => 'Hari Senin pukul 09.00 WITA di Aula PERKIM.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(PushNotification::where('id_user', $tfl->id)->where('title', 'Rapat Koordinasi TFL')->count())->toBe(1);
    expect(AppNotification::where('user_id', $tfl->id)->where('title', 'Rapat Koordinasi TFL')->count())->toBe(1);
    expect(PushNotification::where('id_user', $general->id)->count())->toBe(0);
});
