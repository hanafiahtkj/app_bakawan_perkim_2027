<?php

namespace App\Http\Controllers;

use App\Models\Village;
use Illuminate\Http\JsonResponse;

class WilayahLookupController extends Controller
{
    public function kelurahan(string $districtId): JsonResponse
    {
        $villages = Village::query()
            ->where('district_id', $districtId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($villages);
    }
}
