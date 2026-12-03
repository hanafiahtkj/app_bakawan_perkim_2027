<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class AdminApiTokenController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-settings');
    }

    public function index(): Response
    {
        $tokens = PersonalAccessToken::query()
            ->with('tokenable:id,name,username')
            ->latest('id')
            ->get()
            ->map(static fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities ?? [],
                'owner_name' => $token->tokenable?->name ?? '-',
                'owner_username' => $token->tokenable?->username ?? '-',
                'last_used_at' => $token->last_used_at?->format('d M Y H:i'),
                'expires_at' => $token->expires_at?->format('d M Y H:i'),
                'created_at' => $token->created_at?->format('d M Y H:i'),
                'is_expired' => $token->expires_at !== null && $token->expires_at->isPast(),
            ]);

        return Inertia::render('Admin/Security/ApiTokensPage', [
            'tokens' => $tokens,
            'newToken' => session('api_token_created'),
            'legacyStatus' => [
                'allow_legacy_tokens' => (bool) config('bakawan.api.allow_legacy_tokens', true),
                'legacy_gis_configured' => trim((string) config('bakawan.api.legacy_gis_token', '')) !== '',
                'legacy_rtlh_configured' => trim((string) config('bakawan.api.legacy_rtlh_token', '')) !== '',
                'rate_limit_per_minute' => (int) config('bakawan.api.rate_limit_per_minute', 60),
            ],
            'endpoints' => [
                [
                    'method' => 'GET',
                    'path' => '/api/geojson/rtlh',
                    'scope' => 'gis:read',
                    'description' => 'FeatureCollection GeoJSON titik RTLH terverifikasi (belum terealisasi).',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/geojson/penerima-bantuan',
                    'scope' => 'gis:read',
                    'description' => 'FeatureCollection GeoJSON titik RTLH penerima bantuan terealisasi.',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/rtlhRealisasi',
                    'scope' => 'gis:read',
                    'description' => 'Rekap total realisasi bantuan RTLH per kecamatan.',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/rtlh/status-summary',
                    'scope' => 'rtlh:read',
                    'description' => 'Ringkasan 6 metrik status verifikasi & realisasi RTLH.',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/rtlh/list',
                    'scope' => 'rtlh:read',
                    'description' => 'Daftar paginated RTLH terverifikasi lengkap beserta label setup, bukti & catatan.',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/rtlh/realisasi',
                    'scope' => 'rtlh:read',
                    'description' => 'Daftar paginated RTLH penerima bantuan yang sudah terealisasi.',
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/recent-activity',
                    'scope' => 'rtlh:read',
                    'description' => 'Aktivitas notifikasi push Admin terbaru.',
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['required', 'string', 'in:gis:read,rtlh:read'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $abilities = array_values(array_unique($validated['abilities']));
        $expiresAt = ! empty($validated['expires_in_days'])
            ? now()->addDays((int) $validated['expires_in_days'])
            : null;

        $newAccessToken = $request->user()->createToken(
            name: $validated['name'],
            abilities: $abilities,
            expiresAt: $expiresAt,
        );

        return redirect()
            ->route('admin.api-tokens.index')
            ->with('success', 'Token API berhasil dibuat. Salin token sekarang karena tidak akan ditampilkan lagi.')
            ->with('api_token_created', [
                'name' => $validated['name'],
                'token' => $newAccessToken->plainTextToken,
                'abilities' => $abilities,
            ]);
    }

    public function destroy(PersonalAccessToken $token): RedirectResponse
    {
        $token->delete();

        return redirect()
            ->route('admin.api-tokens.index')
            ->with('success', 'Token API berhasil dicabut.');
    }
}
