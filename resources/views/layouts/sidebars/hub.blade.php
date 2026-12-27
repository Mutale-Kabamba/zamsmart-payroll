{{-- Dedicated "Light HR Hub" (Creativo-inspired) Sidebar Partial --}}
<aside data-zs-sidebar="hub"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-white text-slate-800 border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

    {{-- Crisp Top Brand Header with Geometric Monogram --}}
    <div class="px-5 h-16 flex items-center justify-between border-b border-slate-200 shrink-0">
        <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2.5 font-extrabold text-lg text-slate-900 tracking-tight min-w-0">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border-2 text-xs font-black shrink-0"
                  style="border-color: {{ $__layoutBrand['accent'] }}; color: {{ $__layoutBrand['primary'] }}; background: {{ $__pal['accent_soft'] }};">
                {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 1)) }}
            </span>
            <span class="truncate">{{ $user->company?->name ?? 'ZamSmart' }}</span>
        </a>
        <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="Close menu">✕</button>
    </div>

    {{-- Edge-to-Edge Divided Navigation Rows (Creativo signature) --}}
    <nav class="flex-1 overflow-y-auto divide-y divide-slate-100 text-[13.5px]">
        @if($user->isEmployerStaff())
            @foreach($staffTopItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   style="{{ $active ? 'background:'.$__pal['primary_soft'].';color:'.$__layoutBrand['primary'].';border-left:3px solid '.$__layoutBrand['primary'].';' : 'border-left:3px solid transparent;' }}"
                   class="flex items-center gap-3 px-5 py-3 transition {{ $active ? 'font-bold' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.7' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate flex-1">{{ $item['label'] }}</span>
                    @if(! empty($item['badge']))
                        <span class="shrink-0 min-w-5 px-1.5 py-0.5 rounded text-[10px] font-bold text-center leading-none"
                              style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            @php
                $activeGroupKey = collect($staffGroups)->first(fn ($g) => request()->routeIs(...$g['patterns']))['key'] ?? null;
            @endphp
            <div class="divide-y divide-slate-100" x-data="{ openGroup: @js($activeGroupKey) }">
                @foreach($staffGroups as $group)
                    @php
                        $groupActive = $activeGroupKey === $group['key'];
                        $groupBadge = collect($group['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                    @endphp
                    <div>
                        <button type="button" @click="openGroup = openGroup === '{{ $group['key'] }}' ? null : '{{ $group['key'] }}'"
                                :aria-expanded="openGroup === '{{ $group['key'] }}'"
                                style="{{ $groupActive ? 'background:'.$__pal['primary_soft'].';color:'.$__layoutBrand['primary'].';border-left:3px solid '.$__layoutBrand['primary'].';' : 'border-left:3px solid transparent;' }}"
                                class="w-full flex items-center gap-3 px-5 py-3 transition text-left {{ $groupActive ? 'font-bold' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}"/>
                            </svg>
                            <span class="flex-1 truncate">{{ $group['label'] }}</span>
                            @if($groupBadge > 0)
                                <span x-show="openGroup !== '{{ $group['key'] }}'" class="shrink-0 min-w-5 px-1.5 py-0.5 rounded text-[10px] font-bold text-center leading-none"
                                      style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $groupBadge }}</span>
                            @endif
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0" :class="openGroup === '{{ $group['key'] }}' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openGroup === '{{ $group['key'] }}'" x-cloak x-transition.opacity.duration.150ms class="bg-slate-50/70 divide-y divide-slate-100">
                            @foreach($group['items'] as $sub)
                                @php
                                    $subPattern = is_array($sub['pattern']) ? $sub['pattern'] : [$sub['pattern']];
                                    $subActive = request()->routeIs(...$subPattern);
                                @endphp
                                <a href="{{ route($sub['route']) }}"
                                   style="{{ $subActive ? 'color:'.$__layoutBrand['primary'].';border-left:3px solid '.$__layoutBrand['accent'].';' : 'border-left:3px solid transparent;' }}"
                                   class="flex items-center gap-2 pl-10 pr-5 py-2.5 text-[12.5px] transition {{ $subActive ? 'font-bold bg-white' : 'text-slate-500 font-medium hover:text-slate-900 hover:bg-white' }}">
                                    <span class="truncate flex-1">{{ $sub['label'] }}</span>
                                    @if(! empty($sub['badge']))
                                        <span class="shrink-0 min-w-4 px-1 py-0.5 rounded text-[10px] font-bold text-center leading-none"
                                              style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $sub['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            @foreach($portalNavItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   style="{{ $active ? 'background:'.$__pal['primary_soft'].';color:'.$__layoutBrand['primary'].';border-left:3px solid '.$__layoutBrand['primary'].';' : 'border-left:3px solid transparent;' }}"
                   class="flex items-center gap-3 px-5 py-3 transition {{ $active ? 'font-bold' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.7' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endif

        {{-- Profile & Logout Integrated Cleanly as Rows --}}
        <a href="{{ route('profile.show') }}"
           style="{{ request()->routeIs('profile.*') ? 'background:'.$__pal['primary_soft'].';color:'.$__layoutBrand['primary'].';border-left:3px solid '.$__layoutBrand['primary'].';' : 'border-left:3px solid transparent;' }}"
           class="flex items-center gap-3 px-5 py-3 text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900 transition">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span class="truncate">{{ $user->name }}</span>
        </a>

        <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()">
            @csrf
            <button type="submit" style="border-left:3px solid transparent;"
                    class="w-full flex items-center gap-3 px-5 py-3 text-slate-600 font-medium hover:bg-rose-50 hover:text-rose-700 transition text-left">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Logout</span>
            </button>
        </form>
    </nav>
</aside>
