<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Province;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionRoleSeeder::class,
        BakawanStatusSeeder::class,
    ]);

    Province::create(['id' => '63', 'name' => 'KALIMANTAN SELATAN']);
    DB::table('indonesia_cities')->insert(['id' => '6371', 'province_id' => '63', 'name' => 'KOTA BANJARMASIN']);
    District::create(['id' => '6371010', 'city_id' => '6371', 'name' => 'BANJARMASIN BARAT']);
    Village::create(['id' => '6371010001', 'district_id' => '6371010', 'name' => 'TELUK TIRAM']);
});

test('legacy user with null email can login using username', function () {
    $user = User::create([
        'name' => 'Petugas Kelurahan',
        'username' => 'kelurahan_teluk_tiram',
        'email' => null,
        'password' => Hash::make('Password!123'),
        'password_changed_at' => now(),
    ]);
    $user->assignRole('General');

    $response = $this->post('/login', [
        'email' => 'kelurahan_teluk_tiram',
        'password' => 'Password!123',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));
});

test('user can also login using email address', function () {
    $user = User::create([
        'name' => 'Admin Email',
        'username' => 'admin_email_login',
        'email' => 'admin.bakawan@example.com',
        'password' => Hash::make('Password!123'),
        'password_changed_at' => now(),
    ]);
    $user->assignRole('Admin');

    $response = $this->post('/login', [
        'email' => 'admin.bakawan@example.com',
        'password' => 'Password!123',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));
});

test('legacy user with null password_changed_at is redirected to force password change and updated securely', function () {
    $user = User::create([
        'name' => 'Legacy User',
        'username' => 'legacy_pw_user',
        'email' => null,
        'password' => Hash::make('OldPass!123'),
        'password_changed_at' => null,
        'force_password_change' => false,
    ]);
    $user->assignRole('TFL');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('user.password.change'));

    // Weak password rejected
    $this->actingAs($user)
        ->post(route('user.password.change.update'), [
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])
        ->assertSessionHasErrors('password');

    // Reusing current password rejected
    $this->actingAs($user)
        ->post(route('user.password.change.update'), [
            'password' => 'OldPass!123',
            'password_confirmation' => 'OldPass!123',
        ])
        ->assertSessionHasErrors('password');

    // Strong new password succeeds
    $this->actingAs($user)
        ->post(route('user.password.change.update'), [
            'password' => 'NewStrong!456',
            'password_confirmation' => 'NewStrong!456',
        ])
        ->assertRedirect(route('home'));

    $user->refresh();
    expect($user->password_changed_at)->not->toBeNull()
        ->and($user->force_password_change)->toBeFalse()
        ->and(Hash::check('NewStrong!456', $user->password))->toBeTrue();

    $this->actingAs($user)->get(route('dashboard'))->assertStatus(200);
});

