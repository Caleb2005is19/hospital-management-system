<x-app-layout>
    <div class="max-w-xl mx-auto px-4 py-6 space-y-5">

        <!-- Top Header & Back Nav -->
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('employees.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition">
                    ← Back to Staff Directory
                </a>
                <h1 class="text-xl font-black text-slate-900 dark:text-white mt-1">
                    ✏️ Edit Employee Details
                </h1>
                <p class="text-xs text-slate-500">
                    Update profile, clinical station, or override credentials for <strong>{{ $user->name }}</strong>
                </p>
            </div>
        </div>

        @if(session('message'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold">
                ✓ {{ session('message') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-semibold">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-sm">
            <form action="{{ route('employees.update', $user->id) }}" method="POST" class="space-y-4">
                @csrf

                <!-- Name -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Full Name *
                    </label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Email Address (Login Username) *
                    </label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Phone -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Phone Number
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+254 700 000 000"
                        class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Role & Department -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            System Role (Usertype) *
                        </label>
                        <select name="usertype" required
                            class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="doctor" {{ $user->usertype === 'doctor' ? 'selected' : '' }}>Medical Doctor / Clinician</option>
                            <option value="nurse" {{ $user->usertype === 'nurse' ? 'selected' : '' }}>Staff Nurse / Triage</option>
                            <option value="pharmacist" {{ $user->usertype === 'pharmacist' ? 'selected' : '' }}>Pharmacist</option>
                            <option value="lab_tech" {{ $user->usertype === 'lab_tech' ? 'selected' : '' }}>Laboratory Technologist</option>
                            <option value="cashier" {{ $user->usertype === 'cashier' ? 'selected' : '' }}>Cashier / Billing Clerk</option>
                            <option value="receptionist" {{ $user->usertype === 'receptionist' ? 'selected' : '' }}>Receptionist / Ward Clerk</option>
                            <option value="admin" {{ $user->usertype === 'admin' ? 'selected' : '' }}>Hospital Administrator</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Clinical Department
                        </label>
                        <input type="text" name="department" value="{{ old('department', $user->department) }}" placeholder="OPD, Maternity, Pharmacy, Lab, ICU"
                            class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>

                <!-- Room Number / Station -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                        Station / Room Number
                    </label>
                    <input type="text" name="room" value="{{ old('room', $user->room) }}" placeholder="e.g. Room 102 / Ward Station A"
                        class="w-full bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Admin Password Override Box -->
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-1">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Employee Password Reset (Optional)
                    </label>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-tight">
                        Leave blank to keep existing password. Provide a new password if the employee forgot their credentials.
                    </p>
                    <input type="password" name="password" placeholder="New employee password" autocomplete="new-password"
                        class="w-full mt-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Admin Authorization Card -->
                <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800/60 space-y-1">
                    <label class="block text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-200">
                        🔒 Administrator Authorization Required *
                    </label>
                    <p class="text-[11px] text-amber-700 dark:text-amber-300 leading-tight">
                        Enter <strong>your current admin password</strong> to verify and authorize these modifications.
                    </p>
                    <input type="password" name="admin_password" required placeholder="Your admin password"
                        class="w-full mt-2 bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-amber-500 outline-none">
                </div>

                <!-- Action Button -->
                <div class="pt-2">
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white font-bold text-xs py-3 rounded-xl shadow-md shadow-blue-500/20 transition cursor-pointer">
                        Authorize & Update Staff Details 💾✓
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
