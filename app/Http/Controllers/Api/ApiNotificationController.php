<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiNotificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $adminIds = User::role('Admin')->pluck('id');

        if ($adminIds->isEmpty()) {
            return response()->json([]);
        }

        $query = PushNotification::query()
            ->select('title', 'body', DB::raw('MAX(id) as id'), DB::raw('MAX(created_at) as created_at'))
            ->whereIn('id_user', $adminIds)
            ->groupBy('title', 'body')
            ->orderByDesc('id');

        if ($request->filled('limit')) {
            $limit = max(1, min(100, (int) $request->query('limit')));
            $query->limit($limit);
        }

        return response()->json($query->get());
    }
}
