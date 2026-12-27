{{-- Dedicated "Light HR Hub" (Creativo-inspired) Sidebar Partial --}}
<aside data-zs-sidebar="hub"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-white text-slate-800 border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

    {{-- Uploaded Brand Logo or Crisp Geometric Monogram --}}
    @php $__hubLogo = \App\Support\CompanyBrand::logoUrl($user->company, 'light'); @endphp
    <div class="px-5 h-16 flex items-center justify-between border-b border-slate-200 shrink-0">
        <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2.5 font-extrabold text-lg text-slate-900 tracking-tight min-w-0">
            @if($__hubLogo)
                <img src="{{ $__hubLogo }}" alt="{{ $user->company?->name ?? 'ZamSmart' }}" class="h-8 max-w-[170px] object-contain">
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border-2 text-xs font-black shrink-0"
                      style="border-color: {{ $__layoutBrand['accent'] }}; color: {{ $__layoutBrand['primary'] }}; background: {{ $__pal['accent_soft'] }};">
                    {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 1)) }}
                </span>
                <span class="truncate">{{ $user->company?->name ?? 'ZamSmart' }}</span>
            @endif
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

        {{-- Pinned Crisp Profile & Logout Footer --}}
    </nav>
    <div class="px-5 py-4 shrink-0 border-t border-slate-200 bg-slate-50/70 space-y-2.5">
        <a href="{{ route('profile.show') }}" class="flex items-center gap-3 min-w-0 group">
            @if($user->avatar_path)
                <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-lg object-cover border border-slate-200 shrink-0">
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-xs font-extrabold shrink-0"
                      style="background: {{ $__pal['btn_primary_bg'] }}; color: {{ $__pal['btn_primary_text'] }};">{{ $user->initials() }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-slate-900 truncate leading-tight group-hover:underline">{{ $user->name }}</div>
                <div class="text-[11px] text-slate-500 truncate">{{ $user->roleLabel() }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()">
            @csrf
            <button type="submit" class="w-full py-2 rounded-md border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition">
                Sign out
            </button>
        </form>
    </div>
</aside>
