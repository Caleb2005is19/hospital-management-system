<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        // 1. Core Hospital Staff Accounts (password: password)
        $staff = [
            ['name' => 'System Admin', 'email' => 'admin@lifecare.ke', 'usertype' => 'admin', 'department' => 'Administration', 'phone' => '+254 700 100 001'],
            ['name' => 'Dr. Amina Wanjiku', 'email' => 'doctor@lifecare.ke', 'usertype' => 'doctor', 'department' => 'OPD / Internal Medicine', 'phone' => '+254 700 100 002', 'room' => 'Room 104'],
            ['name' => 'Nurse Grace Otieno', 'email' => 'nurse@lifecare.ke', 'usertype' => 'nurse', 'department' => 'Triage & General Ward', 'phone' => '+254 700 100 003'],
            ['name' => 'David Kamau', 'email' => 'lab@lifecare.ke', 'usertype' => 'lab_tech', 'department' => 'Laboratory', 'phone' => '+254 700 100 004'],
            ['name' => 'Pharm. Sarah Mwangi', 'email' => 'pharmacy@lifecare.ke', 'usertype' => 'pharmacist', 'department' => 'Pharmacy', 'phone' => '+254 700 100 005'],
            ['name' => 'Faith Njeri', 'email' => 'cashier@lifecare.ke', 'usertype' => 'cashier', 'department' => 'Billing & Revenue', 'phone' => '+254 700 100 006'],
            ['name' => 'Brian Kipchoge', 'email' => 'reception@lifecare.ke', 'usertype' => 'receptionist', 'department' => 'Reception', 'phone' => '+254 700 100 007'],
        ];

        foreach ($staff as $member) {
            $user = User::firstOrNew(['email' => $member['email']]);
            $user->name = $member['name'];
            $user->usertype = $member['usertype'];
            $user->department = $member['department'];
            $user->phone = $member['phone'];
            $user->room = $member['room'] ?? $user->room;
            if (! $user->exists) {
                $user->password = Hash::make('password');
                $user->email_verified_at = now();
            }
            $user->save();
        }

        // 2. Clinical Catalogues
        $this->call([
            ServiceCatalogueSeeder::class,
            LabTestAndCatalogueSeeder::class,
            MedicationAndInventorySeeder::class,
        ]);

        // 3. Inpatient Wards & Beds
        $wardsData = [
            ['name' => 'General Medical Ward', 'type' => 'General', 'daily_rate' => 1500.00, 'capacity' => 6, 'prefix' => 'GEN'],
            ['name' => 'Intensive Care Unit (ICU)', 'type' => 'ICU', 'daily_rate' => 8500.00, 'capacity' => 4, 'prefix' => 'ICU'],
            ['name' => 'Maternity & Postnatal Wing', 'type' => 'Maternity', 'daily_rate' => 3000.00, 'capacity' => 4, 'prefix' => 'MAT'],
            ['name' => 'Pediatric Care Ward', 'type' => 'Pediatric', 'daily_rate' => 2000.00, 'capacity' => 4, 'prefix' => 'PED'],
        ];

        foreach ($wardsData as $w) {
            $ward = Ward::firstOrCreate(
                ['name' => $w['name']],
                [
                    'type' => $w['type'],
                    'daily_rate' => $w['daily_rate'],
                    'capacity' => $w['capacity'],
                    'status' => 'active',
                ]
            );

            for ($i = 1; $i <= $w['capacity']; $i++) {
                Bed::firstOrCreate(
                    ['ward_id' => $ward->id, 'bed_number' => $w['prefix'].'-'.str_pad($i, 2, '0', STR_PAD_LEFT)],
                    ['status' => 'available']
                );
            }
        }
    }
}
