<x-guest-layout>
    <div class="space-y-5">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Sign In to Workstation</h2>
            <p class="text-xs text-slate-400 mt-1">Select your account credentials to access your clinical desk</p>
        </div>

        @if (session('status'))
            <div class="p-3 rounded-xl bg-emerald-950/50 border border-emerald-800 text-emerald-300 text-xs font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-950/50 border border-rose-800 text-rose-300 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                    Work Email / Username
                </label>
                <div class="relative">
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        placeholder="doctor@hospital.co.ke"
                        class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300">
                        Password
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-blue-400 hover:text-blue-300 hover:underline">
                            Forgot?
                        </a>
                    @endif
                </div>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    placeholder="••••••••"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <div class="flex items-center justify-between pt-1">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="remember_me" type="checkbox" name="remember" 
                        class="rounded bg-slate-800 border-slate-700 text-blue-600 focus:ring-blue-500 focus:ring-offset-slate-900 w-4 h-4">
                    <span class="text-xs text-slate-400 font-medium">Keep workstation active</span>
                </label>
            </div>

            <button type="submit" 
                class="w-full mt-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs py-3 rounded-xl transition duration-150 shadow-md shadow-blue-600/20 flex items-center justify-center gap-2">
                <span>Enter Workstation</span>
                <span>→</span>
            </button>
        </form>

        @if (Route::has('register'))
            <div class="pt-4 border-t border-slate-800/80 text-center">
                <p class="text-xs text-slate-400">
                    Patient portal account? 
                    <a href="{{ route('register') }}" class="font-bold text-blue-400 hover:text-blue-300 hover:underline">
                        Register here
                    </a>
                </p>
            </div>
        @endif
    </div>
</x-guest-layout>
