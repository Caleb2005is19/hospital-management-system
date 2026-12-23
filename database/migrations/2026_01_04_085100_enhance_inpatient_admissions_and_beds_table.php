<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('admission_number')->nullable()->after('id');
            $table->string('admission_type')->default('emergency')->after('doctor_id'); // emergency, elective, transfer
            $table->foreignId('nurse_in_charge_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cleared_billing_at')->nullable();
        });

        Schema::table('beds', function (Blueprint $table) {
            $table->string('room_bay')->nullable()->after('ward_id'); // e.g. "Bay 1", "Room 102"
            $table->string('bed_type')->default('standard')->after('bed_number'); // standard, icu, pediatric, cot
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn(['admission_number', 'admission_type', 'nurse_in_charge_id', 'cleared_billing_at']);
        });
        Schema::table('beds', function (Blueprint $table) {
            $table->dropColumn(['room_bay', 'bed_type']);
        });
    }
};
