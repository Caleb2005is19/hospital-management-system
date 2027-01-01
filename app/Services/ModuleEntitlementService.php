<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\HospitalModuleOverride;
use App\Models\Suite;
use App\Models\User;
use App\Support\ModuleRegistry;
use Illuminate\Support\Facades\DB;

/**
 * Resolves effective module entitlements for a hospital based on its assigned
 * Suite plus any System Administrator custom module overrides.
 */
class ModuleEntitlementService
{
    /**
     * Return all enabled module keys for the given hospital.
     *
     * @return list<string>
     */
    public function enabledModules(?Hospital $hospital): array
    {
        if (! $hospital || ! $hospital->is_active) {
            return [];
        }

        $hospital->loadMissing(['suite.modules', 'moduleOverrides']);

        $enabled = [];
        if ($hospital->suite && $hospital->suite->is_active) {
            foreach ($hospital->suite->modules as $suiteMod) {
                if (ModuleRegistry::get($suiteMod->module_key)) {
                    $enabled[$suiteMod->module_key] = true;
                }
            }
        }

        foreach ($hospital->moduleOverrides as $override) {
            if (! ModuleRegistry::get($override->module_key)) {
                continue;
            }
            if ($override->is_enabled) {
                $enabled[$override->module_key] = true;
            } else {
                unset($enabled[$override->module_key]);
            }
        }

        return array_keys($enabled);
    }

    public function isEnabled(?Hospital $hospital, string $moduleKey): bool
    {
        if (! $hospital) {
            return false;
        }

        return in_array($moduleKey, $this->enabledModules($hospital), true);
    }

    public function userCanAccessModule(?User $user, string $moduleKey): bool
    {
        if (! $user) {
            return false;
        }

        // System admins manage platform entitlements, not hospital clinical modules.
        if ($user->isSystemAdmin()) {
            return false;
        }

        $user->loadMissing('hospital.suite.modules', 'hospital.moduleOverrides');

        return $this->isEnabled($user->hospital, $moduleKey);
    }

    /**
     * Save module keys for a Suite with strict dependency validation.
     *
     * @param  list<string>  $moduleKeys
     * @return list<string> Validation errors (empty on success)
     */
    public function syncSuiteModules(Suite $suite, array $moduleKeys, bool $autoIncludeDependencies = false): array
    {
        $clean = array_values(array_unique(array_filter($moduleKeys, fn ($k) => is_string($k) && ModuleRegistry::get($k) !== null)));

        if ($autoIncludeDependencies) {
            $clean = ModuleRegistry::withDependencies($clean);
        } else {
            $errors = ModuleRegistry::validateDependencies($clean);
            if (! empty($errors)) {
                return $errors;
            }
        }

        DB::transaction(function () use ($suite, $clean) {
            $suite->modules()->delete();
            $now = now();
            $rows = array_map(fn (string $key) => [
                'suite_id' => $suite->id,
                'module_key' => $key,
                'created_at' => $now,
                'updated_at' => $now,
            ], $clean);

            if (! empty($rows)) {
                DB::table('suite_modules')->insert($rows);
            }
        });

        return [];
    }

    /**
     * Apply per-hospital custom module overrides with strict dependency validation.
     *
     * @param  array<string, bool>  $overrides  module_key => enabled
     * @return list<string> Validation errors (empty on success)
     */
    public function saveHospitalOverrides(Hospital $hospital, array $overrides, ?int $updatedBy = null): array
    {
        $hospital->loadMissing(['suite.modules']);
        $suiteKeys = $hospital->suite ? $hospital->suite->modules->pluck('module_key')->all() : [];

        // Build projected effective set
        $projected = array_fill_keys($suiteKeys, true);
        $toPersist = [];

        foreach ($overrides as $key => $enabled) {
            if (! ModuleRegistry::get($key)) {
                continue;
            }
            $boolEnabled = (bool) $enabled;
            $inSuite = in_array($key, $suiteKeys, true);

            if ($boolEnabled) {
                $projected[$key] = true;
            } else {
                unset($projected[$key]);
            }

            // Only store overrides that differ from the base suite
            if ($boolEnabled !== $inSuite) {
                $toPersist[$key] = $boolEnabled;
            }
        }

        $errors = ModuleRegistry::validateDependencies(array_keys($projected));
        if (! empty($errors)) {
            return $errors;
        }

        DB::transaction(function () use ($hospital, $toPersist, $updatedBy) {
            HospitalModuleOverride::where('hospital_id', $hospital->id)->delete();

            foreach ($toPersist as $key => $enabled) {
                HospitalModuleOverride::create([
                    'hospital_id' => $hospital->id,
                    'module_key' => $key,
                    'is_enabled' => $enabled,
                    'updated_by' => $updatedBy,
                ]);
            }
        });

        return [];
    }
}
