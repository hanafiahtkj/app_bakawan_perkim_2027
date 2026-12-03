<?php

namespace Tests\Feature;

use App\Models\GalleryDirectory;
use App\Models\GalleryFile;
use App\Models\GalleryVideo;
use App\Models\Post;
use App\Models\Rtlh;
use App\Models\RtlhCatatan;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\User;
use App\Models\Village;
use App\Services\Security\HtmlSanitizerService;
use Database\Seeders\BakawanMasterSeeder;
use Database\Seeders\BakawanStatusSeeder;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
});

function makeCmsUser(string $role, string $username): User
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

test('html sanitizer strips dangerous tags, event handlers, and javascript urls while keeping safe markup', function () {
    $sanitizer = app(HtmlSanitizerService::class);

    $dirty = '<p onclick="alert(1)">Halo <strong>Warga</strong></p>'
        .'<script>alert("xss")</script>'
        .'<iframe src="https://evil.example"></iframe>'
        .'<a href="javascript:alert(2)" target="_blank">Jahat</a>'
        .'<a href="https://banjarmasinkota.go.id" target="_blank">Resmi</a>'
        .'<img src="https://example.com/a.jpg" onerror="fetch(1)" alt="Foto">';

    $clean = $sanitizer->sanitize($dirty);

    expect($clean)->not->toContain('<script');
    expect($clean)->not->toContain('<iframe');
    expect($clean)->not->toContain('onclick');
    expect($clean)->not->toContain('onerror');
    expect($clean)->not->toContain('javascript:');
    expect($clean)->toContain('<p>Halo <strong>Warga</strong></p>');
    expect($clean)->toContain('href="https://banjarmasinkota.go.id"');
    expect($clean)->toContain('rel="noopener noreferrer"');
    expect($clean)->toContain('src="https://example.com/a.jpg"');
});

