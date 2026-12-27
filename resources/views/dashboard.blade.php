<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="hms-page-title">Welcome, {{ Auth::user()->name }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Request outpatient appointments and download your visit summaries
                </p>
            </div>
            <span class="hms-badge-teal self-start sm:self-auto">Patient Portal</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('message'))
            <div role="status" class="hms-alert-success">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('message') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="hms-alert-error">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <section class="hms-card p-6 space-y-4">
                <div>
                    <h2 class="hms-section-title text-base">Book an Appointment</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Select your preferred date, time, and reason for visit.</p>
                </div>

                <form method="POST" action="{{ route('appointments.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="appointment-date" class="hms-label">Preferred Date *</label>
                        <input id="appointment-date" type="date" name="date" required value="{{ old('date') }}" min="{{ date('Y-m-d') }}" class="hms-input">
                    </div>

                    <div>
                        <label for="appointment-time" class="hms-label">Preferred Time *</label>
                        <input id="appointment-time" type="time" name="time" required value="{{ old('time') }}" class="hms-input">
                    </div>

                    <div>
                        <label for="appointment-reason" class="hms-label">Reason for Visit *</label>
                        <textarea id="appointment-reason" name="reason" rows="3" required placeholder="e.g. Routine check-up, fever, follow-up..." class="hms-input">{{ old('reason') }}</textarea>
                    </div>

                    <button type="submit" class="hms-btn-primary w-full py-2.5 text-sm">
                        <x-icon name="calendar" class="w-4 h-4" />
                        Submit Request
                    </button>
                </form>
            </section>

            <section class="lg:col-span-2 hms-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#24324B] flex items-center justify-between">
                    <div>
                        <h2 class="hms-section-title text-base">Your Appointments</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Track requests and print clinical slips</p>
                    </div>
                    <span class="hms-badge-neutral tabular-nums">{{ ($appointments ?? collect())->count() }} total</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th scope="col" class="hms-th">Date &amp; Time</th>
                                <th scope="col" class="hms-th">Reason</th>
                                <th scope="col" class="hms-th">Status</th>
                                <th scope="col" class="hms-th text-right">Summary</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#1C2A42]">
                            @forelse($appointments ?? [] as $appointment)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-[#17233B]/70 transition">
                                    <td class="hms-td whitespace-nowrap">
                                        <span class="font-semibold text-slate-900 dark:text-white block">{{ $appointment->date }}</span>
                                        <span class="text-xs text-slate-500 tabular-nums">{{ $appointment->time }}</span>
                                    </td>
                                    <td class="hms-td">{{ $appointment->reason }}</td>
                                    <td class="hms-td"><span class="hms-badge-blue uppercase text-[10px]">{{ $appointment->status }}</span></td>
                                    <td class="hms-td text-right">
                                        <a href="{{ route('print_pdf', $appointment->id) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#1976D2] dark:text-[#64B5F6] hover:underline">
                                            Print Slip &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                        No appointment requests yet. Use the form to schedule your first visit.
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
