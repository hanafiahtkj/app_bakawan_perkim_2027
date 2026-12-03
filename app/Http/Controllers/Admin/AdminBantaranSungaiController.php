<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Pemukiman\StoreBantaranSungaiRequest;
use App\Http\Requests\Admin\Pemukiman\UpdateBantaranSungaiRequest;
use App\Models\BantaranSungai;
use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminBantaranSungaiController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-pemukiman');
    }

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $kecamatanFilter = $request->string('id_kecamatan')->toString();

        $query = BantaranSungai::query()->with(['kecamatan:id,name', 'kelurahan:id,name']);

        if ($kecamatanFilter !== '') {
            $query->where('id_kecamatan', $kecamatanFilter);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery
                    ->where('jenis', 'like', "%{$search}%")
                    ->orWhere('jenis_penanganan', 'like', "%{$search}%")
                    ->orWhereHas('kecamatan', static fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('kelurahan', static fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        $items = $query->latest('id')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Pemukiman/BantaranSungaiPage', [
            'items' => $items,
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'id_kecamatan' => $kecamatanFilter,
            ],
        ]);
    }

    public function store(StoreBantaranSungaiRequest $request): RedirectResponse
    {
        BantaranSungai::create([
            'id_kecamatan' => $request->validated('id_kecamatan'),
            'id_kelurahan' => $request->validated('id_kelurahan'),
            'jenis' => trim($request->validated('jenis')),
            'jenis_penanganan' => trim($request->validated('jenis_penanganan')),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Data bantaran sungai berhasil ditambahkan.');
    }

    public function update(UpdateBantaranSungaiRequest $request, BantaranSungai $bantaranSungai): RedirectResponse
    {
        $bantaranSungai->update([
            'id_kecamatan' => $request->validated('id_kecamatan'),
            'id_kelurahan' => $request->validated('id_kelurahan'),
            'jenis' => trim($request->validated('jenis')),
            'jenis_penanganan' => trim($request->validated('jenis_penanganan')),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Data bantaran sungai berhasil diperbarui.');
    }

    public function destroy(BantaranSungai $bantaranSungai): RedirectResponse
    {
        $bantaranSungai->delete();

        return redirect()
            ->back()
            ->with('success', 'Data bantaran sungai berhasil dihapus.');
    }
}
