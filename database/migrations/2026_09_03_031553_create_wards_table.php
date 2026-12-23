<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Male Medical Ward", "St. Luke ICU"
            $table->string('type')->default('General'); // General, ICU, Pediatric, Maternity, Surgical
            $table->decimal('daily_rate', 10, 2)->default(1000.00); // Cost per night
            $table->integer('capacity')->default(10);
            $table->string('status')->default('active'); // active, maintenance
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wards');
    }
};
