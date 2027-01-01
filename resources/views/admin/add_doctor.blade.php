<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                Back to Staff Directory
            </a>
            <h1 class="hms-page-title">Add Hospital Employee</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Register staff members, assign roles, and configure login credentials</p>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-5">
        @if(session()->has('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session()->get('message') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('employees.store') }}" method="POST" class="hms-card p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="emp-name" class="hms-label">Full Name *</label>
                    <input id="emp-name" type="text" name="name" value="{{ old('name') }}" placeholder="Dr. John Doe" required class="hms-input">
                </div>
                <div>
                    <label for="emp-email" class="hms-label">Work Email (Username) *</label>
                    <input id="emp-email" type="email" name="email" value="{{ old('email') }}" placeholder="staff@lifecare.ke" required class="hms-input">
                </div>
                <div>
                    <label for="emp-phone" class="hms-label">Phone Number *</label>
                    <input id="emp-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="+254 700 000 000" required class="hms-input">
                </div>
                <div>
                    <label for="emp-role" class="hms-label">System Role *</label>
                    <select id="emp-role" name="usertype" required class="hms-select font-semibold">
                        <option value="doctor">Medical Doctor / Clinician</option>
                        <option value="nurse">Nurse / Triage Officer</option>
                        <option value="lab_tech">Laboratory Technician</option>
                        <option value="lab_manager">Laboratory Manager / Technologist</option>
                        <option value="pharmacist">Pharmacist</option>
                        <option value="radiologist">Radiologist</option>
                        <option value="ward_manager">Ward Manager</option>
                        <option value="cashier">Cashier / Billing Clerk</option>
                        <option value="receptionist">Receptionist</option>
                        <option value="hospital_manager">Hospital Manager</option>
                        <option value="admin">Hospital Administrator</option>
                    </select>
                </div>
                <div>
                    <label for="emp-dept" class="hms-label">Department (Optional)</label>
                    <input id="emp-dept" type="text" name="department" value="{{ old('department') }}" placeholder="OPD, ICU, Pharmacy, Lab" class="hms-input">
                </div>
                <div>
                    <label for="emp-pass" class="hms-label">Account Password *</label>
                    <input id="emp-pass" type="password" name="password" placeholder="Minimum 8 characters" required minlength="8" class="hms-input">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-[#24324B]">
                <a href="{{ route('employees.index') }}" class="hms-btn-secondary">Cancel</a>
                <button type="submit" class="hms-btn-primary px-6">
                    <x-icon name="check" class="w-4 h-4" />
                    Save &amp; Activate Staff
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