test('public portal pages render with live kpis and enforce published visibility', function () {
    $admin = makeCmsUser('Admin', 'admin_portal_pub');

    $rtlh = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371011234560001',
        'nama_lengkap' => 'Pemohon Portal',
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
    RtlhKelayakanRumah::create(['id_rtlh' => $rtlh->id, 'stts_wc' => 2476]);

    $published = Post::create([
        'id_user' => $admin->id,
        'title' => 'Pengumuman Bantuan 2027',
        'content' => '<p>Informasi resmi</p>',
        'status' => 'Publish',
    ]);

    $draft = Post::create([
        'id_user' => $admin->id,
        'title' => 'Draft Internal',
        'content' => '<p>Belum tayang</p>',
        'status' => 'Pending',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Public/LandingPage')
            ->where('kpi.tot_diterima', 1)
            ->where('kpi.tot_tanpa_wc', 1)
            ->where('settings.typesenseEnabled', false)
            ->has('publicAnnouncements', 1)
            ->where('publicAnnouncements.0.id', $published->id));

    $this->get(route('public.panduan'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Public/PanduanPage')
            ->has('documents', 6)
            ->where('documents.5.title', 'Buku Panduan BAKAWAN-RTLH'));

    $dtsenResponse = $this->get(route('public.cek-dtsen'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Public/CekDtsenPage')
            ->where('dtsenUrl', 'https://my.pkp.go.id/cekbantuan'));

    expect((string) $dtsenResponse->headers->get('Content-Security-Policy'))
        ->toContain('https://my.pkp.go.id');

    $this->get(route('public.cekbantuan'))->assertOk();
    $this->get(route('public.gallery'))->assertOk();
    $this->get(route('public.video'))->assertOk();
    $this->get(route('public.syarat-ketentuan'))->assertOk();

    $this->get(route('public.post', $published->id))->assertOk();
    $this->get(route('public.post', $draft->id))->assertNotFound();
});

test('admin cms enforces manage-cms rbac and manages posts, syarat, gallery, and youtube videos', function () {
    Storage::fake('public');

    $general = makeCmsUser('General', 'gen_no_cms');
    $tfl = makeCmsUser('TFL', 'tfl_no_cms');
    $admin = makeCmsUser('Admin', 'admin_cms_mgr');

    $this->actingAs($general)->get(route('admin.cms.posts.index'))->assertForbidden();
    $this->flushSession();
    $this->actingAs($tfl)->get(route('admin.cms.syarat.edit'))->assertForbidden();

    // Admin manages posts with HTML sanitization
    $this->flushSession();
    $this->actingAs($admin)
        ->post(route('admin.cms.posts.store'), [
            'title' => 'Berita Sanitasi',
            'status' => 'Publish',
            'content' => '<p>Berita aman</p><script>alert(1)</script>',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $post = Post::where('title', 'Berita Sanitasi')->firstOrFail();
    expect($post->content)->not->toContain('<script');

    // Update Syarat & Ketentuan (creates Post ID 6 if absent)
    $this->actingAs($admin)
        ->put(route('admin.cms.syarat.update'), [
            'title' => 'Syarat & Ketentuan 2027',
            'status' => 'Publish',
            'content' => '<ul><li>Warga Banjarmasin</li></ul><script>evil()</script>',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $syarat = Post::findOrFail(6);
    expect($syarat->title)->toBe('Syarat & Ketentuan 2027');
    expect($syarat->content)->not->toContain('<script');

    // Cannot edit or delete Post #6 via AdminPostController
    $this->actingAs($admin)->delete(route('admin.cms.posts.destroy', 6))->assertForbidden();

    // Gallery directory + re-encoded JPEG upload + ID-based safe delete
    $this->actingAs($admin)
        ->post(route('admin.cms.gallery.directories.store'), ['name' => 'Kegiatan Verifikasi'])
        ->assertRedirect();

    $dir = GalleryDirectory::where('name', 'Kegiatan Verifikasi')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.cms.gallery.files.upload', $dir->id), [
            'file' => UploadedFile::fake()->image('kegiatan.png', 1200, 900),
        ])
        ->assertRedirect();

    $fileRecord = GalleryFile::where('id_directory', $dir->id)->firstOrFail();
    expect($fileRecord->path)->toStartWith("uploads/gallery/{$dir->id}/");
    Storage::disk('public')->assertExists($fileRecord->path);

    $this->actingAs($admin)
        ->delete(route('admin.cms.gallery.directories.destroy', $dir->id))
        ->assertRedirect();

    Storage::disk('public')->assertMissing($fileRecord->path);
    expect(GalleryDirectory::find($dir->id))->toBeNull();

    // Video URL validation
    $this->actingAs($admin)
        ->post(route('admin.cms.videos.store'), [
            'title' => 'Video Invalid',
            'url' => 'https://evil.example/video',
        ])
        ->assertSessionHasErrors('url');

    $this->actingAs($admin)
        ->post(route('admin.cms.videos.store'), [
            'title' => 'Sosialisasi BAKAWAN',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $video = GalleryVideo::where('title', 'Sosialisasi BAKAWAN')->firstOrFail();
    expect($video->embed_url)->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
});

test('cek bantuan masks nik & kk, returns latest catatan, and enforces 10-per-minute throttle', function () {
    $admin = makeCmsUser('Admin', 'admin_cek_bantuan');

    $rtlh = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371019876540001',
        'no_kk' => '6371011122334455',
        'nama_lengkap' => 'Ahmad Masking',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Kelayan B',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 3,
    ]);
    RtlhKondisiRumah::create(['id_rtlh' => $rtlh->id, 'jml_kk' => 1, 'jml_penghuni' => 3]);
    RtlhCatatan::create(['id_user' => $admin->id, 'id_rtlh' => $rtlh->id, 'catatan' => 'Lengkapi foto dinding.']);

    // 1st request: masked result
    $this->postJson(route('public.check-status'), ['nik_kk' => '6371019876540001'])
        ->assertOk()
        ->assertJsonPath('data.nik', '6371********0001')
        ->assertJsonPath('data.no_kk', '6371********4455')
        ->assertJsonPath('modal_info.label', 'Perlu Perbaikan')
        ->assertJsonPath('modal_info.keterangan_tambahan', 'Lengkapi foto dinding.');

    // Requests 2..10 succeed (or 404 for unknown)
    for ($i = 2; $i <= 10; $i++) {
        $this->postJson(route('public.check-status'), ['nik_kk' => '6371010000000000'])
            ->assertNotFound();
    }

    // 11th request within 1 minute hits throttle:10,1 -> 429 Too Many Requests
    $this->postJson(route('public.check-status'), ['nik_kk' => '6371019876540001'])
        ->assertStatus(429);
});

test('admin can configure audited rtlh baseline offset and beranda computes combined total', function () {
    config(['audit.console' => true]);

    $general = makeCmsUser('General', 'gen_no_settings');
    $admin = makeCmsUser('Admin', 'admin_settings_mgr');

    $rtlh = Rtlh::create([
        'id_user' => $admin->id,
        'nik' => '6371011234560099',
        'no_kk' => '6371016543210099',
        'nama_lengkap' => 'Warga Baseline Uji',
        'id_kecamatan' => 637101,
        'id_kelurahan' => 6371010001,
        'alamat_lengkap' => 'Jl. Veteran',
        'jenis_kelamin' => 1,
        'jenis_pekerjaan' => 1,
        'pernah_dibantu' => 0,
        'bantuan_dari' => '-',
        'stts_verif' => 1,
        'stts_realisasi' => null,
    ]);
    RtlhKelayakanRumah::create(['id_rtlh' => $rtlh->id, 'stts_wc' => 2476]);

    \App\Models\Setting::firstOrCreate([], [
        'passwordless_login' => false,
        'password_expiry' => false,
        'two_factor_authentication' => false,
        'rtlh_baseline_offset' => 0,
        'rtlh_baseline_label' => null,
    ]);

    $this->actingAs($general)
        ->post(route('admin.setting.update'), [
            'rtlh_baseline_offset' => 3470,
            'rtlh_baseline_label' => 'Baseline historis SK RTLH',
        ])
        ->assertForbidden();

    $this->flushSession();

    $this->actingAs($admin)
        ->post(route('admin.setting.update'), [
            'rtlh_baseline_offset' => 3470,
            'rtlh_baseline_label' => 'Baseline historis SK RTLH',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('settings', [
        'rtlh_baseline_offset' => 3470,
        'rtlh_baseline_label' => 'Baseline historis SK RTLH',
    ]);

    $this->assertDatabaseHas('audits', [
        'auditable_type' => \App\Models\Setting::class,
        'event' => 'updated',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Public/LandingPage')
            ->where('kpi.tot_diterima', 1)
            ->where('kpi.baseline_offset', 3470)
            ->where('kpi.tot_kasus_rtlh', 3471)
            ->where('kpi.baseline_label', 'Baseline historis SK RTLH'));
});
