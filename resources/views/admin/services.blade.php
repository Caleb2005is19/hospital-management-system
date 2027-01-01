<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Service Catalogue &amp; Pricing</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage billable consultations, lab investigations, procedures, and ward charges across the hospital
                </p>
            </div>
            <button type="button" @click="$dispatch('open-service-create')" class="hms-btn-primary self-start sm:self-auto">
                <x-icon name="plus" class="w-4 h-4" />
                Add Service Item
            </button>
        </div>
    </x-slot>

    <div class="space-y-5"
         x-data="{
            createModal: false,
            editModal: false,
            editUrl: '',
            editItem: { code: '', name: '', category: '', department: '', unit_price: 0, cost_price: 0, is_active: true },
            openEdit(url, item) {
                this.editUrl = url;
                this.editItem = item;
                this.editModal = true;
            }
         }"
         @open-service-create.window="createModal = true">

        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if($errors->any())
            <div role="alert" class="hms-alert-error"><x-icon name="alert-triangle" class="w-4 h-4 shrink-0" /><span>{{ $errors->first() }}</span></div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Items</span><p class="text-2xl font-bold mt-1 tabular-nums">{{ $summary['total'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-[#2E7D32] dark:text-emerald-400">Active</span><p class="text-2xl font-bold text-[#2E7D32] dark:text-emerald-400 mt-1 tabular-nums">{{ $summary['active'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Disabled</span><p class="text-2xl font-bold text-[#B26A00] dark:text-amber-400 mt-1 tabular-nums">{{ $summary['inactive'] }}</p></div>
            <div class="hms-card p-4"><span class="text-[11px] font-bold uppercase tracking-wider text-[#1976D2] dark:text-[#64B5F6]">Departments</span><p class="text-2xl font-bold text-[#1976D2] dark:text-[#64B5F6] mt-1 tabular-nums">{{ $summary['departments'] }}</p></div>
        </div>

        <form method="GET" action="{{ route('admin.services.index') }}" class="hms-card p-4 flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input type="search" name="search" value="{{ $search }}" placeholder="Search code, service name, or department..." class="hms-input pl-10 py-2">
            </div>
            <select name="category" class="hms-select py-2 md:w-44">
                <option value="all" @selected($category === 'all')>All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="status" class="hms-select py-2 md:w-36">
                <option value="all" @selected($status === 'all')>All Status</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Disabled</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="hms-btn-primary py-2">Filter</button>
                @if($search !== '' || $category !== 'all' || $status !== 'all')
                    <a href="{{ route('admin.services.index') }}" class="hms-btn-secondary py-2">Reset</a>
                @endif
            </div>
        </form>

        <section class="hms-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th class="hms-th">Code</th>
                            <th class="hms-th">Service Name</th>
                            <th class="hms-th">Category / Dept</th>
                            <th class="hms-th text-right">Unit Price</th>
                            <th class="hms-th text-right">Cost Price</th>
                            <th class="hms-th">Status</th>
                            <th class="hms-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                        @forelse($services as $svc)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                <td class="hms-td font-mono text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6]">{{ $svc->code }}</td>
                                <td class="hms-td font-semibold text-slate-900 dark:text-white">{{ $svc->name }}</td>
                                <td class="hms-td text-xs"><span class="hms-badge-neutral">{{ $svc->category }}</span> <span class="text-slate-500 ml-1">{{ $svc->department }}</span></td>
                                <td class="hms-td text-right font-mono font-semibold text-xs tabular-nums">KES {{ number_format((float) $svc->unit_price, 2) }}</td>
                                <td class="hms-td text-right font-mono text-xs text-slate-500 tabular-nums">KES {{ number_format((float) $svc->cost_price, 2) }}</td>
                                <td class="hms-td">
                                    <span class="{{ $svc->is_active ? 'hms-badge-success' : 'hms-badge-warning' }}">{{ $svc->is_active ? 'Active' : 'Disabled' }}</span>
                                </td>
                                <td class="hms-td text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <button type="button"
                                                @click="openEdit({{ \Illuminate\Support\Js::from(route('admin.services.update', $svc->id)) }}, {{ \Illuminate\Support\Js::from(['code' => $svc->code, 'name' => $svc->name, 'category' => $svc->category, 'department' => $svc->department, 'unit_price' => (float) $svc->unit_price, 'cost_price' => (float) $svc->cost_price, 'is_active' => (bool) $svc->is_active]) }})"
                                                class="hms-btn-secondary py-1 px-2.5">Edit</button>
                                        <form method="POST" action="{{ route('admin.services.toggle', $svc->id) }}">
                                            @csrf
                                            <button type="submit" class="{{ $svc->is_active ? 'hms-btn-danger-soft' : 'hms-btn-teal' }} py-1 px-2.5">
                                                {{ $svc->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500">No services found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($services->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 dark:border-[#24324B]">{{ $services->links() }}</div>
            @endif
        </section>

        <!-- Create Modal -->
        <div x-cloak x-show="createModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="createModal = false" @keydown.escape.window="createModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
                    <h3 class="text-base font-bold">Add Catalogue Service</h3>
                    <button type="button" @click="createModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" action="{{ route('admin.services.store') }}" class="space-y-3">
                    @csrf
                    <div><label class="hms-label">Service Code *</label><input type="text" name="code" required placeholder="e.g. SRV-CONS-004" class="hms-input uppercase font-mono"></div>
                    <div><label class="hms-label">Service Name *</label><input type="text" name="name" required placeholder="e.g. Pediatric Review" class="hms-input"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Category *</label><input type="text" name="category" required placeholder="Consultation" class="hms-input"></div>
                        <div><label class="hms-label">Department *</label><input type="text" name="department" required placeholder="OPD" class="hms-input"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Unit Price (KES) *</label><input type="number" step="0.01" min="0" name="unit_price" required class="hms-input"></div>
                        <div><label class="hms-label">Cost Price (KES)</label><input type="number" step="0.01" min="0" name="cost_price" value="0" class="hms-input"></div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-primary">Add Service</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Modal -->
        <div x-cloak x-show="editModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="editModal = false" @keydown.escape.window="editModal = false" class="w-full max-w-md hms-card p-6 space-y-4 shadow-2xl">
                <div class="flex justify-between pb-3 border-b border-slate-200 dark:border-[#24324B]">
                    <div><h3 class="text-base font-bold">Edit Service Pricing</h3><p class="text-xs font-mono text-[#1976D2]" x-text="editItem.code"></p></div>
                    <button type="button" @click="editModal = false" aria-label="Close"><x-icon name="x" class="w-4 h-4" /></button>
                </div>
                <form method="POST" :action="editUrl" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div><label class="hms-label">Service Name *</label><input type="text" name="name" x-model="editItem.name" required class="hms-input"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Category *</label><input type="text" name="category" x-model="editItem.category" required class="hms-input"></div>
                        <div><label class="hms-label">Department *</label><input type="text" name="department" x-model="editItem.department" required class="hms-input"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="hms-label">Unit Price (KES) *</label><input type="number" step="0.01" min="0" name="unit_price" x-model="editItem.unit_price" required class="hms-input"></div>
                        <div><label class="hms-label">Cost Price (KES)</label><input type="number" step="0.01" min="0" name="cost_price" x-model="editItem.cost_price" class="hms-input"></div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editModal = false" class="hms-btn-secondary">Cancel</button>
                        <button type="submit" class="hms-btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
