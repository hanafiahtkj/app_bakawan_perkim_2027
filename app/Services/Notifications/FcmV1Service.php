<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class FcmV1Service
{
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const DEFAULT_TOKEN_URI = 'https://oauth2.googleapis.com/token';

    public function isConfigured(): bool
    {
        if (! (bool) config('services.fcm.enabled', false)) {
            return false;
        }

        return $this->resolveCredentials() !== null;
    }

    /**
     * Send push notifications to device tokens via Firebase Cloud Messaging HTTP v1 API.
     *
     * @param  array<int, string|null>  $tokens
     * @param  array<string, mixed>  $data
     * @return array{sent: int, failed: int, skipped: int}
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $cleanTokens = array_values(array_unique(array_filter(array_map(
            static fn (mixed $token): string => trim((string) ($token ?? '')),
            $tokens,
        ))));

        if ($cleanTokens === []) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        }

        $credentials = $this->resolveCredentials();
        if (! (bool) config('services.fcm.enabled', false) || $credentials === null) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => count($cleanTokens)];
        }

        try {
            $accessToken = $this->getAccessToken($credentials);
        } catch (Throwable) {
            return ['sent' => 0, 'failed' => count($cleanTokens), 'skipped' => 0];
        }

        $projectId = $credentials['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $stringifiedData = [
            'title' => $title,
            'body' => $body,
            'url' => isset($data['rtlh_id']) ? '/rtlh/'.(int) $data['rtlh_id'] : '/dashboard',
        ];
        foreach ($data as $key => $value) {
            $stringifiedData[(string) $key] = is_scalar($value) || $value === null
                ? (string) ($value ?? '')
                : (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $sent = 0;
        $failed = 0;

        foreach ($cleanTokens as $token) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->timeout(10)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $stringifiedData,
                            'android' => [
                                'priority' => 'high',
                            ],
                            'webpush' => [
                                'headers' => [
                                    'Urgency' => 'high',
                                ],
                                'notification' => [
                                    'title' => $title,
                                    'body' => $body,
                                    'icon' => '/images/bakawan-logo-light.png',
                                ],
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;

                    continue;
                }

                $failed++;

                $responseBody = $response->body();
                if (in_array($response->status(), [404, 410], true) || str_contains($responseBody, 'UNREGISTERED')) {
                    User::query()->where('fcm_token', $token)->update(['fcm_token' => null]);
                }
            } catch (Throwable) {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'skipped' => 0];
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string}  $credentials
     */
    public function getAccessToken(array $credentials): string
    {
        $cacheKey = 'fcm_v1_access_token:'.$credentials['project_id'];

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials): string {
            $now = time();
            $header = $this->base64UrlEncode((string) json_encode([
                'alg' => 'RS256',
                'typ' => 'JWT',
            ]));

            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::FCM_SCOPE,
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';

            $signed = openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
            if (! $signed) {
                throw new RuntimeException('Gagal menandatangani JWT untuk autentikasi FCM HTTP v1.');
            }

            $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post($credentials['token_uri'], [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('Gagal memperoleh access token OAuth2 FCM HTTP v1.');
            }

            $token = (string) $response->json('access_token', '');
            if ($token === '') {
                throw new RuntimeException('Access token FCM HTTP v1 kosong.');
            }

            return $token;
        });
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function resolveCredentials(): ?array
    {
        $rawJson = config('services.fcm.credentials_json');
        $path = config('services.fcm.credentials_path');

        $decoded = null;

        if (is_string($rawJson) && trim($rawJson) !== '') {
            $parsed = json_decode($rawJson, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        } elseif (is_string($path) && trim($path) !== '') {
            $trimmedPath = trim($path);
            $resolvedPath = is_file($trimmedPath) ? $trimmedPath : base_path($trimmedPath);
            if (is_file($resolvedPath) && is_readable($resolvedPath)) {
                $parsed = json_decode((string) file_get_contents($resolvedPath), true);
                if (is_array($parsed)) {
                    $decoded = $parsed;
                }
            }
        }

        if (! is_array($decoded)) {
            return null;
        }

        $projectId = trim((string) ($decoded['project_id'] ?? config('services.fcm.project_id', '')));
        $clientEmail = trim((string) ($decoded['client_email'] ?? ''));
        $privateKey = (string) ($decoded['private_key'] ?? '');
        $tokenUri = trim((string) ($decoded['token_uri'] ?? self::DEFAULT_TOKEN_URI));

        if ($projectId === '' || $clientEmail === '' || trim($privateKey) === '') {
            return null;
        }

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $privateKey,
            'token_uri' => $tokenUri !== '' ? $tokenUri : self::DEFAULT_TOKEN_URI,
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
