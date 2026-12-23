<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                    Welcome, {{ Auth::user()->name }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Request outpatient appointments and access your visit summaries
                </p>
            </div>
            <span class="self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800">
                Patient Portal
            </span>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
                {{ session('message') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Request Appointment Form -->
            <section class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Book an Appointment</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Choose your preferred date and briefly describe your concern.</p>
                </div>

                <form method="POST" action="{{ route('appointments.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="appointment-date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Preferred Date *
                        </label>
                        <input id="appointment-date" type="date" name="date" required value="{{ old('date') }}" min="{{ date('Y-m-d') }}"
                               class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div>
                        <label for="appointment-time" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Preferred Time *
                        </label>
                        <input id="appointment-time" type="time" name="time" required value="{{ old('time') }}"
                               class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div>
                        <label for="appointment-reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">
                            Reason for Visit *
                        </label>
                        <textarea id="appointment-reason" name="reason" rows="3" required placeholder="e.g. Routine check-up, fever, follow-up consultation..."
                                  class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-blue-500 focus:border-blue-500">{{ old('reason') }}</textarea>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-2.5 rounded-xl transition shadow-sm">
                        Submit Appointment Request
                    </button>
                </form>
            </section>

            <!-- Appointments History -->
            <section class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Your Appointments</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Track requests and print clinical summaries</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                        {{ ($appointments ?? collect())->count() }} total
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th scope="col" class="py-3 px-5">Date &amp; Time</th>
                                <th scope="col" class="py-3 px-5">Reason</th>
                                <th scope="col" class="py-3 px-5">Status</th>
                                <th scope="col" class="py-3 px-5 text-right">Summary</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($appointments ?? [] as $appointment)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <span class="font-semibold text-slate-900 dark:text-white block">{{ $appointment->date }}</span>
                                        <span class="text-xs text-slate-500">{{ $appointment->time }}</span>
                                    </td>
                                    <td class="py-3.5 px-5 text-slate-700 dark:text-slate-300">
                                        {{ $appointment->reason }}
                                    </td>
                                    <td class="py-3.5 px-5">
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold uppercase bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800">
                                            {{ $appointment->status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-right">
                                        <a href="{{ route('print_pdf', $appointment->id) }}" target="_blank" rel="noopener"
                                           class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                            Print Slip &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-slate-500 dark:text-slate-400">
                                        You have no appointment requests yet. Use the form to schedule your first visit.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
