<section class="bg-white">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
        <div class="relative overflow-hidden bg-gradient-to-r from-navy-900 to-navy-700 px-8 py-16 lg:px-16 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8">
            <div class="pointer-events-none absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-accent/30 to-transparent clip-shard-b"></div>
            <div class="relative">
                <h2 class="text-4xl font-bold text-white">{{ $ctaTitle ?? 'Ready to run' }}</h2>
                <p class="text-3xl font-light text-accent">{{ $ctaSubtitle ?? 'your next payroll?' }}</p>
                <p class="mt-4 max-w-lg text-white/80">Sign in to manage employees, run payroll and send payslips, all in one place.</p>
            </div>
            <div class="relative flex flex-wrap gap-6">
                <a href="{{ $ctaSecondaryUrl ?? route('features') }}" class="border-2 border-accent px-8 py-3 text-lg font-semibold text-accent hover:bg-accent hover:text-white transition">{{ $ctaSecondaryLabel ?? 'More Info' }}</a>
                <a href="{{ route('register') }}" class="bg-accent px-8 py-3 text-lg font-semibold text-white hover:bg-accent-light transition">Start Now</a>
            </div>
        </div>
    </div>
</section>
