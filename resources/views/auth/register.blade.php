<x-guest-layout>
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">Patient Portal Registration</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create an account to request appointments and view your visit summaries.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="hms-alert-error text-xs">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="hms-label">Full Legal Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Jane Chebet" class="hms-input">
            </div>

            <div>
                <label for="email" class="hms-label">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="jane@example.com" class="hms-input">
            </div>

            <div>
                <label for="phone" class="hms-label">Phone Number (Optional)</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+254 700 000 000" class="hms-input">
            </div>

            <div>
                <label for="password" class="hms-label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="At least 8 characters" class="hms-input">
            </div>

            <div>
                <label for="password_confirmation" class="hms-label">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repeat password" class="hms-input">
            </div>

            <button type="submit" class="hms-btn-primary w-full py-3 text-sm mt-2">
                Create Patient Account
            </button>
        </form>

        <div class="pt-3 border-t border-slate-200 dark:border-[#24324B] text-center">
            <p class="text-xs text-slate-600 dark:text-slate-400">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-[#009688] dark:text-[#26C6DA] hover:underline">Sign in</a>
            </p>
        </div>
    </div>
</x-guest-layout>
