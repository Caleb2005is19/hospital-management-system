<x-guest-layout>
    <div class="space-y-5">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Patient Portal Access</h2>
            <p class="text-xs text-slate-400 mt-1">Create an account to book consultations and review visit summaries</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-950/50 border border-rose-800 text-rose-300 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Full Legal Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                    placeholder="Jane Chebet"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                    placeholder="jane@example.com"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Phone Number (M-Pesa)</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" required
                    placeholder="+254 700 000 000"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    placeholder="At least 8 characters"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    placeholder="Repeat password"
                    class="w-full bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
            </div>

            <button type="submit" 
                class="w-full mt-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs py-3 rounded-xl transition duration-150 shadow-md shadow-blue-600/20">
                Register Patient Account ✓
            </button>
        </form>

        <div class="pt-3 border-t border-slate-800/80 text-center">
            <p class="text-xs text-slate-400">
                Already registered? 
                <a href="{{ route('login') }}" class="font-bold text-blue-400 hover:text-blue-300 hover:underline">
                    Sign In
                </a>
            </p>
        </div>
    </div>
</x-guest-layout>
