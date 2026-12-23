<x-guest-layout>
    <div class="space-y-5" x-data="{ showPassword: false }">
        <div>
            <h1 class="text-xl font-extrabold text-white tracking-tight">Sign In to Workstation</h1>
            <p class="text-sm text-slate-300 mt-1">Enter your credentials to access your assigned hospital desk or patient portal.</p>
        </div>

        @if (session('status'))
            <div role="status" class="p-3 rounded-xl bg-emerald-950/70 border border-emerald-700 text-emerald-200 text-xs font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-950/70 border border-rose-700 text-rose-200 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1.5">
                    Email Address
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    placeholder="name@lifecare.ke"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-200">
                        Password
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-teal-300 hover:text-teal-200 hover:underline">
                            Forgot password?
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                        placeholder="Enter your password"
                        class="w-full bg-slate-800 border border-slate-600 rounded-xl pl-3.5 pr-11 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            :aria-pressed="showPassword.toString()"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-white transition">
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="pt-1">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="remember_me" type="checkbox" name="remember"
                        class="rounded bg-slate-800 border-slate-600 text-blue-600 focus:ring-blue-500 focus:ring-offset-slate-900 w-4 h-4">
                    <span class="text-xs text-slate-300 font-medium">Keep me signed in on this workstation</span>
                </label>
            </div>

            <button type="submit"
                class="w-full mt-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-sm py-3 rounded-xl transition shadow-md shadow-blue-600/25 flex items-center justify-center gap-2">
                <span>Enter Workstation</span>
                <span aria-hidden="true">&rarr;</span>
            </button>
        </form>

        @if (Route::has('register'))
            <div class="pt-4 border-t border-slate-800 text-center">
                <p class="text-xs text-slate-300">
                    Need a patient portal account?
                    <a href="{{ route('register') }}" class="font-bold text-teal-300 hover:text-teal-200 hover:underline">
                        Create patient account
                    </a>
                </p>
            </div>
        @endif
    </div>
</x-guest-layout>
