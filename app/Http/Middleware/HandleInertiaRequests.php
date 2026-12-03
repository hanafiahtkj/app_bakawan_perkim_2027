<?php

namespace App\Http\Middleware;

use App\Models\Post;
use App\Traits\AppNotificationsHelperTrait;
use App\Traits\PersonalisationsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    use AppNotificationsHelperTrait;
    use PersonalisationsHelper;

    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        $avatar = $user?->avatar;
        $gravatar = $user?->gravatar;
        $fotoUrl = $user?->foto_url;

        $imageType = Str::lower((string) ($user?->profile_image_type ?? ''));
        if ($imageType === 'gravatar') {
            $avatar = $gravatar;
        } elseif ($fotoUrl && ($imageType === 'foto' || $imageType === '' || $imageType === 'avatar')) {
            if ($imageType === 'foto' || ! empty($user?->foto)) {
                $avatar = $fotoUrl;
            }
        }

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user
                    ? [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'id_kecamatan' => $user->id_kecamatan,
                        'id_kelurahan' => $user->id_kelurahan,
                        'foto' => $user->foto,
                        'foto_url' => $fotoUrl,
                        'roles' => $user->roles->pluck('name')->values()->all(),
                        'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                        'avatar' => $avatar,
                        'gravatar' => $gravatar,
                    ]
                    : null,
            ],

            'csrf_token' => csrf_token(),

            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'danger' => fn () => $request->session()->get('danger'),
                'all' => fn () => $request->session()->get('_flash.old', []),
                'recovery-codes-generated' => fn () => $request->session()->get('recovery-codes-generated'),
                'two-factor-authentication-enabled' => fn () => $request
                    ->session()
                    ->get('two-factor-authentication-enabled'),
                'two-factor-authentication-disabled' => fn () => $request
                    ->session()
                    ->get('two-factor-authentication-disabled'),
                'verification-link-sent' => fn () => $request->session()->get('verification-link-sent'),
                'profile-information-updated' => fn () => $request->session()->get('profile-information-updated'),
            ],

            'settings' => [
                'appName' => config('app.name'),
                'passwordlessLogin' => DB::table('settings')->value('passwordless_login') ?? true,
                'emailVerificationEnabled' => config('guacpanel.email_verification_enabled'),
                'notificationEnabled' => config('guacpanel.notifications.enabled'),
                'notificationInDemoMode' => config('guacpanel.notifications.in_demo'),
                'authBrandingPanel' => config('guacpanel.auth_branding_panel'),
                'typesenseEnabled' => config('scout.driver') === 'typesense'
                    && ! empty(config('scout.typesense.client-settings.search_only_key')),
            ],

            'publicAnnouncements' => function () {
                try {
                    return Post::query()
                        ->where('status', 'Publish')
                        ->where('id', '!=', 6)
                        ->orderByDesc('id')
                        ->limit(8)
                        ->get(['id', 'title', 'created_at'])
                        ->map(fn (Post $post): array => [
                            'id' => $post->id,
                            'title' => $post->title,
                            'tgl' => $post->tgl,
                        ])
                        ->values()
                        ->all();
                } catch (\Throwable) {
                    return [];
                }
            },

            'notifications' => fn () => $this->resolveNotifications($request, 1000, [
                'dismissed' => 'undismissed',
            ]),

            'demo' => [
                'notifications_enabled' => config('guacpanel.demo.notifications.enabled'),
            ],

            'impersonation' => [
                'active' => session()->has('impersonator_id'),
                'impersonator_id' => session('impersonator_id'),
                'impersonator_name' => session('impersonator_name'),
            ],

            'fcmWeb' => fn () => $this->resolveFcmWebConfig($user),
        ]);
    }

    /**
     * @return array<string, string>|null
     */
    private function resolveFcmWebConfig(mixed $user): ?array
    {
        if (! $user || ! (bool) config('services.fcm.enabled', false)) {
            return null;
        }

        $web = config('services.fcm.web', []);
        $required = ['api_key', 'project_id', 'messaging_sender_id', 'app_id', 'vapid_key'];

        foreach ($required as $key) {
            if (! is_string($web[$key] ?? null) || trim($web[$key]) === '') {
                return null;
            }
        }

        return array_filter([
            'apiKey' => trim((string) $web['api_key']),
            'authDomain' => isset($web['auth_domain']) ? trim((string) $web['auth_domain']) : null,
            'projectId' => trim((string) $web['project_id']),
            'storageBucket' => isset($web['storage_bucket']) ? trim((string) $web['storage_bucket']) : null,
            'messagingSenderId' => trim((string) $web['messaging_sender_id']),
            'appId' => trim((string) $web['app_id']),
            'measurementId' => isset($web['measurement_id']) ? trim((string) $web['measurement_id']) : null,
            'vapidKey' => trim((string) $web['vapid_key']),
        ], static fn (?string $value): bool => $value !== null && $value !== '');
    }
}
