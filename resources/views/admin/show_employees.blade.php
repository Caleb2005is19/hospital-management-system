<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Staff Directory &amp; Access Control</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage active clinicians, roles, session access, and safe deactivation that preserves clinical audit history
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.security.index') }}" class="hms-btn-secondary">
                    <x-icon name="lock" class="w-4 h-4" />
                    Security &amp; Audit
                </a>
                <a href="{{ route('employees.create') }}" class="hms-btn-primary">
                    <x-icon name="user-plus" class="w-4 h-4" />
                    Add Staff Member
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5"
         x-data="{
            actionModal: false,
            actionMode: 'deactivate',
            actionUrl: '',
            staffName: '',
            openAction(mode, url, name) {
                this.actionMode = mode;
                this.actionUrl = url;
                this.staffName = name;
                this.actionModal = true;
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

        <!-- Summary KPI Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Active Staff</span>
                <p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">{{ $activeCount }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Deactivated</span>
                <p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">{{ $inactiveCount }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Administrators</span>
                <p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $roleCounts->get('admin', 0) }}</p>
            </div>
            <div class="hms-card p-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Clinical Staff</span>
                <p class="text-2xl font-bold text-[#009688] dark:text-[#26C6DA] mt-1 tabular-nums">
                    {{ $roleCounts->get('doctor', 0) + $roleCounts->get('nurse', 0) + $roleCounts->get('lab_tech', 0) + $roleCounts->get('pharmacist', 0) }}
                </p>
            </div>
        </div>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('employees.index') }}" class="hms-card p-4 flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <label for="staff-search" class="sr-only">Search staff</label>
                <input id="staff-search" type="search" name="search" value="{{ $search }}" placeholder="Search name, email, phone, or department..." class="hms-input pl-10 py-2">
            </div>
            <select name="role" aria-label="Filter by role" class="hms-select py-2 md:w-44">
                <option value="all" @selected($roleFilter === 'all')>All Roles</option>
                @foreach(['admin' => 'Administrator', 'doctor' => 'Doctor', 'nurse' => 'Nurse', 'lab_tech' => 'Lab Tech', 'pharmacist' => 'Pharmacist', 'cashier' => 'Cashier', 'receptionist' => 'Receptionist'] as $rk => $rv)
                    <option value="{{ $rk }}" @selected($roleFilter === $rk)>{{ $rv }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by status" class="hms-select py-2 md:w-36">
                <option value="all" @selected($statusFilter === 'all')>All Status</option>
                <option value="active" @selected($statusFilter === 'active')>Active</option>
                <option value="inactive" @selected($statusFilter === 'inactive')>Deactivated</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="hms-btn-primary py-2">Filter</button>
                @if($search !== '' || $roleFilter !== 'all' || $statusFilter !== 'all')
                    <a href="{{ route('employees.index') }}" class="hms-btn-secondary py-2">Reset</a>
                @endif
            </div>
        </form>

        <!-- Staff Table -->
        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="hms-th">Staff Member</th>
                            <th scope="col" class="hms-th">Role &amp; Dept</th>
                            <th scope="col" class="hms-th">Status</th>
                            <th scope="col" class="hms-th">Last Login / Sessions</th>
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
                                $sessions = $sessionCounts->get($employee->id, 0);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition {{ ! $employee->isActive() ? 'opacity-75' : '' }}">
                                <td class="hms-td">
                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $employee->name }}</span>
                                    <span class="text-xs font-mono text-slate-500 block">{{ $employee->email }}</span>
                                    @if($employee->phone)
                                        <span class="text-xs text-slate-500 tabular-nums">{{ $employee->phone }}</span>
                                    @endif
                                </td>
                                <td class="hms-td text-xs space-y-1">
                                    <span class="{{ $badge }} uppercase text-[10px]">{{ str_replace('_', ' ', $employee->usertype) }}</span>
                                    <span class="block text-slate-600 dark:text-slate-300">{{ $employee->department ?: 'Unassigned' }}{{ $employee->room ? ' · Rm ' . $employee->room : '' }}</span>
                                </td>
                                <td class="hms-td text-xs">
                                    @if($employee->isActive())
                                        <span class="hms-badge-success">Active</span>
                                    @else
                                        <span class="hms-badge-warning">Deactivated</span>
                                        @if($employee->deactivation_reason)
                                            <span class="block text-[11px] text-slate-500 mt-1 max-w-[180px] truncate" title="{{ $employee->deactivation_reason }}">{{ $employee->deactivation_reason }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="hms-td text-xs text-slate-600 dark:text-slate-300">
                                    <span class="block">{{ $employee->last_login_at ? $employee->last_login_at->diffForHumans() : 'Never signed in' }}</span>
                                    @if($sessions > 0)
                                        <span class="hms-badge-cyan text-[10px] mt-1 tabular-nums">{{ $sessions }} active session{{ $sessions === 1 ? '' : 's' }}</span>
                                    @endif
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('employees.edit', $employee->id) }}" class="hms-btn-secondary py-1.5 px-2.5" title="Edit profile & role">
                                            <x-icon name="edit-3" class="w-3.5 h-3.5" />
                                            Edit
                                        </a>

                                        @if($employee->id !== auth()->id())
                                            @if($sessions > 0)
                                                <form method="POST" action="{{ route('employees.sessions.revoke', $employee->id) }}">
                                                    @csrf
                                                    <button type="submit" class="hms-btn-secondary py-1.5 px-2.5" title="Force sign out from all devices">
                                                        <x-icon name="log-out" class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>
                                            @endif

                                            @if($employee->isActive())
                                                <button type="button"
                                                        @click="openAction('deactivate', {{ \Illuminate\Support\Js::from(route('employees.deactivate', $employee->id)) }}, {{ \Illuminate\Support\Js::from($employee->name) }})"
                                                        class="hms-btn-secondary py-1.5 px-2.5 text-[#B26A00] dark:text-amber-400">
                                                    Deactivate
                                                </button>
                                            @else
                                                <button type="button"
                                                        @click="openAction('reactivate', {{ \Illuminate\Support\Js::from(route('employees.reactivate', $employee->id)) }}, {{ \Illuminate\Support\Js::from($employee->name) }})"
                                                        class="hms-btn-teal py-1.5 px-2.5">
                                                    Reactivate
                                                </button>
                                            @endif

                                            <button type="button"
                                                    @click="openAction('delete', {{ \Illuminate\Support\Js::from(route('employees.delete', $employee->id)) }}, {{ \Illuminate\Support\Js::from($employee->name) }})"
                                                    class="hms-btn-danger-soft py-1.5 px-2.5"
                                                    title="Delete unused account">
                                                <x-icon name="trash-2" class="w-3.5 h-3.5" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500">No staff accounts match your filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Unified Authorization Modal (Deactivate / Reactivate / Delete) -->
        <div x-cloak x-show="actionModal" role="dialog" aria-modal="true" aria-labelledby="staff-action-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="actionModal = false" @keydown.escape.window="actionModal = false"
                 class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                          :class="actionMode === 'reactivate' ? 'bg-[#E0F2F1] text-[#009688] dark:bg-teal-950/50 dark:text-teal-400' : (actionMode === 'deactivate' ? 'bg-[#FFF8E1] text-[#B26A00] dark:bg-amber-950/50 dark:text-amber-400' : 'bg-[#FFEBEE] text-[#D32F2F] dark:bg-red-950/50 dark:text-red-400')">
                        <x-icon name="lock" class="w-5 h-5" />
                    </span>
                    <div class="flex-1">
                        <h3 id="staff-action-title" class="font-bold text-slate-900 dark:text-white text-base"
                            x-text="actionMode === 'deactivate' ? 'Deactivate Staff Account' : (actionMode === 'reactivate' ? 'Reactivate Staff Account' : 'Delete Unused Account')"></h3>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="staffName"></p>
                    </div>
                    <button type="button" @click="actionModal = false" aria-label="Close" class="p-1 text-slate-400 hover:text-slate-700"><x-icon name="x" class="w-4 h-4" /></button>
                </div>

                <p class="text-xs text-slate-600 dark:text-slate-300" x-show="actionMode === 'deactivate'">
                    Blocks sign-in immediately and ends all active sessions while <strong>preserving all historical clinical &amp; billing records</strong>.
                </p>
                <p class="text-xs text-slate-600 dark:text-slate-300" x-show="actionMode === 'reactivate'">
                    Restores sign-in access for this staff member with their existing role and permissions.
                </p>
                <p class="text-xs text-slate-600 dark:text-slate-300" x-show="actionMode === 'delete'">
                    Only succeeds if this account has <strong>no linked clinical or financial records</strong>. Otherwise, use Deactivate.
                </p>

                <form :action="actionUrl" method="POST" class="space-y-3">
                    @csrf
                    <template x-if="actionMode === 'delete'">
                        <input type="hidden" name="_method" value="DELETE">
                    </template>

                    <div x-show="actionMode === 'deactivate'">
                        <label for="deact-reason" class="hms-label">Reason for Deactivation</label>
                        <input id="deact-reason" type="text" name="deactivation_reason" placeholder="e.g. End of contract, leave, role transition" class="hms-input">
                    </div>

                    <div>
                        <label for="modal-admin-pw" class="hms-label">Your Administrator Password *</label>
                        <input id="modal-admin-pw" type="password" name="admin_password" required class="hms-input">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="actionModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit"
                                :class="actionMode === 'reactivate' ? 'hms-btn-teal' : (actionMode === 'delete' ? 'hms-btn-danger' : 'hms-btn-primary')"
                                x-text="actionMode === 'deactivate' ? 'Confirm Deactivation' : (actionMode === 'reactivate' ? 'Confirm Reactivation' : 'Attempt Delete')"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
