<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RestrictImpersonation
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (session()->has('impersonate_by')) {
            // Check for timeout (60 minutes) and restore original admin session directly
            $startTime = session('impersonate_start_time');
            if ($startTime && now()->diffInMinutes($startTime) > 60) {
                $originalAdmin = User::find(session('impersonate_by'));
                session()->forget(['impersonate_by', 'impersonate_start_time']);
                if ($originalAdmin) {
                    Auth::login($originalAdmin);
                    session()->regenerate();

                    return redirect()->route('users.index')
                        ->with('error', 'Sesi impersonate Anda telah habis (timeout 60 menit).');
                }
                Auth::logout();

                return redirect()->route('login');
            }

            $restrictedRoutes = [
                'profile.edit',
                'profile.update',
                'profile.destroy',
                'password.update',
                'users.destroy',
                'users.update',
                'users.store',
                'users.reset-password',
                'classrooms.credentials-pdf.reset-all',
                'admin.logs',
            ];

            $restrictedPrefixes = [
                'admin.webhooks.',
                'admin.integrations.',
                'admin.whatsapp.',
                'admin.settings.',
                'treasury.',
                'finance.',
                'workflows.',
                'workflow.',
                'approvals.',
                'letters.',
                'graduations.',
                'mutations.',
                'erapor.',
            ];

            $currentRouteName = $request->route() ? $request->route()->getName() : null;

            if ($currentRouteName) {
                if (in_array($currentRouteName, $restrictedRoutes, true)) {
                    abort(403, 'Aksi ini tidak diizinkan saat sedang dalam mode menyamar (impersonate).');
                }

                foreach ($restrictedPrefixes as $prefix) {
                    if (str_starts_with($currentRouteName, $prefix) && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                        abort(403, 'Aksi modifikasi data sensitif/otorisasi resmi tidak diizinkan dalam mode impersonate.');
                    }
                }
            }
        }

        return $next($request);
    }
}
