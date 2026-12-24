<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — ZamSmart Payroll</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="flex items-center gap-3 mb-6">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-white font-extrabold text-base">ZP</span>
            <div>
                <h1 class="text-xl font-bold text-slate-900">ZamSmart Payroll</h1>
                <p class="text-xs text-slate-500">Zambia-Compliant Smart Payroll & Payslips</p>
            </div>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', 'admin@zamsmart.co.zm') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input id="password" name="password" type="password" value="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2.5 text-sm transition">
                Sign In
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Local Demo Accounts</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="document.getElementById('email').value='admin@zamsmart.co.zm';document.getElementById('password').value='password';"
                    class="text-left p-2.5 rounded-lg border border-slate-200 hover:border-teal-400 hover:bg-teal-50/50 transition">
                    <div class="text-xs font-bold text-slate-800">HR / Admin</div>
                    <div class="text-[11px] text-slate-500 truncate">admin@zamsmart.co.zm</div>
                </button>
                <button type="button" onclick="document.getElementById('email').value='mwansa@zamsmart.co.zm';document.getElementById('password').value='password';"
                    class="text-left p-2.5 rounded-lg border border-slate-200 hover:border-teal-400 hover:bg-teal-50/50 transition">
                    <div class="text-xs font-bold text-slate-800">Employee ESS</div>
                    <div class="text-[11px] text-slate-500 truncate">mwansa@zamsmart.co.zm</div>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
