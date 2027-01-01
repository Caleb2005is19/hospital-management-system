<?php

namespace App\Http\Middleware;

use App\Services\ModuleEntitlementService;
use App\Support\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side enforcement of hospital suite/module entitlements.
 * Usage: ->middleware('module:laboratory') or ->middleware('module:wards,inpatient')
 */
class EnsureHospitalModuleEnabled
{
    public function __construct(private readonly ModuleEntitlementService $entitlements)
    {
    }

    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Authentication required.');
        }

        if ($user->isSystemAdmin()) {
            abort(403, 'Platform System Administrators do not access hospital clinical modules directly.');
        }

        $user->loadMissing('hospital.suite.modules', 'hospital.moduleOverrides');

        if (! $user->hospital) {
            abort(403, 'Your account is not assigned to an active hospital facility.');
        }

        foreach ($modules as $moduleKey) {
            if ($this->entitlements->isEnabled($user->hospital, $moduleKey)) {
                return $next($request);
            }
        }

        $names = implode(' or ', array_map(fn ($k) => ModuleRegistry::label($k), $modules));

        abort(403, "The {$names} module is not enabled for {$user->hospital->name}'s current suite.");
    }
}
