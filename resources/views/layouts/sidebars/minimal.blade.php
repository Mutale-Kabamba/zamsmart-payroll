{{-- Dedicated "Soft Minimal" (Niond-inspired) Sidebar Partial --}}
<aside data-zs-sidebar="minimal"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-white text-slate-800 border-r border-slate-200/80 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

    {{-- Uploaded Brand Logo or Clean Monogram (no heavy divider bar) --}}
    @php $__minimalLogo = \App\Support\CompanyBrand::logoUrl($user->company, 'light'); @endphp
    <div class="px-6 pt-7 pb-5 flex items-center justify-between shrink-0">
        <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2.5 font-extrabold text-xl text-slate-900 tracking-tight min-w-0">
            @if($__minimalLogo)
                <img src="{{ $__minimalLogo }}" alt="{{ $user->company?->name ?? 'ZamSmart' }}" class="h-8 max-w-[170px] object-contain">
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl text-xs font-black shrink-0"
                      style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">
                    {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 2)) }}
                </span>
                <span class="truncate">{{ $user->company?->name ?? 'ZamSmart' }}</span>
            @endif
        </a>
        <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="Close menu">✕</button>
    </div>

    {{-- Navigation Links (clean spacing, solid accent active pill) --}}
    <nav class="flex-1 overflow-y-auto px-4 py-2 space-y-1.5 text-[14px]">
        @if($user->isEmployerStaff())
            @foreach($staffTopItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   style="{{ $active ? 'background:'.$__layoutBrand['accent'].';color:'.$__pal['on_accent'].';' : '' }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $active ? 'font-bold' : 'text-slate-600 font-medium hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate flex-1">{{ $item['label'] }}</span>
                    @if(! empty($item['badge']))
                        <span class="shrink-0 min-w-5 px-1.5 py-0.5 rounded-full text-[10px] font-bold text-center"
                              style="background: {{ $active ? 'rgba(0,0,0,0.12)' : $__pal['primary_soft'] }}; color: {{ $active ? $__pal['on_accent'] : $__layoutBrand['primary'] }};">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            @php
                $activeGroupKey = collect($staffGroups)->first(fn ($g) => request()->routeIs(...$g['patterns']))['key'] ?? null;
            @endphp
            <div class="space-y-1 pt-1" x-data="{ openGroup: @js($activeGroupKey) }">
                @foreach($staffGroups as $group)
                    @php
                        $groupActive = $activeGroupKey === $group['key'];
                        $groupBadge = collect($group['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                    @endphp
                    <div class="space-y-0.5">
                        <button type="button" @click="openGroup = openGroup === '{{ $group['key'] }}' ? null : '{{ $group['key'] }}'"
                                :aria-expanded="openGroup === '{{ $group['key'] }}'"
                                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition text-left {{ $groupActive ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 font-medium hover:bg-slate-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}"/>
                            </svg>
                            <span class="flex-1 truncate">{{ $group['label'] }}</span>
                            @if($groupBadge > 0)
                                <span x-show="openGroup !== '{{ $group['key'] }}'" class="shrink-0 min-w-5 px-1.5 py-0.5 rounded-full text-[10px] font-bold text-center"
                                      style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $groupBadge }}</span>
                            @endif
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0" :class="openGroup === '{{ $group['key'] }}' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openGroup === '{{ $group['key'] }}'" x-cloak x-transition.opacity.duration.150ms class="pl-4 space-y-0.5 py-1">
                            @foreach($group['items'] as $sub)
                                @php
                                    $subPattern = is_array($sub['pattern']) ? $sub['pattern'] : [$sub['pattern']];
                                    $subActive = request()->routeIs(...$subPattern);
                                @endphp
                                <a href="{{ route($sub['route']) }}"
                                   style="{{ $subActive ? 'background:'.$__layoutBrand['accent'].';color:'.$__pal['on_accent'].';' : '' }}"
                                   class="flex items-center gap-2 px-3 py-2 rounded-xl text-[13px] transition {{ $subActive ? 'font-bold' : 'text-slate-500 font-medium hover:bg-slate-100 hover:text-slate-900' }}">
                                    <span class="truncate flex-1">{{ $sub['label'] }}</span>
                                    @if(! empty($sub['badge']))
                                        <span class="shrink-0 min-w-4 px-1 py-0.5 rounded-full text-[10px] font-bold text-center leading-none"
                                              style="background: {{ $subActive ? 'rgba(0,0,0,0.12)' : $__pal['primary_soft'] }}; color: {{ $subActive ? $__pal['on_accent'] : $__layoutBrand['primary'] }};">{{ $sub['badge'] }}</span>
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
                   style="{{ $active ? 'background:'.$__layoutBrand['accent'].';color:'.$__pal['on_accent'].';' : '' }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $active ? 'font-bold' : 'text-slate-600 font-medium hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endif
    </nav>

    {{-- Centered Avatar & Minimalist Log Out (Niond signature footer) --}}
    <div class="px-6 py-6 shrink-0 border-t border-slate-100 flex flex-col items-center text-center gap-2.5">
        <a href="{{ route('profile.show') }}" class="flex flex-col items-center gap-2 group w-full">
            @if($user->avatar_path)
                <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}"
                     class="h-12 w-12 rounded-full object-cover border-2 border-slate-100">
            @else
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-full text-sm font-extrabold"
                      style="background: {{ $__pal['btn_primary_bg'] }}; color: {{ $__pal['btn_primary_text'] }};">{{ $user->initials() }}</span>
            @endif
            <div class="w-full min-w-0">
                <div class="text-sm font-bold text-slate-900 truncate leading-tight group-hover:underline">{{ $user->name }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $user->roleLabel() }}</div>
            </div>
        </a>

        <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()" class="w-full">
            @csrf
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Log Out</span>
            </button>
        </form>
    </div>
</aside>
