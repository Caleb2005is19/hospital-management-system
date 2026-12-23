<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'discount_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->decimal('discount_amount', 10, 2)->default(0.00)->after('pharmacy_total');
            });
        }

        if (Schema::hasTable('encounters')) {
            $driver = DB::getDriverName();

            if ($driver === 'sqlite') {
                $tableSql = DB::table('sqlite_master')
                    ->where('type', 'table')
                    ->where('name', 'encounters')
                    ->value('sql');

                if ($tableSql && ! str_contains($tableSql, 'waiting_billing')) {
                    DB::statement('PRAGMA foreign_keys = OFF');

                    DB::statement('CREATE TABLE encounters_new (
                        id integer primary key autoincrement not null,
                        patient_id integer not null,
                        encounter_number varchar not null unique,
                        type varchar check ("type" in (\'OPD\', \'IPD\', \'ER\')) not null default \'OPD\',
                        status varchar check ("status" in (\'registered\', \'waiting_triage\', \'triaged\', \'waiting_doctor\', \'in_consultation\', \'waiting_lab\', \'waiting_pharmacy\', \'waiting_billing\', \'admitted\', \'discharged\')) not null default \'registered\',
                        assigned_doctor_id integer,
                        created_at datetime,
                        updated_at datetime,
                        foreign key(patient_id) references patients(id) on delete cascade,
                        foreign key(assigned_doctor_id) references users(id)
                    )');

                    DB::statement('INSERT INTO encounters_new (id, patient_id, encounter_number, type, status, assigned_doctor_id, created_at, updated_at)
                        SELECT id, patient_id, encounter_number, type, status, assigned_doctor_id, created_at, updated_at FROM encounters');

                    DB::statement('DROP TABLE encounters');
                    DB::statement('ALTER TABLE encounters_new RENAME TO encounters');

                    DB::statement('PRAGMA foreign_keys = ON');
                }
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE encounters MODIFY COLUMN status ENUM(
                    'registered','waiting_triage','triaged','waiting_doctor',
                    'in_consultation','waiting_lab','waiting_pharmacy',
                    'waiting_billing','admitted','discharged'
                ) NOT NULL DEFAULT 'registered'");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'discount_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('discount_amount');
            });
        }
    }
};
