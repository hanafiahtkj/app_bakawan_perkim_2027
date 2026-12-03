<?php

namespace App\Http\Controllers\Rtlh;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rtlh\ImportRtlhRequest;
use App\Jobs\ImportRtlhExcelJob;
use App\Models\Rtlh;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RtlhImportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('import', Rtlh::class);

        $batchId = $request->session()->get('import_batch_id');
        $initialBatch = $batchId ? Cache::get(ImportRtlhExcelJob::cacheKey((string) $batchId)) : null;

        return Inertia::render('Rtlh/ImportPage', [
            'templateUrl' => asset('excel/2020_Format_Standar_Data_RTLH.xlsx'),
            'initialBatch' => $initialBatch,
        ]);
    }

    public function store(ImportRtlhRequest $request): RedirectResponse
    {
        $this->authorize('import', Rtlh::class);

        $batchId = (string) Str::ulid();
        $relativePath = "imports/rtlh/{$batchId}.xlsx";

        Storage::disk('local')->putFileAs('imports/rtlh', $request->file('file'), "{$batchId}.xlsx");

        Cache::put(
            ImportRtlhExcelJob::cacheKey($batchId),
            [
                'batch_id' => $batchId,
                'status' => 'processing',
                'processed' => 0,
                'imported' => 0,
                'skipped' => 0,
                'errors' => [],
                'started_at' => now()->toIso8601String(),
                'finished_at' => null,
            ],
            now()->addHours(24),
        );

        @set_time_limit(300);
        ImportRtlhExcelJob::dispatchSync($batchId, $relativePath, $request->user()->id);

        $result = Cache::get(ImportRtlhExcelJob::cacheKey($batchId));

        if (is_array($result) && ($result['status'] ?? null) === 'failed') {
            $firstError = is_array($result['errors'] ?? null) && count($result['errors']) > 0
                ? (string) $result['errors'][0]
                : 'Gagal memproses berkas Excel.';

            return redirect()
                ->route('rtlh.import.index')
                ->with('import_batch_id', $batchId)
                ->with('error', $firstError);
        }

        $imported = (int) ($result['imported'] ?? 0);
        $skipped = (int) ($result['skipped'] ?? 0);
        $processed = (int) ($result['processed'] ?? 0);

        $message = $processed === 0
            ? 'Import Excel selesai, tidak ada baris data yang ditemukan pada berkas.'
            : "Import Excel selesai: {$imported} data berhasil diimpor, {$skipped} baris dilewati.";

        return redirect()
            ->route('rtlh.import.index')
            ->with('import_batch_id', $batchId)
            ->with('success', $message);
    }

    public function status(string $batchId): JsonResponse
    {
        $this->authorize('import', Rtlh::class);

        $state = Cache::get(ImportRtlhExcelJob::cacheKey($batchId));

        if (! is_array($state)) {
            return response()->json(['message' => 'Batch import tidak ditemukan.'], 404);
        }

        return response()->json($state);
    }
}
