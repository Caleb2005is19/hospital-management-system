<?php

use App\Support\ModuleRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tenantTables = [
        'users',
        'patients',
        'encounters',
        'triages',
        'consultations',
        'lab_tests',
        'lab_orders',
        'inpatient_lab_requests',
        'inventories',
        'inventory_logs',
        'prescriptions',
        'service_catalogues',
        'wards',
        'beds',
        'admissions',
        'cashier_sessions',
        'patient_charges',
        'invoices',
        'payments',
        'receipts',
        'financial_adjustments',
        'appointments',
        'admin_audit_logs',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('suites')) {
            Schema::create('suites', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('suite_modules')) {
            Schema::create('suite_modules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('suite_id')->constrained('suites')->cascadeOnDelete();
                $table->string('module_key', 64);
                $table->timestamps();
                $table->unique(['suite_id', 'module_key']);
            });
        }

        if (! Schema::hasTable('hospitals')) {
            Schema::create('hospitals', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('facility_type', 40)->default('large_hospital'); // clinic, medium_hospital, referral_hospital
                $table->foreignId('suite_id')->nullable()->constrained('suites')->nullOnDelete();
                $table->string('email')->nullable();
                $table->string('phone', 32)->nullable();
                $table->text('address')->nullable();
                $table->string('billing_policy', 40)->default('post_on_confirm'); // post_on_confirm, prepay, allow_credit
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hospital_module_overrides')) {
            Schema::create('hospital_module_overrides', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('module_key', 64);
                $table->boolean('is_enabled')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['hospital_id', 'module_key']);
            });
        }

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('code', 32);
                $table->string('name');
                $table->text('description')->nullable();
                $table->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['hospital_id', 'code']);
            });
        }

        // Seed standard suites idempotently
        $now = now();
        $suiteDefs = [
            [
                'slug' => 'clinic',
                'name' => 'Clinic Suite',
                'description' => 'Streamlined outpatient, laboratory, pharmacy, inventory, and billing suite designed for clinics and health centres.',
                'is_system' => true,
                'modules' => ModuleRegistry::defaultModulesForSuite('clinic'),
            ],
            [
                'slug' => 'large_hospital',
                'name' => 'Large Hospital Suite',
                'description' => 'Full enterprise suite with inpatient wards, nursing/MAR, revenue control, departments, analytics, and specialized care entitlements.',
                'is_system' => true,
                'modules' => ModuleRegistry::defaultModulesForSuite('large_hospital'),
            ],
            [
                'slug' => 'custom',
                'name' => 'Custom Suite',
                'description' => 'Tailored module bundle configured by the System Administrator for medium or specialized facilities.',
                'is_system' => true,
                'modules' => ['registration', 'outpatient', 'clinical_records', 'laboratory', 'pharmacy', 'inventory', 'billing', 'reports'],
            ],
        ];

        $suiteIds = [];
        foreach ($suiteDefs as $def) {
            $existing = DB::table('suites')->where('slug', $def['slug'])->first();
            if (! $existing) {
                $suiteId = DB::table('suites')->insertGetId([
                    'slug' => $def['slug'],
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_system' => $def['is_system'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $suiteId = $existing->id;
            }
            $suiteIds[$def['slug']] = $suiteId;

            foreach (ModuleRegistry::withDependencies($def['modules']) as $moduleKey) {
                $existsMap = DB::table('suite_modules')
                    ->where('suite_id', $suiteId)
                    ->where('module_key', $moduleKey)
                    ->exists();
                if (! $existsMap) {
                    DB::table('suite_modules')->insert([
                        'suite_id' => $suiteId,
                        'module_key' => $moduleKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Seed default hospital for all existing data so nothing is ever orphaned
        $defaultHospital = DB::table('hospitals')->where('code', 'LIFE-HQ')->first();
        if (! $defaultHospital) {
            $defaultHospitalId = DB::table('hospitals')->insertGetId([
                'code' => 'LIFE-HQ',
                'name' => 'LifeCare Flagship Hospital',
                'slug' => 'lifecare-flagship',
                'facility_type' => 'referral_hospital',
                'suite_id' => $suiteIds['large_hospital'],
                'email' => 'info@lifecare.ke',
                'phone' => '+254700000000',
                'address' => 'Primary Campus',
                'billing_policy' => 'post_on_confirm',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $defaultHospitalId = $defaultHospital->id;
        }

        // Safely add hospital_id column to all existing tenant tables and backfill existing records
        foreach ($this->tenantTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'hospital_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('hospital_id')->nullable()->after('id');
                    $table->index('hospital_id');
                });
            }

            if ($tableName === 'users') {
                DB::table('users')
                    ->whereNull('hospital_id')
                    ->where('usertype', '!=', 'system_admin')
                    ->update(['hospital_id' => $defaultHospitalId]);
            } else {
                DB::table($tableName)
                    ->whereNull('hospital_id')
                    ->update(['hospital_id' => $defaultHospitalId]);
            }
        }

        // Seed core departments for default hospital
        $coreDepts = [
            ['code' => 'OPD', 'name' => 'Outpatient Department', 'description' => 'General consultations, triage, and ambulatory clinics.'],
            ['code' => 'IPD', 'name' => 'Inpatient & Wards', 'description' => 'Admitted patient care, wards, and bedside nursing.'],
            ['code' => 'LAB', 'name' => 'Clinical Laboratory', 'description' => 'Pathology, haematology, microbiology, and diagnostics.'],
            ['code' => 'PHM', 'name' => 'Pharmacy & Dispensary', 'description' => 'Medication dispensing, counselling, and inventory control.'],
            ['code' => 'FIN', 'name' => 'Billing & Finance', 'description' => 'Cashier services, invoicing, receipts, and revenue assurance.'],
        ];
        foreach ($coreDepts as $dept) {
            $exists = DB::table('departments')
                ->where('hospital_id', $defaultHospitalId)
                ->where('code', $dept['code'])
                ->exists();
            if (! $exists) {
                DB::table('departments')->insert([
                    'hospital_id' => $defaultHospitalId,
                    'code' => $dept['code'],
                    'name' => $dept['name'],
                    'description' => $dept['description'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'hospital_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex($tableName . '_hospital_id_index');
                    $table->dropColumn('hospital_id');
                });
            }
        }

        Schema::dropIfExists('departments');
        Schema::dropIfExists('hospital_module_overrides');
        Schema::dropIfExists('hospitals');
        Schema::dropIfExists('suite_modules');
        Schema::dropIfExists('suites');
    }
};
