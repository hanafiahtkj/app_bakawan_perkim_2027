<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller as ParentController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ChartsController extends ParentController
{
    public function index()
    {
        $currentYear = now()->year;
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $usulan = array_fill_keys($months, 0);
        $realisasi = array_fill_keys($months, 0);

        if (Schema::hasTable('rtlh')) {
            $rows = DB::table('rtlh')
                ->select(
                    DB::raw('MONTH(created_at) as month_number'),
                    DB::raw('COUNT(*) as total_usulan'),
                    DB::raw('SUM(CASE WHEN stts_realisasi = 1 THEN 1 ELSE 0 END) as total_realisasi'),
                )
                ->whereYear('created_at', $currentYear)
                ->groupBy('month_number')
                ->orderBy('month_number')
                ->get();

            foreach ($rows as $row) {
                if (! $row->month_number) {
                    continue;
                }
                $monthName = Carbon::create($currentYear, (int) $row->month_number)->format('M');
                $usulan[$monthName] = (int) $row->total_usulan;
                $realisasi[$monthName] = (int) $row->total_realisasi;
            }
        }

        return Inertia::render('Charts', [
            'rtlhMetrics' => [
                'months' => $months,
                'usulan' => $usulan,
                'realisasi' => $realisasi,
            ],
        ]);
    }
}
