{{-- Inner-page hero. Expects: $eyebrow, $title, $subtitle, $intro --}}
<section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white">
    <div class="pointer-events-none absolute -left-20 top-0 h-72 w-72 bg-white/5 clip-shard-a"></div>
    <div class="pointer-events-none absolute right-[18%] top-0 h-full w-56 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>
    <div class="pointer-events-none absolute right-[-40px] top-0 h-full w-72 bg-gradient-to-l from-accent/20 to-transparent clip-shard-b"></div>
    <div class="pointer-events-none absolute left-[45%] bottom-0 h-1/2 w-48 bg-gradient-to-t from-black/20 to-transparent clip-shard-b"></div>

    @include('partials.marketing.nav')

    <div class="relative z-10 max-w-7xl mx-auto px-6 lg:px-12 pt-10 pb-24 lg:pt-16 lg:pb-28">
        <nav class="flex items-center gap-2 text-sm text-white/60" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-accent transition">Home</a>
            <span aria-hidden="true">/</span>
            <span class="text-accent">{{ $eyebrow }}</span>
        </nav>
        <h1 class="mt-6 text-5xl sm:text-6xl font-bold leading-[1.05] tracking-tight">{{ $title }}</h1>
        <p class="mt-2 text-3xl sm:text-5xl font-light text-accent leading-tight">{{ $subtitle }}</p>
        <p class="mt-8 max-w-2xl text-lg text-white/85 leading-relaxed">{{ $intro }}</p>
    </div>
</section>
