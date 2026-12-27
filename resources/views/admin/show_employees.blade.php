<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Hospital Staff &amp; Personnel</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage active clinician roles, departmental postings, and access credentials
                </p>
            </div>
            <a href="{{ route('employees.create') }}" class="hms-btn-primary self-start sm:self-auto">
                <x-icon name="user-plus" class="w-4 h-4" />
                Add Staff Member
            </a>
        </div>
    </x-slot>

    <div class="space-y-5"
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

        @if (session()->has('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session()->get('message') }}</span>
            </div>
        @endif

        @if (session()->has('error'))
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ session()->get('error') }}</span>
            </div>
        @endif

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Staff Member</th>
                            <th scope="col" class="hms-th">Role</th>
                            <th scope="col" class="hms-th">Department / Room</th>
                            <th scope="col" class="hms-th">Contact</th>
                            <th scope="col" class="hms-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse ($employees as $employee)
                            @php
                                $badge = match($employee->usertype) {
                                    'doctor' => 'hms-badge-blue',
                                    'nurse' => 'hms-badge-teal',
                                    'pharmacist' => 'hms-badge-cyan',
                                    'lab_tech' => 'hms-badge-warning',
                                    'cashier' => 'hms-badge-success',
                                    'admin' => 'hms-badge-danger',
                                    default => 'hms-badge-neutral',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $employee->name }}</span>
                                    <span class="text-xs font-mono text-slate-500">{{ $employee->email }}</span>
                                </td>
                                <td class="hms-td">
                                    <span class="{{ $badge }} uppercase text-[10px]">{{ str_replace('_', ' ', $employee->usertype) }}</span>
                                </td>
                                <td class="hms-td text-xs">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block">{{ $employee->department ?: 'Unassigned' }}</span>
                                    <span class="text-slate-500">Room: {{ $employee->room ?: '—' }}</span>
                                </td>
                                <td class="hms-td font-mono text-xs tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ $employee->phone ?: '—' }}
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('employees.edit', $employee->id) }}" class="hms-btn-secondary py-1.5 px-3">
                                            <x-icon name="edit-3" class="w-3.5 h-3.5" />
                                            Edit
                                        </a>
                                        @if($employee->id !== auth()->id())
                                            <button type="button"
                                                    @click="confirmDelete({{ \Illuminate\Support\Js::from(route('employees.delete', $employee->id)) }}, {{ \Illuminate\Support\Js::from($employee->name) }})"
                                                    class="hms-btn-danger-soft py-1.5 px-3">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                                Remove
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500">No hospital employees found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Delete Confirmation Modal -->
        <div x-cloak x-show="deleteModal" role="dialog" aria-modal="true" aria-labelledby="delete-staff-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="deleteModal = false" @keydown.escape.window="deleteModal = false"
                 class="w-full max-w-sm hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-[#FFEBEE] dark:bg-red-950/50 text-[#D32F2F] dark:text-red-400 flex items-center justify-center shrink-0">
                        <x-icon name="alert-triangle" class="w-5 h-5" />
                    </span>
                    <div>
                        <h3 id="delete-staff-title" class="font-bold text-slate-900 dark:text-white text-sm">Authorize Staff Removal</h3>
                        <p class="text-xs text-slate-500">This action cannot be undone.</p>
                    </div>
                </div>

                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Removing <strong class="text-slate-900 dark:text-white" x-text="staffName"></strong>. Enter your administrator password to confirm.
                </p>

                <form :action="deleteAction" method="POST" class="space-y-3">
                    @csrf
                    @method('DELETE')
                    <div>
                        <label for="del-admin-pw" class="hms-label">Your Admin Password *</label>
                        <input id="del-admin-pw" type="password" name="admin_password" required class="hms-input">
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="deleteModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-danger">Confirm Removal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
