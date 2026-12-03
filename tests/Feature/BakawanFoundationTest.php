<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Province;
use App\Models\Rtlh;
use App\Models\RtlhArchive2017;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionRoleSeeder::class,
        BakawanStatusSeeder::class,
    ]);
});

test('users use bigint auto-increment primary keys and support nullable email', function () {
    $user = User::create([
        'name' => 'Petugas Kelurahan Legacy',
        'username' => 'kelurahan_01',
        'email' => null,
        'password' => bcrypt('secret123'),
        'password_changed_at' => now(),
    ]);

    $user->assignRole('General');

    expect($user->id)->toBeInt()
        ->and($user->user_slug)->not->toBeEmpty()
        ->and($user->hasRole('General'))->toBeTrue()
        ->and($user->can('create-rtlh'))->toBeTrue()
        ->and($user->can('verify-rtlh'))->toBeFalse();
});

test('bakawan legacy upgrade command backfills user_slug and normalizes empty emails', function () {
    $id = DB::table('users')->insertGetId([
        'name' => 'Legacy TFL User',
        'username' => 'tfl_legacy',
        'email' => '',
        'password' => bcrypt('password'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('bakawan:upgrade-legacy-data')->assertExitCode(0);

    $upgraded = DB::table('users')->where('id', $id)->first();
    expect($upgraded->email)->toBeNull()
        ->and($upgraded->user_slug)->not->toBeNull()
        ->and($upgraded->locale)->toBe('id');
});

test('bakawan verify-migration command passes on seeded schema', function () {
    $this->artisan('bakawan:verify-migration')->assertExitCode(0);
});

test('rtlh and archive 2017 models resolve domain and wilayah relationships', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin');

    Province::create(['id' => '63', 'name' => 'KALIMANTAN SELATAN']);
    DB::table('indonesia_cities')->insert(['id' => '6371', 'province_id' => '63', 'name' => 'KOTA BANJARMASIN']);
    District::create(['id' => '6371010', 'city_id' => '6371', 'name' => 'BANJARMASIN BARAT']);
    Village::create(['id' => '6371010001', 'district_id' => '6371010', 'name' => 'TELUK TIRAM']);

    $rtlh = Rtlh::create([
        'id_user' => $user->id,
        'nik' => '6371010101900001',
        'no_kk' => '6371010101900002',
        'nama_lengkap' => 'Warga Contoh',
        'id_kecamatan' => 6371010,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Teluk Tiram Darat',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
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

    RtlhArchive2017::create([
        'nik' => '6371010101800099',
        'nama_lengkap' => 'Arsip 2017',
        'id_kecamatan2' => '6371010',
        'id_kelurahan2' => '6371010001',
    ]);

    $loaded = Rtlh::with(['user', 'kecamatan', 'kelurahan', 'kondisiRumah', 'kelayakanRumah'])->find($rtlh->id);
    $archive = RtlhArchive2017::with(['kecamatan', 'kelurahan'])->first();

    expect($loaded->kecamatan?->name)->toBe('BANJARMASIN BARAT')
        ->and($loaded->kelurahan?->name)->toBe('TELUK TIRAM')
        ->and($loaded->kondisiRumah?->jml_penghuni)->toBe(4)
        ->and($loaded->kelayakanRumah)->not->toBeNull()
        ->and($archive?->kecamatan?->name)->toBe('BANJARMASIN BARAT')
        ->and(Role::where('name', 'TFL')->exists())->toBeTrue();
});

test('authenticated user can render bakawan dashboard', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin');

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertStatus(200);
    $response->assertInertia(
        fn ($page) => $page
            ->component('Dashboard')
            ->has('summary')
            ->has('monthlyTrend')
    );
});
