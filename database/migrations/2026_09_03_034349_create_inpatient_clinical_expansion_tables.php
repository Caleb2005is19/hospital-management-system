<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Immutable bed allocation & transfer audit history
        Schema::create('bed_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_bed_id')->nullable()->constrained('beds')->nullOnDelete();
            $table->foreignId('to_bed_id')->constrained('beds')->cascadeOnDelete();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('moved_at')->useCurrent();
        });

        // MAR Dose Administration Sign-offs (Administered / Omitted / Refused)
        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inpatient_medication_id')->constrained('inpatient_medications')->cascadeOnDelete();
            $table->foreignId('nurse_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('scheduled_time');
            $table->dateTime('administered_time')->nullable();
            $table->string('status'); // given, omitted, refused, delayed
            $table->text('omission_reason')->nullable();
            $table->timestamps();
        });

        // Nursing Care, Intake/Output & Specialized Assessments
        Schema::create('nursing_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nurse_id')->constrained('users')->cascadeOnDelete();
            $table->integer('fall_risk_score')->nullable(); // Morse Scale
            $table->integer('pressure_ulcer_score')->nullable(); // Braden Scale
            $table->integer('fluid_intake_ml')->nullable();
            $table->integer('fluid_output_ml')->nullable();
            $table->text('nursing_care_plan')->nullable();
            $table->text('shift_handover_notes')->nullable();
            $table->timestamp('assessed_at')->useCurrent();
        });

        // Bed Turnaround / Housekeeping
        Schema::create('bed_cleaning_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bed_id')->constrained()->cascadeOnDelete();
            $table->foreignId('housekeeper_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->string('status')->default('in_progress'); // in_progress, completed, inspected
            $table->text('remarks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_cleaning_logs');
        Schema::dropIfExists('nursing_assessments');
        Schema::dropIfExists('medication_administrations');
        Schema::dropIfExists('bed_movements');
    }
};
