{{-- Phone tab bar for the employee portal (hidden from md up, where the sidebar shows). --}}
@php
    $tabs = [
        ['route' => 'portal.index', 'pattern' => 'portal.index', 'label' => 'Home', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['route' => 'portal.payslips', 'pattern' => 'portal.payslips', 'label' => 'Payslips', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
        ['route' => 'portal.leave', 'pattern' => 'portal.leave*', 'label' => 'Leave', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'portal.documents', 'pattern' => 'portal.documents*', 'label' => 'Docs', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['route' => 'portal.requests', 'pattern' => 'portal.requests', 'label' => 'Requests', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
    ];
    // Line managers get a sixth tab for their team's approvals.
    if (auth()->user()?->employee?->directReports()->exists()) {
        $tabs[] = ['route' => 'portal.approvals', 'pattern' => 'portal.approvals', 'label' => 'Approve', 'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'];
    }
@endphp
<nav aria-label="Portal sections" class="md:hidden fixed inset-x-0 bottom-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 shadow-[0_-4px_16px_rgba(5,33,79,0.08)]"
     style="padding-bottom: env(safe-area-inset-bottom)">
    <ul class="grid {{ count($tabs) > 5 ? 'grid-cols-6' : 'grid-cols-5' }}">
        @foreach($tabs as $tab)
            @php $isActive = request()->routeIs($tab['pattern']); @endphp
            <li>
                <a href="{{ route($tab['route']) }}"
                   @if($isActive) aria-current="page" @endif
                   class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold transition {{ $isActive ? 'text-navy-900' : 'text-slate-500 hover:text-navy-700' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}"/></svg>
                    {{ $tab['label'] }}
                    <span class="h-0.5 w-6 rounded-full {{ $isActive ? 'bg-accent' : 'bg-transparent' }}" aria-hidden="true"></span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
