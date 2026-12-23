<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inpatient_vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('temperature', 4, 1)->nullable(); // °C
            $table->integer('systolic_bp')->nullable();       // mmHg
            $table->integer('diastolic_bp')->nullable();      // mmHg
            $table->integer('pulse_rate')->nullable();        // bpm
            $table->integer('respiratory_rate')->nullable();  // breaths/min
            $table->integer('spo2')->nullable();              // %
            $table->integer('pain_score')->nullable();        // 0-10 scale
            $table->text('nurse_notes')->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inpatient_vitals');
    }
};
