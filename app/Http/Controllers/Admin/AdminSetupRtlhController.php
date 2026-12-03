<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setup\StoreSetupRtlhRequest;
use App\Http\Requests\Admin\Setup\UpdateSetupRtlhRequest;
use App\Models\SetupRtlh;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSetupRtlhController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-setup');
    }

    public function index(Request $request): Response
    {
        $roots = SetupRtlh::query()
            ->where('parent_id', 0)
            ->withCount('children')
            ->orderBy('id')
            ->get();

        $requestedRootId = $request->integer('root_id');
        $selectedRootId = $roots->contains('id', $requestedRootId)
            ? $requestedRootId
            : $roots->first()?->id;

        $categories = $selectedRootId !== null
            ? SetupRtlh::query()
                ->where('parent_id', $selectedRootId)
                ->withCount('children')
                ->orderBy('id')
                ->get()
            : collect();

        $requestedCategoryId = $request->integer('category_id');
        $selectedCategoryId = $categories->contains('id', $requestedCategoryId)
            ? $requestedCategoryId
            : $categories->first()?->id;

        $search = trim($request->string('search')->toString());

        $options = $selectedCategoryId !== null
            ? SetupRtlh::query()
                ->where('parent_id', $selectedCategoryId)
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('ref', 'like', "%{$search}%")
                            ->orWhere('ref2', 'like', "%{$search}%");
                    });
                })
                ->orderBy('id')
                ->get()
            : collect();

        return Inertia::render('Admin/Setup/RtlhPage', [
            'roots' => $roots,
            'selectedRootId' => $selectedRootId,
            'categories' => $categories,
            'selectedCategoryId' => $selectedCategoryId,
            'options' => $options,
            'filters' => [
                'root_id' => $selectedRootId,
                'category_id' => $selectedCategoryId,
                'search' => $search,
            ],
        ]);
    }

    public function store(StoreSetupRtlhRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        SetupRtlh::create([
            'parent_id' => (int) $validated['parent_id'],
            'name' => trim($validated['name']),
            'ref' => filled($validated['ref'] ?? null) ? trim((string) $validated['ref']) : null,
            'ref2' => filled($validated['ref2'] ?? null) ? trim((string) $validated['ref2']) : null,
            'status' => (int) $validated['status'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Item setup RTLH berhasil ditambahkan.');
    }

    public function update(UpdateSetupRtlhRequest $request, SetupRtlh $setupRtlh): RedirectResponse
    {
        $validated = $request->validated();

        $setupRtlh->update([
            'name' => trim($validated['name']),
            'ref' => filled($validated['ref'] ?? null) ? trim((string) $validated['ref']) : null,
            'ref2' => filled($validated['ref2'] ?? null) ? trim((string) $validated['ref2']) : null,
            'status' => (int) $validated['status'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Item setup RTLH berhasil diperbarui.');
    }

    public function toggleStatus(SetupRtlh $setupRtlh): RedirectResponse
    {
        $setupRtlh->update([
            'status' => (int) $setupRtlh->status === 1 ? 0 : 1,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Status item setup RTLH berhasil diperbarui.');
    }

    public function destroy(SetupRtlh $setupRtlh): RedirectResponse
    {
        if ((int) $setupRtlh->parent_id === 0 && (int) $setupRtlh->id <= 3) {
            return redirect()
                ->back()
                ->with('error', 'Kelompok utama bawaan sistem tidak dapat dihapus.');
        }

        if ($setupRtlh->children()->exists()) {
            return redirect()
                ->back()
                ->with('error', 'Tidak dapat menghapus item karena masih memiliki sub-item turunan.');
        }

        $setupRtlh->delete();

        return redirect()
            ->back()
            ->with('success', 'Item setup RTLH berhasil dihapus.');
    }
}
