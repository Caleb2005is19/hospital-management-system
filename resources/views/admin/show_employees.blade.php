<x-app-layout>
    <div class="space-y-6 max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-6"
         x-data="{ 
            deleteModal: false, 
            deleteAction: '', 
            staffName: '',
            confirmDelete(action, name) {
                this.deleteAction = action;
                this.staffName = name;
                this.deleteModal = true;
            }
         }">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('wards.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition">
                    ← Back to Ward Hub
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white mt-1">
                    👥 Hospital Staff & Personnel
                </h1>
                <p class="text-xs text-slate-500">
                    Manage active clinician roles, departmental postings, and account credentials.
                </p>
            </div>
            <div>
                <a href="{{ route('employees.create') }}"
                    class="inline-flex items-center justify-center w-full sm:w-auto px-4 py-2.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-500 text-white shadow-sm shadow-blue-500/20 transition cursor-pointer">
                    + Add New Employee 👤
                </a>
            </div>
        </div>

        <!-- Alert Notifications -->
        @if (session()->has('message'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold">
                ✓ {{ session()->get('message') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-semibold">
                ⚠️ {{ session()->get('error') }}
            </div>
        @endif

        <!-- Mobile Card View -->
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @forelse ($employees as $employee)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white text-sm">{{ $employee->name }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">{{ $employee->email }}</p>
                        </div>
                        @php
                            $roleBadges = [
                                'doctor'          => 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800',
                                'nurse'           => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800',
                                'nurse_in_charge' => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800',
                                'pharmacist'      => 'bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-400 border-teal-200 dark:border-teal-800',
                                'lab_tech'        => 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800',
                                'receptionist'    => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                'admin'           => 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-400 border-purple-200 dark:border-purple-800',
                            ];
                            $badge = $roleBadges[$employee->usertype] ?? 'bg-slate-100 dark:bg-slate-800 text-slate-600 border-slate-300';
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badge }}">
                            {{ str_replace('_', ' ', $employee->usertype) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[11px] pt-1 border-t border-slate-100 dark:border-slate-800/80">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Department</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $employee->department ?: 'N/A' }}</span>
                            @if($employee->room)
                                <span class="text-slate-400 block text-[10px]">Room: {{ $employee->room }}</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Contact</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $employee->phone ?: '—' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800/80">
                        <a href="{{ route('employees.edit', $employee->id) }}"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                            ✏️ Edit
                        </a>
                        @if($employee->id !== auth()->id())
                            <button type="button"
                                @click="confirmDelete('{{ route('employees.delete', $employee->id) }}', '{{ addslashes($employee->name) }}')"
                                class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 text-xs font-bold transition cursor-pointer">
                                🗑️ Delete
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-slate-400 text-xs">
                    No hospital employees found.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Staff Member</th>
                            <th class="px-5 py-3.5 font-bold">System Role</th>
                            <th class="px-5 py-3.5 font-bold">Department</th>
                            <th class="px-5 py-3.5 font-bold">Contact</th>
                            <th class="px-5 py-3.5 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-slate-800 dark:text-slate-200">
                        @forelse ($employees as $employee)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900 dark:text-white text-xs">{{ $employee->name }}</p>
                                    <p class="text-[11px] text-slate-400 font-mono">{{ $employee->email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $roleBadges = [
                                            'doctor'          => 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800',
                                            'nurse'           => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800',
                                            'nurse_in_charge' => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800',
                                            'pharmacist'      => 'bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-400 border-teal-200 dark:border-teal-800',
                                            'lab_tech'        => 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800',
                                            'receptionist'    => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                            'admin'           => 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-400 border-purple-200 dark:border-purple-800',
                                        ];
                                        $badge = $roleBadges[$employee->usertype] ?? 'bg-slate-100 dark:bg-slate-800 text-slate-600 border-slate-300';
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badge }}">
                                        {{ str_replace('_', ' ', $employee->usertype) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900 dark:text-slate-200">{{ $employee->department ?: 'N/A' }}</p>
                                    <p class="text-[11px] text-slate-400">Room: {{ $employee->room ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $employee->phone ?: '—' }}
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('employees.edit', $employee->id) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                                        Edit
                                    </a>
                                    @if($employee->id !== auth()->id())
                                        <button type="button"
                                            @click="confirmDelete('{{ route('employees.delete', $employee->id) }}', '{{ addslashes($employee->name) }}')"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 text-xs font-bold hover:bg-rose-100 transition cursor-pointer ml-1.5">
                                            Delete
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                                    No hospital employees found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Delete Security Confirmation Modal -->
        <div x-cloak x-show="deleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="deleteModal = false" class="w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-2xl space-y-4 text-xs">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 flex items-center justify-center text-rose-600 text-base font-bold">
                        ⚠️
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm">Authorize Staff Deletion</h3>
                        <p class="text-slate-500 text-[11px]">Action cannot be undone.</p>
                    </div>
                </div>

                <p class="text-slate-600 dark:text-slate-300">
                    You are removing <strong class="text-slate-900 dark:text-white" x-text="staffName"></strong> from the system. Enter your admin password to confirm.
                </p>

                <form :action="deleteAction" method="POST" class="space-y-3">
                    @csrf
                    @method('DELETE')
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase text-[10px] tracking-wider mb-1">
                            Your Admin Password *
                        </label>
                        <input type="password" name="admin_password" required placeholder="••••••••"
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-rose-500 outline-none">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="deleteModal = false" class="px-3.5 py-2 rounded-xl text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 text-xs font-semibold">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow transition cursor-pointer">
                            Confirm & Remove
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
