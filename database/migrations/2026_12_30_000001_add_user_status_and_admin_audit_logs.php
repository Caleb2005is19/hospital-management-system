<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('usertype');
                }
                if (! Schema::hasColumn('users', 'deactivated_at')) {
                    $table->timestamp('deactivated_at')->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('users', 'deactivated_by')) {
                    $table->unsignedBigInteger('deactivated_by')->nullable()->after('deactivated_at');
                }
                if (! Schema::hasColumn('users', 'deactivation_reason')) {
                    $table->string('deactivation_reason', 500)->nullable()->after('deactivated_by');
                }
                if (! Schema::hasColumn('users', 'last_login_at')) {
                    $table->timestamp('last_login_at')->nullable()->after('deactivation_reason');
                }
            });
        }

        if (! Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('action', 100)->index();
                $table->string('severity', 20)->default('info'); // info, warning, critical
                $table->string('target_type', 100)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('target_label', 255)->nullable();
                $table->text('summary');
                $table->json('meta')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(
                    ['is_active', 'deactivated_at', 'deactivated_by', 'deactivation_reason', 'last_login_at'],
                    fn ($col) => Schema::hasColumn('users', $col)
                );
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
