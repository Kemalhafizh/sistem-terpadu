<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SystemLockdownMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $wantsJson = $request->is('api/*') || $request->expectsJson();

        // 1. Cek apakah IP pengguna terdaftar dalam daftar blokir
        $clientIp = $request->ip();
        if (BlockedIp::where('ip_address', $clientIp)->exists()) {
            $msg = 'Akses IP Anda ('.$clientIp.') diblokir oleh sistem SISTA karena terindikasi aktivitas mencurigakan.';
            if ($wantsJson) {
                return response()->json(['success' => false, 'code' => 'IP_BLOCKED', 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        // 2. Cek status System Lockdown Darurat
        $isLockdown = filter_var(Setting::get('is_system_lockdown', false), FILTER_VALIDATE_BOOLEAN);

        if ($isLockdown) {
            $allowedPaths = [
                'admin/security*',
                'login',
                'logout',
                'up',
                'api/health',
                'api/v1/login',
                'api/v1/mobile/auth/login',
                'api/v1/logout',
                'api/v1/mobile/admin*',
            ];

            $isAllowedRoute = false;
            foreach ($allowedPaths as $path) {
                if ($request->is($path)) {
                    $isAllowedRoute = true;
                    break;
                }
            }

            $user = ($request->bearerToken() ? $request->user('sanctum') : null) ?? $request->user() ?? auth()->user();
            $isAdmin = $user && in_array($user->role, ['admin', 'superadmin'], true);
            $isAuthBootstrap = $request->is('login', 'logout', 'up', 'api/health', 'api/v1/login', 'api/v1/mobile/auth/login', 'api/v1/logout');

            if (! $isAllowedRoute || (! $isAdmin && ! $isAuthBootstrap)) {
                $msg = 'Sistem SISTA sedang dalam mode Lockdown Darurat Keamanan. Akses publik dinonaktifkan sementara.';
                if ($wantsJson) {
                    return response()->json(['success' => false, 'code' => 'SYSTEM_LOCKDOWN', 'message' => $msg], 503);
                }
                abort(503, $msg);
            }
        }

        return $next($request);
    }
}
