@php
    $user = Auth::user();
    $role = $user?->role() ?? 'patient';

    $sections = [
        [
            'id' => 'overview',
            'label' => 'Overview',
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard', 'admin.dashboard') || request()->is('home'), 'roles' => ['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist', 'cashier', 'patient']],
            ],
        ],
        [
            'id' => 'clinical',
            'label' => 'Clinical Care',
            'items' => [
                ['label' => 'Reception & Intake', 'icon' => 'user-plus', 'route' => 'patients.index', 'active' => request()->routeIs('patients.index'), 'roles' => ['admin', 'receptionist', 'nurse', 'doctor']],
                ['label' => 'Triage Desk', 'icon' => 'heart-pulse', 'route' => 'triage.index', 'active' => request()->routeIs('triage.*'), 'roles' => ['admin', 'nurse']],
                ['label' => 'Doctor Queue', 'icon' => 'stethoscope', 'route' => 'doctor.queue', 'active' => request()->routeIs('doctor.*'), 'roles' => ['admin', 'doctor']],
                ['label' => 'Patient Records', 'icon' => 'folder-heart', 'route' => 'ehr.index', 'active' => request()->routeIs('ehr.*', 'patients.history'), 'roles' => ['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist']],
            ],
        ],
        [
            'id' => 'diagnostics',
            'label' => 'Diagnostics & Rx',
            'items' => [
                ['label' => 'Laboratory', 'icon' => 'flask-conical', 'route' => 'lab.index', 'active' => request()->routeIs('lab.*'), 'roles' => ['admin', 'lab_tech', 'doctor']],
                ['label' => 'Pharmacy & POS', 'icon' => 'pill', 'route' => 'pharmacy.index', 'active' => request()->routeIs('pharmacy.*'), 'roles' => ['admin', 'pharmacist', 'doctor']],
            ],
        ],
        [
            'id' => 'inpatient',
            'label' => 'Inpatient Care',
            'items' => [
                ['label' => 'Ward Bed Board', 'icon' => 'bed-double', 'route' => 'wards.index', 'active' => request()->routeIs('wards.index', 'wards.chart'), 'roles' => ['admin', 'doctor', 'nurse', 'receptionist']],
                ['label' => 'Shift Handover', 'icon' => 'arrow-left-right', 'route' => 'wards.handover', 'active' => request()->routeIs('wards.handover'), 'roles' => ['admin', 'doctor', 'nurse', 'receptionist']],
            ],
        ],
        [
            'id' => 'finance',
            'label' => 'Finance & Admin',
            'items' => [
                ['label' => 'Billing & Cashier', 'icon' => 'credit-card', 'route' => 'billing.index', 'active' => request()->routeIs('billing.*'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Revenue Control', 'icon' => 'shield-check', 'route' => 'revenue.index', 'active' => request()->routeIs('revenue.*'), 'roles' => ['admin']],
                ['label' => 'Staff Directory', 'icon' => 'users', 'route' => 'employees.index', 'active' => request()->routeIs('employees.*'), 'roles' => ['admin']],
            ],
        ],
    ];

    $visibleSections = [];
    foreach ($sections as $section) {
        $items = array_values(array_filter($section['items'], fn ($i) => in_array($role, $i['roles'], true)));
        if (count($items) > 0) {
            $section['items'] = $items;
            $visibleSections[] = $section;
        }
    }

    $roleLabels = [
        'admin' => 'Administrator',
        'doctor' => 'Clinician',
        'nurse' => 'Nurse',
        'receptionist' => 'Reception',
        'lab_tech' => 'Laboratory',
        'pharmacist' => 'Pharmacy',
        'cashier' => 'Cashier',
        'patient' => 'Patient',
    ];
    $roleBadge = $roleLabels[$role] ?? ucfirst($role);
@endphp

<!-- Mobile Backdrop -->
<div x-show="$store.sidebar.mobileOpen"
     x-cloak
     @click="$store.sidebar.closeMobile()"
     x-transition.opacity.duration.150ms
     class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden no-print"
     aria-hidden="true"></div>

<!-- Sidebar -->
<aside id="hms-sidebar"
       aria-label="Sidebar navigation"
       :class="[
           $store.sidebar.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
           $store.sidebar.collapsed ? 'lg:w-[76px]' : 'lg:w-64'
       ]"
       class="fixed inset-y-0 left-0 z-50 w-64 max-w-[85vw] flex flex-col shrink-0
              bg-white dark:bg-[#0F172A] border-r border-slate-200 dark:border-[#24324B]
              transition-all duration-200 ease-out no-print lg:sticky lg:top-0 lg:h-screen">

    <!-- Brand -->
    <div class="h-16 px-4 flex items-center justify-between border-b border-slate-200/80 dark:border-[#24324B] shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 focus-visible:rounded-lg">
            <x-application-logo class="w-9 h-9 shrink-0" />
            <div class="min-w-0" x-show="!$store.sidebar.collapsed" x-transition.opacity.duration.100ms>
                <span class="block font-extrabold text-sm text-slate-900 dark:text-white tracking-tight leading-none truncate">LifeCare HMIS</span>
                <span class="block text-[10px] font-semibold text-[#009688] dark:text-[#26C6DA] uppercase tracking-widest mt-1 leading-none">Enterprise Suite</span>
            </div>
        </a>

        <button type="button"
                @click="$store.sidebar.closeMobile()"
                aria-label="Close sidebar"
                class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-[#17233B] dark:text-slate-400">
            <x-icon name="x" class="w-5 h-5" />
        </button>
    </div>

    <!-- Scrollable Navigation Groups -->
    <nav class="flex-1 overflow-y-auto hms-scroll px-3 py-4 space-y-5">
        @foreach($visibleSections as $section)
            <div x-data="{ open: true }" class="space-y-1">
                @if(count($visibleSections) > 1 && $section['id'] !== 'overview')
                    <button type="button"
                            x-show="!$store.sidebar.collapsed"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 transition">
                        <span>{{ $section['label'] }}</span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" x-bind:class="open ? '' : '-rotate-90'" />
                    </button>
                @endif

                <div x-show="open || $store.sidebar.collapsed" x-transition.opacity.duration.100ms class="space-y-0.5">
                    @foreach($section['items'] as $item)
                        <a href="{{ route($item['route']) }}"
                           title="{{ $item['label'] }}"
                           @if($item['active']) aria-current="page" @endif
                           :class="$store.sidebar.collapsed ? 'justify-center px-2.5' : 'px-3'"
                           class="group relative flex items-center gap-3 py-2.5 rounded-xl text-[13px] font-medium transition duration-150
                                  {{ $item['active']
                                      ? 'bg-[#E3F2FD] dark:bg-[#1976D2]/20 text-[#1565C0] dark:text-[#64B5F6] font-semibold'
                                      : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-[#17233B] hover:text-slate-900 dark:hover:text-white' }}">
                            @if($item['active'])
                                <span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#1976D2] dark:bg-[#26C6DA]" aria-hidden="true"></span>
                            @endif
                            <x-icon :name="$item['icon']" class="w-[18px] h-[18px] shrink-0 {{ $item['active'] ? 'text-[#1976D2] dark:text-[#26C6DA]' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300' }}" />
                            <span x-show="!$store.sidebar.collapsed" class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if(in_array($role, ['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist'], true))
            <div class="pt-3 border-t border-slate-200/70 dark:border-[#24324B] space-y-0.5">
                <a href="{{ url('/manual') }}"
                   title="Operations Manual"
                   :class="$store.sidebar.collapsed ? 'justify-center px-2.5' : 'px-3'"
                   class="group flex items-center gap-3 py-2 rounded-xl text-[13px] font-medium text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-[#17233B] hover:text-slate-900 dark:hover:text-white transition">
                    <x-icon name="book-open" class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" />
                    <span x-show="!$store.sidebar.collapsed" class="truncate">Operations Manual</span>
                </a>
            </div>
        @endif
    </nav>

    <!-- User Footer Strip -->
    <div class="p-3 border-t border-slate-200/80 dark:border-[#24324B] shrink-0">
        <div :class="$store.sidebar.collapsed ? 'justify-center px-1' : 'px-2.5'"
             class="flex items-center gap-2.5 py-2 rounded-xl bg-slate-50 dark:bg-[#17233B] border border-slate-200/70 dark:border-[#24324B]">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 flex-1" title="Account settings">
                <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#1976D2] to-[#009688] text-white font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                    {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                </span>
                <span x-show="!$store.sidebar.collapsed" class="min-w-0 flex-1 leading-tight">
                    <span class="block text-xs font-bold text-slate-900 dark:text-white truncate">{{ $user?->name ?? 'User' }}</span>
                    <span class="block text-[10px] font-semibold text-[#009688] dark:text-[#26C6DA] truncate">{{ $roleBadge }}</span>
                </span>
            </a>

            <form x-show="!$store.sidebar.collapsed" method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" aria-label="Log out" title="Log out"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-[#D32F2F] dark:hover:text-red-400 hover:bg-white dark:hover:bg-[#111B2E] transition">
                    <x-icon name="log-out" class="w-4 h-4" />
                </button>
            </form>
        </div>
    </div>
</aside>
