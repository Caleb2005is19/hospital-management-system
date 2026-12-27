<x-guest-layout>
    <div class="space-y-5" x-data="{ showPassword: false }">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">Sign In to Workstation</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Enter your credentials to access your assigned hospital desk or patient portal.</p>
        </div>

        @if (session('status'))
            <div role="status" class="hms-alert-success text-xs">
                <x-icon name="check-circle" class="w-4 h-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="hms-alert-error text-xs">
                <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="hms-label">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="name@lifecare.ke" class="hms-input">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="hms-label mb-0">Password</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#1976D2] dark:text-[#26C6DA] hover:underline">
                            Forgot password?
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                           placeholder="Enter your password" class="hms-input pr-11">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            :aria-pressed="showPassword.toString()"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white transition">
                        <x-icon name="eye" class="w-4 h-4" x-show="!showPassword" />
                        <x-icon name="eye-off" class="w-4 h-4" x-show="showPassword" x-cloak />
                    </button>
                </div>
            </div>

            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer pt-0.5">
                <input id="remember_me" type="checkbox" name="remember"
                       class="rounded border-slate-300 dark:border-[#2D3E5E] dark:bg-[#0E1626] text-[#1976D2] focus:ring-[#1976D2] w-4 h-4">
                <span class="text-xs text-slate-600 dark:text-slate-300 font-medium">Keep me signed in on this workstation</span>
            </label>

            <button type="submit" class="hms-btn-primary w-full py-3 text-sm mt-2">
                <span>Enter Workstation</span>
                <x-icon name="arrow-right" class="w-4 h-4" />
            </button>
        </form>

        @if (Route::has('register'))
            <div class="pt-4 border-t border-slate-200 dark:border-[#24324B] text-center">
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Need a patient portal account?
                    <a href="{{ route('register') }}" class="font-semibold text-[#009688] dark:text-[#26C6DA] hover:underline">
                        Create patient account
                    </a>
                </p>
            </div>
        @endif
    </div>
</x-guest-layout>
