<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ward_round_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('subjective')->nullable(); // Symptoms, patient reports
            $table->text('objective')->nullable();  // Physical exam, lab review
            $table->text('assessment')->nullable(); // Diagnosis & progress eval
            $table->text('plan')->nullable();       // Next orders, investigations
            $table->timestamp('rounded_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ward_round_notes');
    }
};
