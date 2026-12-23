<x-guest-layout>
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-white tracking-tight">Patient Portal Registration</h1>
            <p class="text-sm text-slate-300 mt-1">Create an account to request appointments and view your visit summaries.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="p-3 rounded-xl bg-rose-950/70 border border-rose-700 text-rose-200 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1">Full Legal Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                    placeholder="Jane Chebet"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                    placeholder="jane@example.com"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1">Phone Number (Optional)</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                    placeholder="+254 700 000 000"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    placeholder="At least 8 characters"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-200 mb-1">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    placeholder="Repeat password"
                    class="w-full bg-slate-800 border border-slate-600 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
            </div>

            <button type="submit"
                class="w-full mt-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-sm py-3 rounded-xl transition shadow-md shadow-blue-600/25">
                Create Patient Account
            </button>
        </form>

        <div class="pt-3 border-t border-slate-800 text-center">
            <p class="text-xs text-slate-300">
                Already have an account?
                <a href="{{ route('login') }}" class="font-bold text-teal-300 hover:text-teal-200 hover:underline">
                    Sign in
                </a>
            </p>
        </div>
    </div>
</x-guest-layout>
