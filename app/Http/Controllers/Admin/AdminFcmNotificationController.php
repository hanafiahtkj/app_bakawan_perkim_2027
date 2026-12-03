<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\Notifications\BakawanNotificationService;
use App\Services\Notifications\FcmV1Service;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminFcmNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-fcm');
    }

    public function index(Request $request, FcmV1Service $fcmV1Service): Response
    {
        $search = trim($request->string('search')->toString());
        $mode = $request->string('mode')->toString() === 'all' ? 'all' : 'grouped';
        $perPageInput = (int) $request->integer('per_page', 20);
        $perPage = in_array($perPageInput, [20, 50, 100], true) ? $perPageInput : 20;
        $page = max(1, (int) $request->integer('page', 1));

        if ($mode === 'grouped') {
            $groupedBase = DB::table('push_notifications')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('body', 'like', "%{$search}%");
                    });
                })
                ->selectRaw('MAX(id) as id, title, body, created_at, COUNT(*) as recipients_count, MIN(id_user) as sample_user_id')
                ->groupBy('title', 'body', 'created_at');

            $total = DB::query()->fromSub(clone $groupedBase, 'grouped_notifs')->count();
            $rows = (clone $groupedBase)->orderByDesc('id')->forPage($page, $perPage)->get();

            $userNames = User::query()
                ->whereIn('id', $rows->pluck('sample_user_id')->filter()->unique()->all())
                ->pluck('name', 'id');

            $items = $rows->map(static function (object $row) use ($userNames): array {
                $userId = (int) $row->sample_user_id;

                return [
                    'id' => (int) $row->id,
                    'id_user' => $userId,
                    'recipient_name' => $userNames[$userId] ?? "User #{$userId}",
                    'recipients_count' => (int) $row->recipients_count,
                    'title' => (string) ($row->title ?: 'Aktivitas'),
                    'body' => (string) ($row->body ?: ''),
                    'tgl_notif' => $row->created_at ? Carbon::parse($row->created_at)->locale('id')->diffForHumans() : '-',
                    'created_at_formatted' => $row->created_at ? Carbon::parse($row->created_at)->format('d M Y, H:i') : '-',
                ];
            })->values();

            $history = new LengthAwarePaginator(
                $items,
                $total,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ],
            );
        } else {
            $history = PushNotification::query()
                ->with('user:id,name,username')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('body', 'like', "%{$search}%");
                    });
                })
                ->latest('id')
                ->paginate($perPage)
                ->withQueryString()
                ->through(static function (PushNotification $item): array {
                    return [
                        'id' => (int) $item->id,
                        'id_user' => (int) $item->id_user,
                        'recipient_name' => $item->user?->name ?? "User #{$item->id_user}",
                        'recipients_count' => 1,
                        'title' => (string) ($item->title ?: 'Aktivitas'),
                        'body' => (string) ($item->body ?: ''),
                        'tgl_notif' => $item->created_at ? Carbon::parse($item->created_at)->locale('id')->diffForHumans() : '-',
                        'created_at_formatted' => $item->created_at ? Carbon::parse($item->created_at)->format('d M Y, H:i') : '-',
                    ];
                });
        }

        $registeredDevicesCount = User::query()
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->count();

        return Inertia::render('Admin/Notifications/FcmBroadcastPage', [
            'history' => $history,
            'registeredDevicesCount' => $registeredDevicesCount,
            'fcmEnabled' => $fcmV1Service->isConfigured(),
            'filters' => [
                'search' => $search,
                'mode' => $mode,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function send(Request $request, BakawanNotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'string', Rule::in(['all', 'Admin', 'TFL', 'Konsultan', 'General'])],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:500'],
        ], [
            'title.required' => 'Judul notifikasi wajib diisi.',
            'body.required' => 'Isi pesan notifikasi wajib diisi.',
        ]);

        $recipients = $validated['target'] === 'all'
            ? User::query()->get()
            : User::query()->whereHas('roles', static function ($query) use ($validated): void {
                $query->where('name', $validated['target']);
            })->get();

        $count = $notificationService->notifyUsers(
            $recipients,
            trim($validated['title']),
            trim($validated['body']),
            ['source' => 'admin_fcm_broadcast', 'include_actor' => true, 'type' => 'info'],
            $request->user()->id,
        );

        return redirect()
            ->back()
            ->with('success', "Notifikasi berhasil dikirim ke {$count} pengguna.");
    }
}
