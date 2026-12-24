<footer class="relative overflow-hidden bg-navy-950 text-white/60">
    <div class="pointer-events-none absolute right-[15%] top-0 h-full w-48 bg-gradient-to-b from-accent/10 to-transparent clip-shard-b"></div>
    <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16 grid gap-12 md:grid-cols-4">
        <div class="md:col-span-2">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-white">
                <span class="h-6 w-6 bg-accent"></span>
                <span class="text-lg font-semibold">ZamSmart <span class="text-accent">Payroll</span></span>
            </a>
            <p class="mt-4 max-w-sm leading-relaxed">Zambia-compliant payroll and payslips for growing teams. PAYE, NAPSA and NHIMA handled automatically.</p>
        </div>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-white">Product</p>
            <ul class="mt-4 space-y-2">
                <li><a href="{{ route('features') }}" class="hover:text-accent transition">Features</a></li>
                <li><a href="{{ route('how-it-works') }}" class="hover:text-accent transition">How it Works</a></li>
                <li><a href="{{ route('compliance') }}" class="hover:text-accent transition">Compliance</a></li>
            </ul>
        </div>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-white">Account</p>
            <ul class="mt-4 space-y-2">
                <li><a href="{{ route('login') }}" class="hover:text-accent transition">HR / Admin sign in</a></li>
                <li><a href="{{ route('login') }}" class="hover:text-accent transition">Employee portal</a></li>
            </ul>
        </div>
    </div>
    <div class="relative border-t border-white/10">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm">
            <p>© {{ date('Y') }} ZamSmart Payroll</p>
            <p>ZRA PAYE · NAPSA · NHIMA · Employment Code Act No. 3 of 2019</p>
        </div>
    </div>
</footer>
