<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setup\StoreVillageRequest;
use App\Http\Requests\Admin\Setup\UpdateVillageRequest;
use App\Models\District;
use App\Models\Rtlh;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSetupWilayahController extends Controller
{
    private const BANJARMASIN_CITY_ID = '6371';

    public function __construct()
    {
        $this->middleware('permission:manage-setup');
    }

    public function index(Request $request): Response
    {
        $districts = District::query()
            ->where('city_id', self::BANJARMASIN_CITY_ID)
            ->withCount('villages')
            ->orderBy('id')
            ->get();

        $requestedDistrictId = $request->string('district_id')->toString();
        $selectedDistrictId = $districts->contains('id', $requestedDistrictId)
            ? $requestedDistrictId
            : $districts->first()?->id;

        $search = trim($request->string('search')->toString());

        $villages = collect();

        if ($selectedDistrictId !== null) {
            $villages = Village::query()
                ->where('district_id', $selectedDistrictId)
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where('id', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
                })
                ->orderBy('id')
                ->get();
        }

        $stringIds = $villages->pluck('id')->map(fn ($id) => (string) $id)->all();
        $numericIds = $villages
            ->pluck('id')
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $rtlhCounts = empty($numericIds)
            ? collect()
            : Rtlh::query()
                ->selectRaw('id_kelurahan, COUNT(*) as total')
                ->whereIn('id_kelurahan', $numericIds)
                ->groupBy('id_kelurahan')
                ->pluck('total', 'id_kelurahan')
                ->mapWithKeys(fn ($count, $key) => [(string) $key => (int) $count]);

        $userCounts = empty($stringIds)
            ? collect()
            : User::query()
                ->selectRaw('id_kelurahan, COUNT(*) as total')
                ->whereIn('id_kelurahan', $stringIds)
                ->groupBy('id_kelurahan')
                ->pluck('total', 'id_kelurahan')
                ->mapWithKeys(fn ($count, $key) => [(string) $key => (int) $count]);

        $villagesPayload = $villages->map(function (Village $village) use ($rtlhCounts, $userCounts) {
            $id = (string) $village->id;

            return [
                'id' => $id,
                'district_id' => (string) $village->district_id,
                'name' => $village->name,
                'rtlh_count' => $rtlhCounts->get($id, 0),
                'users_count' => $userCounts->get($id, 0),
            ];
        })->values();

        return Inertia::render('Admin/Setup/WilayahPage', [
            'districts' => $districts,
            'selectedDistrictId' => $selectedDistrictId,
            'villages' => $villagesPayload,
            'filters' => [
                'district_id' => $selectedDistrictId,
                'search' => $search,
            ],
        ]);
    }

    public function storeVillage(StoreVillageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Village::create([
            'id' => trim($validated['id']),
            'district_id' => $validated['district_id'],
            'name' => mb_strtoupper(trim($validated['name']), 'UTF-8'),
        ]);

        return redirect()
            ->route('admin.setup.wilayah.index', ['district_id' => $validated['district_id']])
            ->with('success', 'Data kelurahan berhasil ditambahkan.');
    }

    public function updateVillage(UpdateVillageRequest $request, Village $village): RedirectResponse
    {
        $village->loadMissing('district');

        if ($village->district?->city_id !== self::BANJARMASIN_CITY_ID) {
            abort(404);
        }

        $validated = $request->validated();

        $village->update([
            'district_id' => $validated['district_id'],
            'name' => mb_strtoupper(trim($validated['name']), 'UTF-8'),
        ]);

        return redirect()
            ->route('admin.setup.wilayah.index', ['district_id' => $validated['district_id']])
            ->with('success', 'Data kelurahan berhasil diperbarui.');
    }

    public function destroyVillage(Village $village): RedirectResponse
    {
        $village->loadMissing('district');

        if ($village->district?->city_id !== self::BANJARMASIN_CITY_ID) {
            abort(404);
        }

        $usedByUsers = User::query()->where('id_kelurahan', (string) $village->id)->exists();
        $usedByRtlh = is_numeric($village->id) && Rtlh::query()->where('id_kelurahan', (int) $village->id)->exists();

        if ($usedByUsers || $usedByRtlh) {
            return redirect()
                ->back()
                ->with('error', 'Kelurahan tidak dapat dihapus karena masih digunakan oleh data RTLH atau akun pengguna.');
        }

        $districtId = (string) $village->district_id;
        $village->delete();

        return redirect()
            ->route('admin.setup.wilayah.index', ['district_id' => $districtId])
            ->with('success', 'Data kelurahan berhasil dihapus.');
    }
}
