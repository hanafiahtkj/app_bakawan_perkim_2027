<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBakawanApi
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $bearer = $request->bearerToken();

        if (! is_string($bearer) || trim($bearer) === '') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $accessToken = PersonalAccessToken::findToken($bearer);

        if ($accessToken !== null) {
            if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $user = $accessToken->tokenable;

            if (! $user instanceof User || $user->trashed() || $user->disable_account || $user->account_locked) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            if (! $accessToken->can($scope)) {
                return response()->json(['message' => 'Forbidden: insufficient token scope.'], 403);
            }

            $accessToken->forceFill(['last_used_at' => now()])->save();

            $user->withAccessToken($accessToken);
            $request->setUserResolver(static fn () => $user);
            Auth::setUser($user);

            $response = $next($request);
            $response->headers->set('X-Auth-Mode', 'sanctum');

            return $response;
        }

        if (config('bakawan.api.allow_legacy_tokens') === true) {
            $expected = match ($scope) {
                'gis:read' => (string) config('bakawan.api.legacy_gis_token', ''),
                'rtlh:read' => (string) config('bakawan.api.legacy_rtlh_token', ''),
                default => '',
            };

            if ($expected !== '' && hash_equals($expected, $bearer)) {
                Log::warning('Deprecated legacy static API token used.', [
                    'scope' => $scope,
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                $response = $next($request);
                $response->headers->set('Deprecation', 'true');
                $response->headers->set('X-Auth-Mode', 'legacy-transition');

                return $response;
            }
        }

        return response()->json(['message' => 'Unauthorized'], 401);
    }
}
