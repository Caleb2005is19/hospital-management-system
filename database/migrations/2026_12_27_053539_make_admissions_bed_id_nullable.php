<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admissions') && Schema::hasColumn('admissions', 'bed_id')) {
            Schema::table('admissions', function (Blueprint $table) {
                $table->unsignedBigInteger('bed_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive for SQLite
    }
};
