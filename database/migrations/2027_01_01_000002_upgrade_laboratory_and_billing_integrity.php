<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        $defaultHospitalId = DB::table('hospitals')->where('code', 'LIFE-HQ')->value('id');

        // 1. Expand lab_tests catalogue with clinical & billing metadata
        if (Schema::hasTable('lab_tests')) {
            Schema::table('lab_tests', function (Blueprint $table) {
                if (! Schema::hasColumn('lab_tests', 'category')) {
                    $table->string('category', 100)->default('General')->after('code');
                }
                if (! Schema::hasColumn('lab_tests', 'department')) {
                    $table->string('department', 100)->default('Pathology')->after('category');
                }
                if (! Schema::hasColumn('lab_tests', 'description')) {
                    $table->text('description')->nullable()->after('department');
                }
                if (! Schema::hasColumn('lab_tests', 'sample_requirements')) {
                    $table->string('sample_requirements', 255)->nullable()->after('sample_type');
                }
                if (! Schema::hasColumn('lab_tests', 'reference_range')) {
                    $table->string('reference_range', 120)->nullable()->after('sample_requirements');
                }
                if (! Schema::hasColumn('lab_tests', 'unit')) {
                    $table->string('unit', 40)->nullable()->after('reference_range');
                }
                if (! Schema::hasColumn('lab_tests', 'turnaround_minutes')) {
                    $table->unsignedInteger('turnaround_minutes')->default(60)->after('unit');
                }
                if (! Schema::hasColumn('lab_tests', 'is_panel')) {
                    $table->boolean('is_panel')->default(false)->after('turnaround_minutes');
                }
                if (! Schema::hasColumn('lab_tests', 'panel_items')) {
                    $table->json('panel_items')->nullable()->after('is_panel');
                }
                if (! Schema::hasColumn('lab_tests', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('panel_items');
                }
                if (! Schema::hasColumn('lab_tests', 'service_catalogue_id')) {
                    $table->unsignedBigInteger('service_catalogue_id')->nullable()->after('is_active');
                }
            });
        }

        // 2. Rebuild lab_orders to lift SQLite enum CHECK constraint & support full workflow + billing link
        if (Schema::hasTable('lab_orders') && ! Schema::hasColumn('lab_orders', 'order_number')) {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');

                Schema::create('lab_orders_new', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('hospital_id')->nullable()->index();
                    $table->string('order_number', 40)->nullable()->unique();
                    $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
                    $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
                    $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                    $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
                    $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
                    $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
                    $table->string('status', 40)->default('ordered')->index();
                    $table->string('priority', 20)->default('routine');
                    $table->text('clinical_indication')->nullable();
                    $table->string('specimen_type', 100)->nullable();
                    $table->string('billing_status', 30)->default('unbilled')->index();
                    $table->unsignedBigInteger('patient_charge_id')->nullable()->unique();
                    $table->string('idempotency_key', 100)->nullable()->unique();
                    $table->string('result_type', 20)->default('text'); // numeric, text
                    $table->string('result_value', 120)->nullable();
                    $table->string('result_unit', 40)->nullable();
                    $table->string('reference_range', 120)->nullable();
                    $table->string('flag', 20)->nullable(); // normal, low, high, abnormal, critical
                    $table->text('result')->nullable();
                    $table->text('remarks')->nullable();
                    $table->text('rejection_reason')->nullable();
                    $table->text('cancellation_reason')->nullable();
                    $table->unsignedInteger('amendment_count')->default(0);
                    $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('confirmed_at')->nullable();
                    $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('collected_at')->nullable();
                    $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('received_at')->nullable();
                    $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('processed_at')->nullable();
                    $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('validated_at')->nullable();
                    $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('released_at')->nullable();
                    $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamp('cancelled_at')->nullable();
                    $table->timestamps();
                });

                $rows = DB::table('lab_orders')->orderBy('id')->get();
                foreach ($rows as $row) {
                    $patientId = DB::table('encounters')->where('id', $row->encounter_id)->value('patient_id');
                    $test = DB::table('lab_tests')->where('id', $row->lab_test_id)->first();
                    DB::table('lab_orders_new')->insert([
                        'id' => $row->id,
                        'hospital_id' => $row->hospital_id ?? $defaultHospitalId,
                        'order_number' => 'LO-' . date('Y') . '-' . str_pad((string) $row->id, 6, '0', STR_PAD_LEFT),
                        'encounter_id' => $row->encounter_id,
                        'admission_id' => null,
                        'patient_id' => $patientId,
                        'lab_test_id' => $row->lab_test_id,
                        'doctor_id' => $row->doctor_id,
                        'technician_id' => $row->technician_id,
                        'status' => $row->status,
                        'priority' => 'routine',
                        'specimen_type' => $test->sample_type ?? null,
                        'billing_status' => 'unbilled',
                        'result_type' => 'text',
                        'result' => $row->result,
                        'remarks' => $row->remarks,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }

                Schema::drop('lab_orders');
                Schema::rename('lab_orders_new', 'lab_orders');
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                Schema::table('lab_orders', function (Blueprint $table) {
                    $table->string('order_number', 40)->nullable()->unique()->after('hospital_id');
                    $table->unsignedBigInteger('admission_id')->nullable()->after('encounter_id');
                    $table->unsignedBigInteger('patient_id')->nullable()->after('admission_id');
                    $table->string('status', 40)->default('ordered')->change();
                    $table->string('priority', 20)->default('routine');
                    $table->text('clinical_indication')->nullable();
                    $table->string('specimen_type', 100)->nullable();
                    $table->string('billing_status', 30)->default('unbilled')->index();
                    $table->unsignedBigInteger('patient_charge_id')->nullable()->unique();
                    $table->string('idempotency_key', 100)->nullable()->unique();
                    $table->string('result_type', 20)->default('text');
                    $table->string('result_value', 120)->nullable();
                    $table->string('result_unit', 40)->nullable();
                    $table->string('reference_range', 120)->nullable();
                    $table->string('flag', 20)->nullable();
                    $table->text('rejection_reason')->nullable();
                    $table->text('cancellation_reason')->nullable();
                    $table->unsignedInteger('amendment_count')->default(0);
                    $table->unsignedBigInteger('confirmed_by')->nullable();
                    $table->timestamp('confirmed_at')->nullable();
                    $table->unsignedBigInteger('collected_by')->nullable();
                    $table->timestamp('collected_at')->nullable();
                    $table->unsignedBigInteger('received_by')->nullable();
                    $table->timestamp('received_at')->nullable();
                    $table->unsignedBigInteger('processed_by')->nullable();
                    $table->timestamp('processed_at')->nullable();
                    $table->unsignedBigInteger('validated_by')->nullable();
                    $table->timestamp('validated_at')->nullable();
                    $table->unsignedBigInteger('released_by')->nullable();
                    $table->timestamp('released_at')->nullable();
                    $table->unsignedBigInteger('cancelled_by')->nullable();
                    $table->timestamp('cancelled_at')->nullable();
                });
            }
        }

        // 3. Rebuild patient_charges to make encounter_id nullable & enforce unique lab_order_id
        if (Schema::hasTable('patient_charges') && ! Schema::hasColumn('patient_charges', 'lab_order_id')) {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');

                Schema::create('patient_charges_new', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('hospital_id')->nullable()->index();
                    $table->string('charge_number')->unique();
                    $table->foreignId('encounter_id')->nullable()->constrained('encounters')->nullOnDelete();
                    $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
                    $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                    $table->foreignId('service_catalogue_id')->nullable()->constrained('service_catalogues')->nullOnDelete();
                    $table->foreignId('inventory_id')->nullable()->constrained('inventories')->nullOnDelete();
                    $table->unsignedBigInteger('lab_order_id')->nullable()->unique();
                    $table->string('description');
                    $table->integer('quantity')->default(1);
                    $table->decimal('unit_price', 12, 2);
                    $table->decimal('discount_amount', 12, 2)->default(0.00);
                    $table->decimal('tax_amount', 12, 2)->default(0.00);
                    $table->decimal('total_price', 12, 2);
                    $table->string('billing_type', 30)->default('standard'); // standard, credit, emergency_unpaid, waived
                    $table->string('status')->default('posted'); // pending, posted, billed, paid, reversed, waived
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->text('waiver_reason')->nullable();
                    $table->timestamp('waived_at')->nullable();
                    $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->text('reversal_reason')->nullable();
                    $table->timestamp('reversed_at')->nullable();
                    $table->timestamps();
                });

                $charges = DB::table('patient_charges')->orderBy('id')->get();
                foreach ($charges as $c) {
                    DB::table('patient_charges_new')->insert([
                        'id' => $c->id,
                        'hospital_id' => $c->hospital_id ?? $defaultHospitalId,
                        'charge_number' => $c->charge_number,
                        'encounter_id' => $c->encounter_id,
                        'admission_id' => null,
                        'patient_id' => $c->patient_id,
                        'service_catalogue_id' => $c->service_catalogue_id,
                        'inventory_id' => $c->inventory_id,
                        'lab_order_id' => null,
                        'description' => $c->description,
                        'quantity' => $c->quantity,
                        'unit_price' => $c->unit_price,
                        'discount_amount' => 0.00,
                        'tax_amount' => 0.00,
                        'total_price' => $c->total_price,
                        'billing_type' => 'standard',
                        'status' => $c->status,
                        'created_by' => $c->created_by,
                        'reversed_by' => $c->reversed_by,
                        'reversal_reason' => $c->reversal_reason,
                        'reversed_at' => $c->reversed_at,
                        'created_at' => $c->created_at,
                        'updated_at' => $c->updated_at,
                    ]);
                }

                Schema::drop('patient_charges');
                Schema::rename('patient_charges_new', 'patient_charges');
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                Schema::table('patient_charges', function (Blueprint $table) {
                    $table->unsignedBigInteger('encounter_id')->nullable()->change();
                    $table->unsignedBigInteger('admission_id')->nullable()->after('encounter_id');
                    $table->unsignedBigInteger('lab_order_id')->nullable()->unique()->after('inventory_id');
                    $table->decimal('discount_amount', 12, 2)->default(0.00)->after('unit_price');
                    $table->decimal('tax_amount', 12, 2)->default(0.00)->after('discount_amount');
                    $table->string('billing_type', 30)->default('standard')->after('total_price');
                    $table->unsignedBigInteger('waived_by')->nullable()->after('created_by');
                    $table->text('waiver_reason')->nullable()->after('waived_by');
                    $table->timestamp('waived_at')->nullable()->after('waiver_reason');
                });
            }
        }

        // 4. Create immutable lab_order_events audit log table
        if (! Schema::hasTable('lab_order_events')) {
            Schema::create('lab_order_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('hospital_id')->nullable()->index();
                $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_type', 50); // ordered, confirmed, billed, sample_collected, sample_received, processing, result_entered, result_amended, validated, released, rejected, recollected, cancelled, waived
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40)->nullable();
                $table->text('notes')->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 5. Link inpatient_lab_requests optionally to unified lab_orders
        if (Schema::hasTable('inpatient_lab_requests') && ! Schema::hasColumn('inpatient_lab_requests', 'lab_order_id')) {
            Schema::table('inpatient_lab_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('lab_order_id')->nullable()->after('admission_id');
            });
        }

        // 6. Safely reconcile existing historical lab_orders with existing Lab:% charges where unambiguous
        $existingOrders = DB::table('lab_orders')->whereNull('patient_charge_id')->orderBy('id')->get();
        foreach ($existingOrders as $order) {
            $testName = DB::table('lab_tests')->where('id', $order->lab_test_id)->value('name');
            if (! $testName || ! $order->encounter_id) {
                continue;
            }
            $matchingCharge = DB::table('patient_charges')
                ->where('encounter_id', $order->encounter_id)
                ->whereNull('lab_order_id')
                ->where('status', '!=', 'reversed')
                ->where('description', 'Lab: ' . $testName)
                ->orderBy('id')
                ->first();

            if ($matchingCharge) {
                DB::table('patient_charges')
                    ->where('id', $matchingCharge->id)
                    ->update(['lab_order_id' => $order->id]);

                DB::table('lab_orders')
                    ->where('id', $order->id)
                    ->update([
                        'patient_charge_id' => $matchingCharge->id,
                        'billing_status' => $matchingCharge->status === 'paid' ? 'paid' : 'charged',
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_order_events');
    }
};
