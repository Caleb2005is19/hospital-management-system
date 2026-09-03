<x-guest-layout>
    <div class="space-y-5">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Reset Password</h2>
            <p class="text-xs text-slate-400 mt-1">Enter your account email to receive a password reset link</p>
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

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                    Account Email
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="user@hospital.co.ke"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <button type="submit" 
                class="w-full mt-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs py-3 rounded-xl transition duration-150 shadow-md shadow-blue-600/20">
                Send Reset Link
            </button>
        </form>

        <div class="pt-3 border-t border-slate-800/80 text-center">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-400 hover:text-white hover:underline">
                ← Back to Login
            </a>
        </div>
    </div>
</x-guest-layout>
