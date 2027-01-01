<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="hms-page-title">Suites & Module Registry</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure standard (Clinic, Large Hospital) and Custom Suites without changing source code</p>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ openNew: false }">
        @if(session('message'))
            <div role="status" class="hms-alert-success"><x-icon name="check-circle" class="w-4 h-4 shrink-0" /><span>{{ session('message') }}</span></div>
        @endif
        @if($errors->any())
            <div role="alert" class="hms-alert-danger">
                <div>
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="button" @click="openNew = !openNew" class="hms-btn-primary text-xs">
                <x-icon name="plus" class="w-4 h-4" /> Create Custom Suite
            </button>
        </div>

        <form x-show="openNew" x-cloak action="{{ route('platform.suites.store') }}" method="POST" class="hms-card p-6 space-y-4">
            @csrf
            <h2 class="hms-section-title text-base">New Custom Suite</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="hms-label">Suite Name *</label>
                    <input type="text" name="name" required class="hms-input text-sm" placeholder="e.g. Medium Maternity Hospital Suite">
                </div>
                <div>
                    <label class="hms-label">Slug *</label>
                    <input type="text" name="slug" required class="hms-input text-sm font-mono" placeholder="e.g. medium-maternity">
                </div>
                <div class="md:col-span-2">
                    <label class="hms-label">Description</label>
                    <input type="text" name="description" class="hms-input text-sm">
                </div>
            </div>

            <div class="space-y-4">
                @foreach($groupedModules as $category => $mods)
                    <div>
                        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">{{ $category }}</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                            @foreach($mods as $mod)
                                <label class="flex items-center gap-2 text-xs p-2 rounded-lg border border-slate-200 dark:border-[#24324B]">
                                    <input type="checkbox" name="modules[]" value="{{ $mod['key'] }}" class="rounded border-slate-300 text-[#1976D2]">
                                    <span>{{ $mod['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="auto_deps" value="1" checked class="rounded border-slate-300">
                Automatically include required module dependencies
            </label>

            <div class="flex justify-end gap-2">
                <button type="button" @click="openNew = false" class="hms-btn-secondary text-xs">Cancel</button>
                <button type="submit" class="hms-btn-teal text-xs">Create Suite</button>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-5">
            @foreach($suites as $suite)
                @php $keys = $suite->modules->pluck('module_key')->all(); @endphp
                <section class="hms-card p-6" x-data="{ editing: false }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="hms-section-title text-base">{{ $suite->name }}</h2>
                                <span class="font-mono text-[10px] px-2 py-0.5 rounded bg-slate-100 dark:bg-[#17233B] text-slate-500">{{ $suite->slug }}</span>
                                @if($suite->is_system)
                                    <span class="hms-badge-blue">Standard</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1">{{ $suite->description }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="hms-badge-success">{{ $suite->hospitals_count }} hospital(s)</span>
                            <button type="button" @click="editing = !editing" class="hms-btn-secondary py-1 px-3 text-xs">Edit Modules</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5" x-show="!editing">
                        @foreach($keys as $key)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-[#17233B] text-slate-700 dark:text-slate-300">
                                {{ \App\Support\ModuleRegistry::label($key) }}
                            </span>
                        @endforeach
                    </div>

                    <form x-show="editing" x-cloak action="{{ route('platform.suites.update', $suite->id) }}" method="POST" class="mt-4 pt-4 border-t border-slate-200 dark:border-[#24324B] space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <input type="text" name="name" value="{{ $suite->name }}" required class="hms-input text-xs">
                            <input type="text" name="description" value="{{ $suite->description }}" class="hms-input text-xs">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                            @foreach(\App\Support\ModuleRegistry::all() as $mod)
                                <label class="flex items-center gap-2 text-xs p-2 rounded-lg border border-slate-200 dark:border-[#24324B]">
                                    <input type="checkbox" name="modules[]" value="{{ $mod['key'] }}" @checked(in_array($mod['key'], $keys, true)) class="rounded border-slate-300 text-[#1976D2]">
                                    <span>{{ $mod['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="editing = false" class="hms-btn-secondary py-1 px-3 text-xs">Cancel</button>
                            <button type="submit" class="hms-btn-primary py-1 px-4 text-xs">Save Suite</button>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
