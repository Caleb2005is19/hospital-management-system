@php
    $user = Auth::user();
    $role = $user?->role() ?? 'patient';

    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard', 'admin.dashboard') || request()->is('home'),
            'roles' => ['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist', 'cashier', 'patient'],
        ],
        [
            'label' => 'Reception',
            'route' => 'patients.index',
            'active' => request()->routeIs('patients.index'),
            'roles' => ['admin', 'receptionist', 'nurse', 'doctor'],
        ],
        [
            'label' => 'Triage',
            'route' => 'triage.index',
            'active' => request()->routeIs('triage.*'),
            'roles' => ['admin', 'nurse'],
        ],
        [
            'label' => 'Doctor',
            'route' => 'doctor.queue',
            'active' => request()->routeIs('doctor.*'),
            'roles' => ['admin', 'doctor'],
        ],
        [
            'label' => 'Lab',
            'route' => 'lab.index',
            'active' => request()->routeIs('lab.*'),
            'roles' => ['admin', 'lab_tech', 'doctor'],
        ],
        [
            'label' => 'Pharmacy',
            'route' => 'pharmacy.index',
            'active' => request()->routeIs('pharmacy.*'),
            'roles' => ['admin', 'pharmacist', 'doctor'],
        ],
        [
            'label' => 'Wards',
            'route' => 'wards.index',
            'active' => request()->routeIs('wards.*'),
            'roles' => ['admin', 'doctor', 'nurse', 'receptionist'],
        ],
        [
            'label' => 'Records',
            'route' => 'ehr.index',
            'active' => request()->routeIs('ehr.*', 'patients.history'),
            'roles' => ['admin', 'doctor', 'nurse', 'receptionist', 'lab_tech', 'pharmacist'],
        ],
        [
            'label' => 'Billing',
            'route' => 'billing.index',
            'active' => request()->routeIs('billing.*'),
            'roles' => ['admin', 'cashier'],
        ],
        [
            'label' => 'Revenue',
            'route' => 'revenue.index',
            'active' => request()->routeIs('revenue.*'),
            'roles' => ['admin'],
            'accent' => true,
        ],
    ];

    $visibleNav = array_values(array_filter($navItems, fn ($item) => in_array($role, $item['roles'], true)));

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

<nav x-data="{ open: false }"
     aria-label="Primary navigation"
     class="bg-slate-900 text-slate-100 border-b border-slate-800/90 sticky top-0 z-50 shadow-sm no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">

            <!-- Brand Logo -->
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0 group focus-visible:rounded-lg">
                    <x-application-logo class="w-9 h-9 transition-transform group-hover:scale-105" />
                    <div class="flex flex-col">
                        <span class="font-extrabold text-sm text-white tracking-tight leading-none">LifeCare HMIS</span>
                        <span class="text-[10px] text-teal-400 font-semibold uppercase tracking-widest mt-0.5 leading-none">Clinical Platform</span>
                    </div>
                </a>

                <!-- Desktop Role-Aware Navigation -->
                <div class="hidden xl:flex items-center gap-0.5 text-xs font-semibold">
                    @foreach($visibleNav as $item)
                        @php $isAccent = $item['accent'] ?? false; @endphp
                        <a href="{{ route($item['route']) }}"
                           @if($item['active']) aria-current="page" @endif
                           class="px-2.5 py-2 rounded-lg transition whitespace-nowrap
                                  {{ $item['active']
                                      ? ($isAccent ? 'bg-indigo-600 text-white shadow-sm' : 'bg-blue-600 text-white shadow-sm')
                                      : ($isAccent ? 'text-indigo-300 hover:bg-slate-800 hover:text-indigo-200' : 'text-slate-300 hover:bg-slate-800 hover:text-white') }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Right Desktop Controls -->
            <div class="hidden xl:flex items-center gap-3 shrink-0">
                @if($role === 'admin' && Route::has('employees.index'))
                    <a href="{{ route('employees.index') }}"
                       @if(request()->routeIs('employees.*')) aria-current="page" @endif
                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition
                              {{ request()->routeIs('employees.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Staff
                    </a>
                @endif

                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-700/80">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1 hover:bg-slate-800 transition" aria-label="Account profile for {{ $user?->name }}">
                        <span class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-teal-500 text-white font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                            {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                        </span>
                        <span class="flex flex-col text-left leading-tight">
                            <span class="text-xs font-bold text-white max-w-[130px] truncate">{{ $user?->name ?? 'User' }}</span>
                            <span class="text-[10px] font-semibold text-teal-400">{{ $roleBadge }}</span>
                        </span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                aria-label="Log out"
                                title="Log out"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-300 hover:bg-slate-800 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Mobile / Tablet Toggle -->
            <div class="flex xl:hidden items-center gap-2">
                <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-800 text-teal-300 border border-slate-700">
                    {{ $roleBadge }}
                </span>
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-controls="mobile-nav-menu"
                        aria-label="Toggle navigation menu"
                        class="p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path x-show="!open" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="open" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile / Tablet Accordion Menu -->
    <div id="mobile-nav-menu"
         x-show="open"
         x-cloak
         x-transition.opacity.duration.150ms
         class="xl:hidden border-t border-slate-800 bg-slate-900 px-4 pt-3 pb-5 space-y-3">

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-sm font-semibold">
            @foreach($visibleNav as $item)
                @php $isAccent = $item['accent'] ?? false; @endphp
                <a href="{{ route($item['route']) }}"
                   @if($item['active']) aria-current="page" @endif
                   class="px-3 py-2.5 rounded-xl transition
                          {{ $item['active']
                              ? ($isAccent ? 'bg-indigo-600 text-white' : 'bg-blue-600 text-white')
                              : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach

            @if($role === 'admin' && Route::has('employees.index'))
                <a href="{{ route('employees.index') }}"
                   @if(request()->routeIs('employees.*')) aria-current="page" @endif
                   class="px-3 py-2.5 rounded-xl transition
                          {{ request()->routeIs('employees.*') ? 'bg-blue-600 text-white' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                    Staff Directory
                </a>
            @endif
        </div>

        <div class="pt-3 border-t border-slate-800 flex items-center justify-between gap-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-500 to-teal-500 text-white font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                    {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-bold text-white truncate">{{ $user?->name ?? 'User' }}</span>
                    <span class="block text-xs text-slate-400 truncate">{{ $roleBadge }} &bull; {{ $user?->email }}</span>
                </span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="px-3 py-2 rounded-lg text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 hover:bg-rose-500/25 transition">
                    Log Out
                </button>
            </form>
        </div>
    </div>
</nav>
