<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the authenticated user's hospital tenant context strictly on the backend.
 * Rejects deactivated hospitals for non-platform users.
 */
class ResolveTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            TenantContext::reset();

            return $next($request);
        }

        if (! $user->isSystemAdmin() && $user->hospital_id) {
            $user->loadMissing('hospital');
            if ($user->hospital && ! $user->hospital->is_active) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your facility account has been deactivated. Contact the System Administrator.',
                ]);
            }
        }

        TenantContext::setFromUser($user);

        try {
            return $next($request);
        } finally {
            TenantContext::reset();
        }
    }
}
