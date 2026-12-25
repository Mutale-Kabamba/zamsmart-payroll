<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $heading }}</h1>
        <p class="text-sm text-slate-500">{{ $intro }}</p>
    </div>
    <nav class="flex gap-1 justify-center text-xs font-semibold" aria-label="Attendance sections">
        @foreach(['attendance.index' => 'Today', 'attendance.roster' => 'Rota', 'attendance.apologies.index' => 'Apologies', 'attendance.setup' => 'Sites & shifts'] as $route => $label)
            <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
               class="px-3 py-1.5 rounded-full {{ request()->routeIs($route) ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent' }}">{{ $label }}</a>
        @endforeach
    </nav>
</div>
@foreach(['attendance', 'roster'] as $key)
    @error($key)<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
@endforeach
