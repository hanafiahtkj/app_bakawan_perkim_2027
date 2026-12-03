<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Pemukiman\StoreKawasanKumuhRequest;
use App\Http\Requests\Admin\Pemukiman\UpdateKawasanKumuhRequest;
use App\Models\District;
use App\Models\KawasanKumuh;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminKawasanKumuhController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-pemukiman');
    }

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $kecamatanFilter = $request->string('id_kecamatan')->toString();

        $query = KawasanKumuh::query()->with(['kecamatan:id,name', 'kelurahan:id,name']);

        if ($kecamatanFilter !== '') {
            $query->where('id_kecamatan', $kecamatanFilter);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery
                    ->whereHas('kecamatan', static fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('kelurahan', static fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        $totals = [
            'total_lokasi' => (clone $query)->count(),
            'total_rumah' => (int) (clone $query)->sum('jml_rumah'),
            'total_kk' => (int) (clone $query)->sum('jml_kk'),
        ];

        $items = $query->latest('id')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Pemukiman/KawasanKumuhPage', [
            'items' => $items,
            'totals' => $totals,
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'id_kecamatan' => $kecamatanFilter,
            ],
        ]);
    }

    public function store(StoreKawasanKumuhRequest $request): RedirectResponse
    {
        KawasanKumuh::create($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Data kawasan kumuh berhasil ditambahkan.');
    }

    public function update(UpdateKawasanKumuhRequest $request, KawasanKumuh $kawasanKumuh): RedirectResponse
    {
        $kawasanKumuh->update($request->validated());

        return redirect()
            ->back()
            ->with('success', 'Data kawasan kumuh berhasil diperbarui.');
    }

    public function destroy(KawasanKumuh $kawasanKumuh): RedirectResponse
    {
        $kawasanKumuh->delete();

        return redirect()
            ->back()
            ->with('success', 'Data kawasan kumuh berhasil dihapus.');
    }
}
