<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FcmTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:10', 'max:4096'],
        ]);

        $token = trim($validated['token']);

        User::query()
            ->where('fcm_token', $token)
            ->where('id', '!=', $request->user()->id)
            ->update(['fcm_token' => null]);

        $request->user()->update(['fcm_token' => $token]);

        return response()->json([
            'status' => true,
            'token' => $token,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && ! empty($user->fcm_token)) {
            $user->forceFill(['fcm_token' => null])->save();
        }

        return response()->json([
            'status' => true,
        ]);
    }

    public function serviceWorker(): Response
    {
        $web = config('services.fcm.web', []);
        $enabled = (bool) config('services.fcm.enabled', false);

        $firebaseConfig = array_filter([
            'apiKey' => $web['api_key'] ?? null,
            'authDomain' => $web['auth_domain'] ?? null,
            'projectId' => $web['project_id'] ?? null,
            'storageBucket' => $web['storage_bucket'] ?? null,
            'messagingSenderId' => $web['messaging_sender_id'] ?? null,
            'appId' => $web['app_id'] ?? null,
            'measurementId' => $web['measurement_id'] ?? null,
        ], static fn (mixed $value): bool => is_string($value) && trim($value) !== '');

        $hasCoreConfig = $enabled
            && isset($firebaseConfig['apiKey'], $firebaseConfig['projectId'], $firebaseConfig['messagingSenderId'], $firebaseConfig['appId']);

        if (! $hasCoreConfig) {
            $script = "// FCM Web Push belum dikonfigurasi.\n";

            return response($script, 200, [
                'Content-Type' => 'application/javascript; charset=UTF-8',
                'Service-Worker-Allowed' => '/',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        }

        $encodedConfig = json_encode($firebaseConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $script = <<<JS
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

firebase.initializeApp({$encodedConfig});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
    if (payload && payload.notification) {
        return;
    }

    const data = (payload && payload.data) ? payload.data : {};
    const title = data.title || 'BAKAWAN RTLH';
    const options = {
        body: data.body || '',
        icon: '/images/bakawan-logo-light.png',
        badge: '/images/bakawan-logo-light.png',
        data: {
            url: data.url || '/dashboard',
        },
    };

    return self.registration.showNotification(title, options);
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = (event.notification && event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/dashboard';

    event.waitUntil((async () => {
        const clientList = await clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const client of clientList) {
            if ('focus' in client && client.url.startsWith(self.location.origin)) {
                await client.focus();
                if ('navigate' in client) {
                    await client.navigate(targetUrl);
                }
                return;
            }
        }
        if (clients.openWindow) {
            await clients.openWindow(targetUrl);
        }
    })());
});
JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function recent(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user?->hasAnyRole(['Admin', 'superuser']) ?? false;

        $rows = $isAdmin
            ? PushNotification::query()
                ->latest('id')
                ->limit(80)
                ->get(['id', 'id_user', 'title', 'body', 'created_at'])
                ->unique(static fn (PushNotification $item): string => trim((string) $item->title).'|'.trim((string) $item->body))
                ->take(10)
                ->values()
            : PushNotification::query()
                ->where('id_user', $user->id)
                ->latest('id')
                ->limit(10)
                ->get(['id', 'id_user', 'title', 'body', 'created_at']);

        $data = $rows->map(static fn (PushNotification $item): array => [
            'id' => (int) $item->id,
            'title' => (string) ($item->title ?: 'Aktivitas'),
            'body' => (string) ($item->body ?: ''),
            'created_at' => $item->created_at?->toIso8601String(),
            'tgl_notif' => $item->created_at
                ? Carbon::parse($item->created_at)->locale('id')->diffForHumans()
                : '-',
            'created_at_formatted' => $item->created_at
                ? Carbon::parse($item->created_at)->format('d M Y, H:i')
                : '-',
        ])->all();

        return response()->json([
            'data' => $data,
        ]);
    }
}