test('user can update profile with wilayah, nullable email, and secure photo upload', function () {
    Storage::fake('public');

    $user = User::factory()->create([
        'email' => null,
        'password_changed_at' => now(),
    ]);
    $user->assignRole('TFL');

    $this->actingAs($user)
        ->put('/user/profile-information', [
            'name' => 'Budi TFL',
            'username' => 'budi_tfl_bjm',
            'email' => '',
            'no_wa' => '081234567890',
            'pekerjaan' => 'Tenaga Fasilitator Lapangan',
            'id_kecamatan' => '6371010',
            'id_kelurahan' => '6371010001',
            'location' => 'Banjarmasin Barat',
            'image_type' => 'avatar',
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Budi TFL')
        ->and($user->username)->toBe('budi_tfl_bjm')
        ->and($user->email)->toBeNull()
        ->and($user->id_kecamatan)->toBe('6371010')
        ->and($user->id_kelurahan)->toBe('6371010001');

    // Reject malicious non-image upload
    $maliciousFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
    $this->actingAs($user)
        ->post(route('user.photo.update'), ['foto' => $maliciousFile])
        ->assertSessionHasErrors('foto');

    // Accept valid image, re-encode to jpg inside uploads/foto/
    $image = UploadedFile::fake()->image('avatar.png', 1000, 1000);
    $this->actingAs($user)
        ->post(route('user.photo.update'), ['foto' => $image])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->foto)->toStartWith('uploads/foto/')
        ->and($user->foto)->toEndWith('.jpg')
        ->and($user->profile_image_type)->toBe('foto');
    Storage::disk('public')->assertExists($user->foto);

    // Wilayah lookup endpoint
    $this->actingAs($user)
        ->getJson(route('wilayah.kelurahan', '6371010'))
        ->assertStatus(200)
        ->assertJsonFragment(['id' => '6371010001', 'name' => 'TELUK TIRAM']);
});

test('admin can create, edit, reset password, and delete users while general users are forbidden', function () {
    $admin = User::factory()->create(['password_changed_at' => now()]);
    $admin->assignRole('Admin');

    $generalUser = User::factory()->create(['password_changed_at' => now()]);
    $generalUser->assignRole('General');

    $generalRole = Role::where('name', 'General')->firstOrFail();

    // Non-admin forbidden
    $this->actingAs($generalUser)
        ->post(route('admin.user.store'), [
            'name' => 'Should Fail',
            'username' => 'should_fail',
            'password' => 'Password!123',
            'password_confirmation' => 'Password!123',
        ])
        ->assertForbidden();

    // General role requires kecamatan & kelurahan
    $this->actingAs($admin)
        ->post(route('admin.user.store'), [
            'name' => 'Operator Kelurahan Baru',
            'username' => 'op_kel_baru',
            'email' => '',
            'password' => 'Password!123',
            'password_confirmation' => 'Password!123',
            'role' => $generalRole->id,
        ])
        ->assertSessionHasErrors(['id_kecamatan', 'id_kelurahan']);

    // Create succeeds with wilayah & nullable email
    $this->actingAs($admin)
        ->post(route('admin.user.store'), [
            'name' => 'Operator Kelurahan Baru',
            'username' => 'op_kel_baru',
            'email' => '',
            'no_wa' => '081111222333',
            'pekerjaan' => 'Petugas Kelurahan',
            'id_kecamatan' => '6371010',
            'id_kelurahan' => '6371010001',
            'password' => 'Password!123',
            'password_confirmation' => 'Password!123',
            'role' => $generalRole->id,
            'force_password_change' => true,
        ])
        ->assertSessionHasNoErrors();

    $created = User::where('username', 'op_kel_baru')->firstOrFail();
    expect($created->email)->toBeNull()
        ->and($created->hasRole('General'))->toBeTrue()
        ->and($created->mustChangePassword())->toBeTrue();

    // Admin updates user & resets password -> forces password change on next login
    $this->actingAs($admin)
        ->put(route('admin.user.update', $created->id), [
            'name' => 'Operator Teluk Tiram',
            'username' => 'op_kel_baru',
            'email' => 'op.teluk@example.com',
            'id_kecamatan' => '6371010',
            'id_kelurahan' => '6371010001',
            'role' => $generalRole->id,
            'password' => 'ResetPass!789',
            'password_confirmation' => 'ResetPass!789',
            'disable_account' => false,
            'force_password_change' => false,
            'auto_destroy' => true,
        ])
        ->assertSessionHasNoErrors();

    $created->refresh();
    expect($created->name)->toBe('Operator Teluk Tiram')
        ->and($created->email)->toBe('op.teluk@example.com')
        ->and($created->force_password_change)->toBeTrue()
        ->and($created->password_changed_at)->toBeNull()
        ->and(Hash::check('ResetPass!789', $created->password))->toBeTrue();

    // Soft-delete user
    $this->actingAs($admin)
        ->delete(route('admin.user.destroy', $created->id))
        ->assertRedirect(route('admin.user.deleted.index'));

    $this->assertSoftDeleted('users', ['id' => $created->id]);
});

test('admin role controller allows creating custom roles without description and protects core bakawan roles', function () {
    $admin = User::factory()->create(['password_changed_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post(route('admin.role.store'), [
            'name' => 'VerifikatorKhusus',
        ])
        ->assertRedirect(route('admin.role.index'));

    $this->assertDatabaseHas('roles', ['name' => 'VerifikatorKhusus']);

    $tflRole = Role::where('name', 'TFL')->firstOrFail();
    $this->actingAs($admin)
        ->delete(route('admin.role.destroy', $tflRole->id))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('roles', ['name' => 'TFL']);
});
