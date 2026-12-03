<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller as ParentController;
use App\Models\District;
use App\Models\PushNotification;
use App\Models\Rtlh;
use App\Models\SetupRtlh;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends ParentController
{
    /**
     * Explicit allowlist of setup_rtlh.ref column mappings to prevent dynamic SQL injection.
     *
     * @var array<string, string>
     */
    private const ALLOWED_FILTER_COLUMNS = [
        // rtlh table
        'jenis_kelamin' => 'rtlh.jenis_kelamin',
        'jenis_pekerjaan' => 'rtlh.jenis_pekerjaan',
        'jml_penghasilan' => 'rtlh.jml_penghasilan',
        'pendidikan' => 'rtlh.pendidikan',
        'kawasan_rumah' => 'rtlh.kawasan_rumah',

        // rtlh_kondisi_rumah table
        'stts_tanah' => 'rtlh_kondisi_rumah.stts_tanah',
        'stts_rumah' => 'rtlh_kondisi_rumah.stts_rumah',
        'stts_tanah_lain' => 'rtlh_kondisi_rumah.stts_tanah_lain',
        'stts_rumah_lain' => 'rtlh_kondisi_rumah.stts_rumah_lain',

        // rtlh_kelayakan_rumah table
        'pondasi' => 'rtlh_kelayakan_rumah.pondasi',
        'kondisi_kolom' => 'rtlh_kelayakan_rumah.kondisi_kolom',
        'kondisi_konstruksi' => 'rtlh_kelayakan_rumah.kondisi_konstruksi',
        'jendela' => 'rtlh_kelayakan_rumah.jendela',
        'ventilasi' => 'rtlh_kelayakan_rumah.ventilasi',
        'stts_wc' => 'rtlh_kelayakan_rumah.stts_wc',
        'jarak_air_tpa' => 'rtlh_kelayakan_rumah.jarak_air_tpa',
        'sumber_air_minum' => 'rtlh_kelayakan_rumah.sumber_air_minum',
        'sumber_listrik' => 'rtlh_kelayakan_rumah.sumber_listrik',
        'material_atap' => 'rtlh_kelayakan_rumah.material_atap',
        'kondisi_atap' => 'rtlh_kelayakan_rumah.kondisi_atap',
        'material_dinding' => 'rtlh_kelayakan_rumah.material_dinding',
        'kondisi_dinding' => 'rtlh_kelayakan_rumah.kondisi_dinding',
        'material_lantai' => 'rtlh_kelayakan_rumah.material_lantai',
        'kondisi_lantai' => 'rtlh_kelayakan_rumah.kondisi_lantai',
        'jenis_kloset' => 'rtlh_kelayakan_rumah.jenis_kloset',
        'jenis_tpa' => 'rtlh_kelayakan_rumah.jenis_tpa',
        'kondisi_plafon' => 'rtlh_kelayakan_rumah.kondisi_plafon',
        'kondisi_balok' => 'rtlh_kelayakan_rumah.kondisi_balok',
        'kondisi_sloof' => 'rtlh_kelayakan_rumah.kondisi_sloof',
        'fungsi_ruang' => 'rtlh_kelayakan_rumah.fungsi_ruang',
    ];

    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user?->hasAnyRole(['Admin', 'superuser']) ?? false;

        $summary = [
            'tot_all' => 0,
            'tot_menunggu' => 0,
            'tot_diterima' => 0,
            'tot_ditolak' => 0,
            'tot_perbaikan' => 0,
            'tot_realisasi' => 0,
        ];

        $userSummary = [
            'tot_admin' => 0,
            'tot_tfl' => 0,
            'tot_general' => 0,
            'tot_konsultan' => 0,
        ];

        $monthlyTrend = [];
        $districtBreakdown = [];
        $setupCategories = [];
        $recentActivities = [];

        if (Schema::hasTable('rtlh') && $user) {
            $baseQuery = Rtlh::query()->visibleTo($user);

            $summary = [
                'tot_all' => (clone $baseQuery)->count(),
                'tot_menunggu' => (clone $baseQuery)->whereNull('stts_verif')->count(),
                'tot_diterima' => (clone $baseQuery)->where('stts_verif', 1)->count(),
                'tot_ditolak' => (clone $baseQuery)->where('stts_verif', 2)->count(),
                'tot_perbaikan' => (clone $baseQuery)->where('stts_verif', 3)->count(),
                'tot_realisasi' => (clone $baseQuery)->where('stts_realisasi', 1)->count(),
            ];

            for ($i = 7; $i >= 0; $i--) {
                $month = Carbon::now()->startOfMonth()->subMonths($i);
                $trendCount = Rtlh::query()
                    ->visibleTo($user)
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count();

                $monthlyTrend[] = [
                    'label' => $month->format('M Y'),
                    'total' => $trendCount,
                ];
            }

            if (Schema::hasTable('indonesia_districts')) {
                $districtAggregates = Rtlh::query()
                    ->visibleTo($user)
                    ->selectRaw('id_kecamatan')
                    ->selectRaw('COUNT(*) as total')
                    ->selectRaw('SUM(CASE WHEN stts_verif = 1 THEN 1 ELSE 0 END) as diterima')
                    ->selectRaw('SUM(CASE WHEN stts_realisasi = 1 THEN 1 ELSE 0 END) as realisasi')
                    ->groupBy('id_kecamatan')
                    ->get()
                    ->keyBy('id_kecamatan');

                $districts = District::query()
                    ->where('city_id', '6371')
                    ->orderBy('id')
                    ->get(['id', 'name']);

                $districtBreakdown = $districts->map(static function (District $district) use ($districtAggregates): array {
                    $row = $districtAggregates->get((int) $district->id) ?? $districtAggregates->get((string) $district->id);

                    return [
                        'id' => (string) $district->id,
                        'name' => $district->name,
                        'total' => (int) ($row->total ?? 0),
                        'diterima' => (int) ($row->diterima ?? 0),
                        'realisasi' => (int) ($row->realisasi ?? 0),
                    ];
                })->values()->all();
            }
        }

        if (Schema::hasTable('setup_rtlh')) {
            $setupCategories = SetupRtlh::query()
                ->whereIn('parent_id', [1, 2, 3])
                ->whereNotNull('ref')
                ->where('ref', '!=', '')
                ->orderBy('id')
                ->get(['id', 'name', 'ref'])
                ->filter(fn (SetupRtlh $item): bool => $this->resolveAllowedColumn($item->ref) !== null)
                ->map(static fn (SetupRtlh $item): array => [
                    'id' => (int) $item->id,
                    'name' => $item->name,
                ])
                ->values()
                ->all();
        }

        if ($isAdmin && Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
            $roleCounts = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereIn('roles.name', ['Admin', 'TFL', 'General', 'Konsultan'])
                ->select('roles.name', DB::raw('COUNT(*) as total'))
                ->groupBy('roles.name')
                ->pluck('total', 'name');

            $userSummary = [
                'tot_admin' => (int) ($roleCounts['Admin'] ?? 0),
                'tot_tfl' => (int) ($roleCounts['TFL'] ?? 0),
                'tot_general' => (int) ($roleCounts['General'] ?? 0),
                'tot_konsultan' => (int) ($roleCounts['Konsultan'] ?? 0),
            ];
        }

        if ($user && Schema::hasTable('push_notifications')) {
            $rawActivities = $isAdmin
                ? PushNotification::query()
                    ->latest('id')
                    ->limit(100)
                    ->get(['id', 'id_user', 'title', 'body', 'created_at'])
                    ->unique(static fn (PushNotification $n): string => trim((string) $n->title).'|'.trim((string) $n->body))
                    ->take(8)
                    ->values()
                : PushNotification::query()
                    ->where('id_user', $user->id)
                    ->latest('id')
                    ->limit(8)
                    ->get(['id', 'id_user', 'title', 'body', 'created_at']);

            $recentActivities = $rawActivities->map(static fn (PushNotification $item): array => [
                'id' => (int) $item->id,
                'title' => (string) ($item->title ?: 'Aktivitas'),
                'body' => (string) ($item->body ?: ''),
                'tgl_notif' => $item->created_at
                    ? Carbon::parse($item->created_at)->locale('id')->diffForHumans()
                    : '-',
                'created_at_formatted' => $item->created_at
                    ? Carbon::parse($item->created_at)->format('d M Y, H:i')
                    : '-',
            ])->all();
        }

        return Inertia::render('Dashboard', [
            'summary' => $summary,
            'userSummary' => $userSummary,
            'monthlyTrend' => $monthlyTrend,
            'districtBreakdown' => $districtBreakdown,
            'setupCategories' => $setupCategories,
            'recentActivities' => $recentActivities,
            'isAdminView' => $isAdmin,
        ]);
    }

    public function filterChart(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_setup' => ['required', 'integer'],
        ]);

        $category = SetupRtlh::query()->find((int) $validated['id_setup']);
        $qualifiedColumn = $this->resolveAllowedColumn($category?->ref);

        if (! $category || ! $qualifiedColumn) {
            return response()->json([
                'status' => false,
                'message' => 'Kategori filter tidak valid.',
            ], 422);
        }

        $options = SetupRtlh::query()
            ->where('parent_id', $category->id)
            ->orderBy('id')
            ->get(['id', 'name']);

        if ($options->isEmpty()) {
            return response()->json([
                'status' => true,
                'category' => $category->name,
                'data' => [
                    'labels' => [],
                    'totals' => [],
                ],
            ]);
        }

        $counts = Rtlh::query()
            ->visibleTo($request->user())
            ->join('rtlh_kondisi_rumah', 'rtlh_kondisi_rumah.id_rtlh', '=', 'rtlh.id')
            ->join('rtlh_kelayakan_rumah', 'rtlh_kelayakan_rumah.id_rtlh', '=', 'rtlh.id')
            ->selectRaw("{$qualifiedColumn} as option_id, COUNT(*) as total")
            ->whereIn($qualifiedColumn, $options->pluck('id')->all())
            ->groupBy($qualifiedColumn)
            ->pluck('total', 'option_id');

        return response()->json([
            'status' => true,
            'category' => $category->name,
            'data' => [
                'labels' => $options->pluck('name')->values()->all(),
                'totals' => $options->map(static fn (SetupRtlh $opt): int => (int) ($counts[$opt->id] ?? 0))->values()->all(),
            ],
        ]);
    }

    private function resolveAllowedColumn(?string $rawRef): ?string
    {
        if (! is_string($rawRef)) {
            return null;
        }

        $trimmed = trim($rawRef);
        if ($trimmed === '') {
            return null;
        }

        $column = str_contains($trimmed, '.') ? substr($trimmed, strpos($trimmed, '.') + 1) : $trimmed;

        return self::ALLOWED_FILTER_COLUMNS[$column] ?? null;
    }
}
