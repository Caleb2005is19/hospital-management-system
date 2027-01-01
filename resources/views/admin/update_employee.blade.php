<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline mb-1">
                <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                Back to Staff Directory
            </a>
            <h1 class="hms-page-title">Edit Employee Profile</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Update role, department, or credentials for <strong>{{ $user->name }}</strong></p>
        </div>
    </x-slot>

    <div class="max-w-xl mx-auto space-y-5">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('employees.update', $user->id) }}" method="POST" class="hms-card p-6 space-y-4">
            @csrf

            <div>
                <label for="u-name" class="hms-label">Full Name *</label>
                <input id="u-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="hms-input">
            </div>

            <div>
                <label for="u-email" class="hms-label">Email Address *</label>
                <input id="u-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="hms-input">
            </div>

            <div>
                <label for="u-phone" class="hms-label">Phone Number</label>
                <input id="u-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="hms-input">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="u-role" class="hms-label">System Role *</label>
                    <select id="u-role" name="usertype" required class="hms-select">
                        <option value="doctor" @selected($user->usertype === 'doctor')>Medical Doctor / Clinician</option>
                        <option value="nurse" @selected($user->usertype === 'nurse')>Staff Nurse / Triage</option>
                        <option value="lab_tech" @selected($user->usertype === 'lab_tech')>Laboratory Technician</option>
                        <option value="lab_manager" @selected($user->usertype === 'lab_manager')>Laboratory Manager / Technologist</option>
                        <option value="pharmacist" @selected($user->usertype === 'pharmacist')>Pharmacist</option>
                        <option value="radiologist" @selected($user->usertype === 'radiologist')>Radiologist</option>
                        <option value="ward_manager" @selected($user->usertype === 'ward_manager')>Ward Manager</option>
                        <option value="cashier" @selected($user->usertype === 'cashier')>Cashier / Billing Clerk</option>
                        <option value="receptionist" @selected($user->usertype === 'receptionist')>Receptionist</option>
                        <option value="hospital_manager" @selected($user->usertype === 'hospital_manager')>Hospital Manager</option>
                        <option value="admin" @selected($user->usertype === 'admin')>Hospital Administrator</option>
                    </select>
                </div>
                <div>
                    <label for="u-dept" class="hms-label">Department</label>
                    <input id="u-dept" type="text" name="department" value="{{ old('department', $user->department) }}" class="hms-input">
                </div>
            </div>

            <div>
                <label for="u-room" class="hms-label">Station / Room Number</label>
                <input id="u-room" type="text" name="room" value="{{ old('room', $user->room) }}" placeholder="e.g. Room 102" class="hms-input">
            </div>

            <div class="hms-subcard p-4 space-y-2">
                <label for="u-pw" class="hms-label mb-0">Password Reset (Optional)</label>
                <p class="text-xs text-slate-500">Leave blank to keep the existing password.</p>
                <input id="u-pw" type="password" name="password" placeholder="New password (min 8 chars)" autocomplete="new-password" class="hms-input">
            </div>

            <div class="p-4 rounded-xl bg-[#FFF8E1] dark:bg-amber-950/30 border border-[#FFE082] dark:border-amber-800/70 space-y-2">
                <label for="u-admin-pw" class="hms-label text-[#8D5300] dark:text-amber-200 mb-0">Administrator Authorization *</label>
                <p class="text-xs text-[#8D5300]/90 dark:text-amber-300">Enter your current admin password to save changes.</p>
                <input id="u-admin-pw" type="password" name="admin_password" required placeholder="Your admin password" class="hms-input">
            </div>

            <button type="submit" class="hms-btn-primary w-full py-2.5 text-sm">
                <x-icon name="lock" class="w-4 h-4" />
                Authorize &amp; Update Staff
            </button>
        </form>
    </div>
</x-app-layout>
