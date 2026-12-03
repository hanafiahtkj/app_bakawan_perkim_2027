<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setup\StoreSetupVerifFieldRequest;
use App\Http\Requests\Admin\Setup\UpdateSetupVerifFieldRequest;
use App\Models\SetupVerif;
use App\Models\SetupVerifField;
use App\Models\SetupVerifFieldValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminSetupVerifController extends Controller
{
    private const OPTION_TYPES = ['radio', 'select', 'checkbox'];

    public function __construct()
    {
        $this->middleware('permission:manage-setup');
    }

    public function index(Request $request): Response
    {
        $groups = SetupVerif::query()
            ->where('parent_id', 0)
            ->withCount('fields')
            ->orderBy('id')
            ->get();

        $requestedSetupId = $request->integer('setup_id');
        $selectedSetupId = $groups->contains('id', $requestedSetupId)
            ? $requestedSetupId
            : $groups->first()?->id;

        $fields = $selectedSetupId !== null
            ? SetupVerifField::query()
                ->where('id_setup', $selectedSetupId)
                ->with('fieldValue')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return Inertia::render('Admin/Setup/VerifPage', [
            'groups' => $groups,
            'selectedSetupId' => $selectedSetupId,
            'fields' => $fields,
            'fieldTypes' => [
                ['value' => 'file', 'label' => 'File / Upload Foto'],
                ['value' => 'radio', 'label' => 'Radio (Pilihan Tunggal)'],
                ['value' => 'select', 'label' => 'Select / Dropdown'],
                ['value' => 'checkbox', 'label' => 'Checkbox (Multi Pilihan)'],
                ['value' => 'text', 'label' => 'Teks Singkat'],
                ['value' => 'textarea', 'label' => 'Teks Panjang'],
                ['value' => 'number', 'label' => 'Angka'],
                ['value' => 'date', 'label' => 'Tanggal'],
            ],
        ]);
    }

    public function storeField(StoreSetupVerifFieldRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $field = SetupVerifField::create([
                'id_setup' => (int) $validated['id_setup'],
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'value' => (string) ($validated['value'] ?? ''),
                'status' => (int) $validated['status'],
                'sort_order' => (int) $validated['sort_order'],
            ]);

            if (in_array($validated['type'], self::OPTION_TYPES, true)) {
                foreach (array_values($validated['options'] ?? []) as $index => $option) {
                    SetupVerifFieldValue::create([
                        'setup_verif_field_id' => $field->id,
                        'name' => trim($option['name']),
                        'sort_order' => (int) ($option['sort_order'] ?? ($index + 1)),
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.setup.verif.index', ['setup_id' => (int) $validated['id_setup']])
            ->with('success', 'Field verifikasi berhasil ditambahkan.');
    }

    public function updateField(UpdateSetupVerifFieldRequest $request, SetupVerifField $field): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $field): void {
            $field->update([
                'id_setup' => (int) $validated['id_setup'],
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'value' => (string) ($validated['value'] ?? ''),
                'status' => (int) $validated['status'],
                'sort_order' => (int) $validated['sort_order'],
            ]);

            if (! in_array($validated['type'], self::OPTION_TYPES, true)) {
                $field->fieldValue()->each(fn (SetupVerifFieldValue $value) => $value->delete());

                return;
            }

            $existingValues = $field->fieldValue()->get()->keyBy('id');
            $keptIds = [];

            foreach (array_values($validated['options'] ?? []) as $index => $option) {
                $optionId = isset($option['id']) ? (int) $option['id'] : null;
                $payload = [
                    'name' => trim($option['name']),
                    'sort_order' => (int) ($option['sort_order'] ?? ($index + 1)),
                ];

                if ($optionId !== null && $existingValues->has($optionId)) {
                    $existingValues->get($optionId)->update($payload);
                    $keptIds[] = $optionId;
                } else {
                    $created = SetupVerifFieldValue::create([
                        'setup_verif_field_id' => $field->id,
                        ...$payload,
                    ]);
                    $keptIds[] = $created->id;
                }
            }

            $existingValues
                ->reject(fn (SetupVerifFieldValue $value) => in_array($value->id, $keptIds, true))
                ->each(fn (SetupVerifFieldValue $value) => $value->delete());
        });

        return redirect()
            ->route('admin.setup.verif.index', ['setup_id' => (int) $validated['id_setup']])
            ->with('success', 'Field verifikasi berhasil diperbarui.');
    }

    public function toggleFieldStatus(SetupVerifField $field): RedirectResponse
    {
        $field->update([
            'status' => (int) $field->status === 1 ? 0 : 1,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Status field verifikasi berhasil diperbarui.');
    }

    public function destroyField(SetupVerifField $field): RedirectResponse
    {
        $setupId = (int) $field->id_setup;

        DB::transaction(function () use ($field): void {
            $field->fieldValue()->each(fn (SetupVerifFieldValue $value) => $value->delete());
            $field->delete();
        });

        return redirect()
            ->route('admin.setup.verif.index', ['setup_id' => $setupId])
            ->with('success', 'Field verifikasi berhasil dihapus.');
    }
}
