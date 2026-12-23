<x-app-layout>
    <div class="max-w-4xl mx-auto py-6 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-slate-800 dark:text-white">Edit Employee Profile</h1>
            <a href="{{ route('employees.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">
                ← Back to Staff Directory
            </a>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
            <form method="POST" action="{{ route('employees.update', $employee->id ?? $user->id) }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $employee->name ?? $user->name) }}" required
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $employee->email ?? $user->email) }}" required
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Role</label>
                    <select name="role" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-blue-500 outline-none">
                        @foreach(['admin' => 'Admin', 'doctor' => 'Doctor', 'nurse' => 'Nurse', 'receptionist' => 'Receptionist', 'lab' => 'Lab Technician', 'pharmacy' => 'Pharmacist', 'cashier' => 'Cashier'] as $value => $label)
                            <option value="{{ $value }}" {{ (old('role', $employee->role ?? $user->role) == $value) ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-4 flex justify-end gap-3">
                    <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        Cancel
                    </a>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-500 text-white shadow-md shadow-blue-500/20">
                        Update Employee
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
