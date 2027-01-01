<?php

namespace App\Support;

/**
 * Centralized registry of all HMS platform modules, metadata, and dependencies.
 *
 * Adding a new module here makes it automatically available to Suites,
 * Custom Suite configuration, Hospital overrides, and backend route checks.
 */
final class ModuleRegistry
{
    /**
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     category: string,
     *     description: string,
     *     icon: string,
     *     dependencies: list<string>,
     *     implemented: bool,
     *     suites: list<string>
     * }>
     */
    public static function all(): array
    {
        return [
            'registration' => [
                'key' => 'registration',
                'name' => 'Patient Registration & Intake',
                'category' => 'Core Clinical',
                'description' => 'Patient demographics, unique MRN generation, search, allergies, and visit check-in.',
                'icon' => 'user-plus',
                'dependencies' => [],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'outpatient' => [
                'key' => 'outpatient',
                'name' => 'Outpatient Department (OPD)',
                'category' => 'Core Clinical',
                'description' => 'Triage vitals, clinician consultation queues, diagnoses, and treatment plans.',
                'icon' => 'stethoscope',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'clinical_records' => [
                'key' => 'clinical_records',
                'name' => 'Electronic Health Records (EHR)',
                'category' => 'Core Clinical',
                'description' => 'Longitudinal patient history, past encounters, diagnoses, labs, and prescriptions.',
                'icon' => 'folder-heart',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'appointments' => [
                'key' => 'appointments',
                'name' => 'Appointments & Scheduling',
                'category' => 'Core Clinical',
                'description' => 'Outpatient appointment booking, patient portal requests, and scheduling.',
                'icon' => 'calendar',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'laboratory' => [
                'key' => 'laboratory',
                'name' => 'Laboratory Diagnostics',
                'category' => 'Diagnostics & Rx',
                'description' => 'Test catalogue, specimen tracking, result validation/release, and integrated billing.',
                'icon' => 'flask-conical',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'pharmacy' => [
                'key' => 'pharmacy',
                'name' => 'Pharmacy & Dispensing',
                'category' => 'Diagnostics & Rx',
                'description' => 'Electronic prescriptions, dispensing workflow, OTC sales, and label printing.',
                'icon' => 'pill',
                'dependencies' => ['registration', 'inventory'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'inventory' => [
                'key' => 'inventory',
                'name' => 'Inventory & Bin Cards',
                'category' => 'Diagnostics & Rx',
                'description' => 'Stock levels, batch/expiry tracking, inward deliveries, adjustments, and low-stock alerts.',
                'icon' => 'package',
                'dependencies' => [],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'billing' => [
                'key' => 'billing',
                'name' => 'Billing, Cashier & Receipts',
                'category' => 'Finance & Operations',
                'description' => 'Unified patient bills, encounter invoices, cashier shifts, multi-tender payments, and receipts.',
                'icon' => 'credit-card',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'revenue_control' => [
                'key' => 'revenue_control',
                'name' => 'Revenue Control & Anti-Leakage',
                'category' => 'Finance & Operations',
                'description' => 'Automated clinical-to-billing reconciliation, charge reversals, and two-man adjustments.',
                'icon' => 'shield-check',
                'dependencies' => ['billing'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'wards' => [
                'key' => 'wards',
                'name' => 'Wards & Bed Management',
                'category' => 'Inpatient Care',
                'description' => 'Ward configuration, bed census board, cleaning turnaround, maintenance, and transfers.',
                'icon' => 'bed-double',
                'dependencies' => ['registration'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'inpatient' => [
                'key' => 'inpatient',
                'name' => 'Inpatient Admissions & Charts',
                'category' => 'Inpatient Care',
                'description' => 'IPD admissions, inpatient clinical charts, round SOAP notes, and discharges.',
                'icon' => 'clipboard-list',
                'dependencies' => ['registration', 'wards'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'nursing' => [
                'key' => 'nursing',
                'name' => 'Nursing, MAR & Handover',
                'category' => 'Inpatient Care',
                'description' => 'NEWS2 early warning scores, nursing care plans, I/O balance, MAR, and SBAR handover.',
                'icon' => 'heart-pulse',
                'dependencies' => ['inpatient'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'departments' => [
                'key' => 'departments',
                'name' => 'Department Management',
                'category' => 'Finance & Operations',
                'description' => 'Configure clinical and operational departments and assign department heads.',
                'icon' => 'building-2',
                'dependencies' => [],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'reports' => [
                'key' => 'reports',
                'name' => 'Operational Reports & Exports',
                'category' => 'Finance & Operations',
                'description' => 'Facility activity dashboards, financial summaries, and audited CSV exports.',
                'icon' => 'file-text',
                'dependencies' => [],
                'implemented' => true,
                'suites' => ['clinic', 'large_hospital'],
            ],
            'advanced_reports' => [
                'key' => 'advanced_reports',
                'name' => 'Executive Analytics',
                'category' => 'Finance & Operations',
                'description' => 'Departmental performance trends, occupancy analytics, and extended revenue reporting.',
                'icon' => 'bar-chart-3',
                'dependencies' => ['reports'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'emergency' => [
                'key' => 'emergency',
                'name' => 'Emergency & A&E',
                'category' => 'Specialized Care',
                'description' => 'Priority triage escalation, ER encounter tracking, and emergency credit billing.',
                'icon' => 'siren',
                'dependencies' => ['outpatient'],
                'implemented' => true,
                'suites' => ['large_hospital'],
            ],
            'radiology' => [
                'key' => 'radiology',
                'name' => 'Radiology & Imaging',
                'category' => 'Specialized Care',
                'description' => 'Imaging requests, study tracking, and radiologist reporting (entitlement ready).',
                'icon' => 'scan',
                'dependencies' => ['registration'],
                'implemented' => false,
                'suites' => ['large_hospital'],
            ],
            'theatre' => [
                'key' => 'theatre',
                'name' => 'Operating Theatre',
                'category' => 'Specialized Care',
                'description' => 'Surgical scheduling, theatre lists, and perioperative checklists (entitlement ready).',
                'icon' => 'activity',
                'dependencies' => ['inpatient'],
                'implemented' => false,
                'suites' => ['large_hospital'],
            ],
            'insurance' => [
                'key' => 'insurance',
                'name' => 'Insurance & Claims',
                'category' => 'Specialized Care',
                'description' => 'Payer schemes, pre-authorizations, and claim batch reconciliation (entitlement ready).',
                'icon' => 'landmark',
                'dependencies' => ['billing'],
                'implemented' => false,
                'suites' => ['large_hospital'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['name'] ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * @return list<string>
     */
    public static function dependencies(string $key): array
    {
        return self::all()[$key]['dependencies'] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function defaultModulesForSuite(string $suiteSlug): array
    {
        return array_values(array_keys(array_filter(
            self::all(),
            fn (array $mod) => in_array($suiteSlug, $mod['suites'], true)
        )));
    }

    /**
     * @return array<string, list<array>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::all() as $module) {
            $groups[$module['category']][] = $module;
        }

        return $groups;
    }

    /**
     * Validate that every selected module has all required dependencies included.
     *
     * @param  list<string>  $selectedKeys
     * @return list<string>
     */
    public static function validateDependencies(array $selectedKeys): array
    {
        $selected = array_values(array_unique($selectedKeys));
        $errors = [];

        foreach ($selected as $key) {
            $meta = self::get($key);
            if (! $meta) {
                $errors[] = "Unknown module key: {$key}.";
                continue;
            }
            foreach ($meta['dependencies'] as $dep) {
                if (! in_array($dep, $selected, true)) {
                    $errors[] = "{$meta['name']} requires \"" . self::label($dep) . "\" to be enabled.";
                }
            }
        }

        return $errors;
    }

    /**
     * Expand a list of module keys to include all transitive dependencies.
     *
     * @param  list<string>  $selectedKeys
     * @return list<string>
     */
    public static function withDependencies(array $selectedKeys): array
    {
        $resolved = [];
        $stack = $selectedKeys;

        while ($stack) {
            $key = array_pop($stack);
            if (isset($resolved[$key]) || ! isset(self::all()[$key])) {
                continue;
            }
            $resolved[$key] = true;
            foreach (self::dependencies($key) as $dep) {
                if (! isset($resolved[$dep])) {
                    $stack[] = $dep;
                }
            }
        }

        return array_keys($resolved);
    }
}
