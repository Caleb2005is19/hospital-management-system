<button type="button"
        @click="$store.theme.toggle()"
        :aria-label="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-200 dark:border-[#24324B] bg-white dark:bg-[#17233B] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#1E2E4A] hover:text-[#1976D2] dark:hover:text-[#26C6DA] transition']) }}>
    <x-icon name="moon" class="w-4 h-4" x-show="!$store.theme.dark" />
    <x-icon name="sun" class="w-4 h-4" x-show="$store.theme.dark" x-cloak />
</button>
