<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Province;
use App\Models\Rtlh;
use App\Models\SetupRtlh;
use App\Models\SetupVerifField;
use App\Models\SetupVerifFieldValue;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionRoleSeeder::class,
        BakawanStatusSeeder::class,
        BakawanMasterSeeder::class,
    ]);
});

function createUserWithRole(string $roleName, string $username): User
{
    $user = User::create([
        'name' => "User {$roleName}",
        'username' => $username,
        'email' => null,
        'password' => Hash::make('Password!123'),
        'password_changed_at' => now(),
    ]);
    $user->assignRole($roleName);

    return $user;
}

test('non admin roles without manage-setup permission are forbidden from setup routes', function (string $role) {
    $user = createUserWithRole($role, 'user_'.strtolower($role));

    $this->actingAs($user)
        ->get(route('admin.setup.wilayah.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.setup.rtlh.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.setup.verif.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '6371010099',
            'district_id' => '637101',
            'name' => 'TES KELURAHAN',
        ])
        ->assertForbidden();
})->with(['General', 'TFL', 'user']);

test('admin can view setup wilayah and perform village CRUD with referential delete guard', function () {
    $admin = createUserWithRole('Admin', 'admin_setup_wilayah');

    // Non-Banjarmasin district should be rejected
    Province::firstOrCreate(['id' => '63'], ['name' => 'KALIMANTAN SELATAN']);
    DB::table('indonesia_cities')->insertOrIgnore(['id' => '6372', 'province_id' => '63', 'name' => 'KOTA BANJARBARU']);
    District::create(['id' => '637201', 'city_id' => '6372', 'name' => 'LANDASAN ULIN']);

    $this->actingAs($admin)
        ->get(route('admin.setup.wilayah.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Setup/WilayahPage')
            ->has('districts', 5));

    // Reject non-Banjarmasin district
    $this->actingAs($admin)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '6372010001',
            'district_id' => '637201',
            'name' => 'GUNTUNG MANGGIS',
        ])
        ->assertSessionHasErrors('district_id');

    // Reject invalid 10-digit code
    $this->actingAs($admin)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '637101',
            'district_id' => '637101',
            'name' => 'MANTUIL',
        ])
        ->assertSessionHasErrors('id');

    // Create valid Banjarmasin village
    $this->actingAs($admin)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '6371010001',
            'district_id' => '637101',
            'name' => 'mantuil baru',
        ])
        ->assertRedirect(route('admin.setup.wilayah.index', ['district_id' => '637101']))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('indonesia_villages', [
        'id' => '6371010001',
        'district_id' => '637101',
        'name' => 'MANTUIL BARU',
    ]);

    // Reject duplicate primary key
    $this->actingAs($admin)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '6371010001',
            'district_id' => '637101',
            'name' => 'DUPLIKAT',
        ])
        ->assertSessionHasErrors('id');

    // Update village
    $this->actingAs($admin)
        ->put(route('admin.setup.wilayah.villages.update', '6371010001'), [
            'district_id' => '637102',
            'name' => 'benua anyar',
        ])
        ->assertRedirect(route('admin.setup.wilayah.index', ['district_id' => '637102']))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('indonesia_villages', [
        'id' => '6371010001',
        'district_id' => '637102',
        'name' => 'BENUA ANYAR',
    ]);

    // Delete is blocked when referenced by RTLH or User
    $rtlh = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371010101010001',
        'nama_lengkap' => 'Warga Uji',
        'id_kecamatan' => 637102,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Veteran',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.setup.wilayah.villages.destroy', '6371010001'))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('indonesia_villages', ['id' => '6371010001']);

    $rtlh->delete();

    // Unreferenced village deletes cleanly
    $this->actingAs($admin)
        ->delete(route('admin.setup.wilayah.villages.destroy', '6371010001'))
        ->assertRedirect(route('admin.setup.wilayah.index', ['district_id' => '637102']))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('indonesia_villages', ['id' => '6371010001']);
});

