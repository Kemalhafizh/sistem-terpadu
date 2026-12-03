<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Intercept users who still have the default password and force them
     * to change it before accessing any other page.
     *
     * Allowed routes: the force-change-password page itself, logout, and profile update.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = ($request->bearerToken() ? $request->user('sanctum') : null) ?? $request->user();

        if ($user && $user->must_change_password) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $allowedApiPaths = [
                    'api/v1/me',
                    'api/v1/me/password',
                    'api/v1/me/locale',
                    'api/v1/me/capabilities',
                    'api/v1/profile',
                    'api/v1/logout',
                    'api/v1/refresh-token',
                ];

                foreach ($allowedApiPaths as $pattern) {
                    if ($request->is($pattern)) {
                        return $next($request);
                    }
                }

                return response()->json([
                    'success' => false,
                    'code' => 'PASSWORD_CHANGE_REQUIRED',
                    'must_change_password' => true,
                    'message' => __('Demi keamanan, silakan ubah kata sandi sementara Anda terlebih dahulu.'),
                ], 403);
            }

            $allowed = [
                'password.force-change',
                'password.force-change.update',
                'logout',
            ];

            if (! in_array($request->route()?->getName(), $allowed, true)) {
                return redirect()->route('password.force-change')
                    ->with('warning', 'Demi keamanan, silakan ubah password Anda terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