test('admin can manage hierarchical setup rtlh items with core root and parent child guards', function () {
    $admin = createUserWithRole('Admin', 'admin_setup_rtlh');

    $this->actingAs($admin)
        ->get(route('admin.setup.rtlh.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Setup/RtlhPage')
            ->has('roots', 3));

    // Create Level 1 category under root #1
    $this->actingAs($admin)
        ->post(route('admin.setup.rtlh.store'), [
            'parent_id' => 1,
            'name' => 'Sumber Air Minum',
            'ref' => 'rtlh_kelayakan_rumah.sumber_air_minum',
            'ref2' => null,
            'status' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $category = SetupRtlh::where('name', 'Sumber Air Minum')->firstOrFail();

    // Create Level 2 option under the category
    $this->actingAs($admin)
        ->post(route('admin.setup.rtlh.store'), [
            'parent_id' => $category->id,
            'name' => 'PDAM',
            'ref' => null,
            'ref2' => null,
            'status' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $option = SetupRtlh::where('name', 'PDAM')->firstOrFail();

    // Update & toggle status on option
    $this->actingAs($admin)
        ->put(route('admin.setup.rtlh.update', $option->id), [
            'name' => 'PDAM Bandarmasih',
            'ref' => 'pdam',
            'ref2' => null,
            'status' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($option->fresh()->name)->toBe('PDAM Bandarmasih');

    $this->actingAs($admin)
        ->patch(route('admin.setup.rtlh.toggle-status', $option->id))
        ->assertRedirect();

    expect($option->fresh()->status)->toBe(0);

    // Core root cannot be deleted
    $this->actingAs($admin)
        ->delete(route('admin.setup.rtlh.destroy', 1))
        ->assertRedirect()
        ->assertSessionHas('error');

    // Category with children cannot be deleted
    $this->actingAs($admin)
        ->delete(route('admin.setup.rtlh.destroy', $category->id))
        ->assertRedirect()
        ->assertSessionHas('error');

    // Delete leaf option, then category
    $this->actingAs($admin)
        ->delete(route('admin.setup.rtlh.destroy', $option->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('admin.setup.rtlh.destroy', $category->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('setup_rtlh', ['id' => $category->id]);
});

test('admin can manage dynamic verification fields and preserve option ids on update', function () {
    $admin = createUserWithRole('Admin', 'admin_setup_verif');

    $this->actingAs($admin)
        ->get(route('admin.setup.verif.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Setup/VerifPage')
            ->has('groups', 2));

    // Create file field (value defaults to empty string for NOT NULL legacy column)
    $this->actingAs($admin)
        ->post(route('admin.setup.verif.fields.store'), [
            'id_setup' => 1,
            'name' => 'Foto Tampak Depan',
            'type' => 'file',
            'value' => null,
            'status' => 1,
            'sort_order' => 1,
            'options' => [],
        ])
        ->assertRedirect(route('admin.setup.verif.index', ['setup_id' => 1]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('setup_verif_field', [
        'id_setup' => 1,
        'name' => 'Foto Tampak Depan',
        'type' => 'file',
        'value' => '',
    ]);

    // Create radio field with nested options
    $this->actingAs($admin)
        ->post(route('admin.setup.verif.fields.store'), [
            'id_setup' => 2,
            'name' => 'Layak Dibantu?',
            'type' => 'radio',
            'value' => '',
            'status' => 1,
            'sort_order' => 1,
            'options' => [
                ['name' => 'Ya', 'sort_order' => 1],
                ['name' => 'Tidak', 'sort_order' => 2],
            ],
        ])
        ->assertRedirect(route('admin.setup.verif.index', ['setup_id' => 2]))
        ->assertSessionHas('success');

    $radioField = SetupVerifField::where('name', 'Layak Dibantu?')->firstOrFail();
    $options = $radioField->fieldValue()->orderBy('sort_order')->get();
    expect($options)->toHaveCount(2);

    $keptOptionId = $options[0]->id;
    $removedOptionId = $options[1]->id;

    // Update: keep first option ID (renamed), drop second, add third
    $this->actingAs($admin)
        ->put(route('admin.setup.verif.fields.update', $radioField->id), [
            'id_setup' => 2,
            'name' => 'Layak Bantuan RTLH?',
            'type' => 'radio',
            'value' => null,
            'status' => 1,
            'sort_order' => 2,
            'options' => [
                ['id' => $keptOptionId, 'name' => 'Sangat Layak', 'sort_order' => 1],
                ['id' => null, 'name' => 'Perlu Survei Ulang', 'sort_order' => 2],
            ],
        ])
        ->assertRedirect(route('admin.setup.verif.index', ['setup_id' => 2]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('setup_verif_field_value', [
        'id' => $keptOptionId,
        'setup_verif_field_id' => $radioField->id,
        'name' => 'Sangat Layak',
    ]);
    $this->assertDatabaseMissing('setup_verif_field_value', ['id' => $removedOptionId]);
    $this->assertDatabaseHas('setup_verif_field_value', [
        'setup_verif_field_id' => $radioField->id,
        'name' => 'Perlu Survei Ulang',
    ]);

    // Toggle status
    $this->actingAs($admin)
        ->patch(route('admin.setup.verif.fields.toggle-status', $radioField->id))
        ->assertRedirect();
    expect($radioField->fresh()->status)->toBe(0);

    // Delete field cascades to setup_verif_field_value
    $this->actingAs($admin)
        ->delete(route('admin.setup.verif.fields.destroy', $radioField->id))
        ->assertRedirect(route('admin.setup.verif.index', ['setup_id' => 2]))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('setup_verif_field', ['id' => $radioField->id]);
    expect(SetupVerifFieldValue::where('setup_verif_field_id', $radioField->id)->count())->toBe(0);
});

test('setup model changes write entries to audits table', function () {
    config(['audit.console' => true]);

    $admin = createUserWithRole('Admin', 'admin_setup_audit');

    $this->actingAs($admin)
        ->post(route('admin.setup.wilayah.villages.store'), [
            'id' => '6371050001',
            'district_id' => '637105',
            'name' => 'KERTAK BARU ILIR',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('audits', [
        'auditable_type' => Village::class,
        'auditable_id' => '6371050001',
        'event' => 'created',
        'user_id' => $admin->id,
    ]);
});
