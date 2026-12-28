{{-- Dedicated "Curved Brand Shell" (Jobie-inspired) Sidebar Partial --}}
<style>
    .zs-curved-active {
        background: #f4f7fb;
        color: {{ $__layoutBrand['primary'] }} !important;
        border-radius: 999px 0 0 999px;
        position: relative;
        font-weight: 700;
    }
    .zs-curved-active::before,
    .zs-curved-active::after {
        content: "";
        position: absolute;
        right: 0;
        width: 18px;
        height: 18px;
        pointer-events: none;
    }
    .zs-curved-active::before {
        top: -18px;
        background: radial-gradient(circle at 0 0, transparent 18px, #f4f7fb 18.5px);
    }
    .zs-curved-active::after {
        bottom: -18px;
        background: radial-gradient(circle at 0 100%, transparent 18px, #f4f7fb 18.5px);
    }
</style>

<aside data-zs-sidebar="curved"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       style="background: {{ $__layoutBrand['primary'] }}; color: {{ $__pal['on_primary'] }};"
       class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

    {{-- Uploaded Brand Logo or Circular Monogram + Bold Wordmark --}}
    @php $__curvedLogo = \App\Support\CompanyBrand::logoUrl($user->company, 'dark'); @endphp
    <div class="px-6 pt-7 pb-6 flex items-center justify-between shrink-0">
        <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-3 font-extrabold text-xl tracking-tight min-w-0" style="color: {{ $__pal['on_primary'] }};">
            @if($__curvedLogo)
                <span class="inline-flex items-center rounded-xl bg-white px-2.5 py-1.5">
                    <img src="{{ $__curvedLogo }}" alt="{{ $user->company?->name ?? 'ZamSmart' }}" class="h-7 max-w-[155px] object-contain">
                </span>
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white text-sm font-black shrink-0"
                      style="color: {{ $__layoutBrand['primary'] }};">
                    {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 1)) }}
                </span>
                <span class="truncate">{{ $user->company?->name ?? 'ZamSmart' }}</span>
            @endif
        </a>
        <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg opacity-75 hover:opacity-100" aria-label="Close menu">✕</button>
    </div>

    {{-- Navigation Links (flush right for Jobie curved cutout active tab) --}}
    <nav class="flex-1 overflow-y-auto pl-3 pr-0 py-2 space-y-1 text-[14px]">
        @if($user->isEmployerStaff())
            @foreach($staffTopItems as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 px-4 py-3 transition {{ $active ? 'zs-curved-active' : 'rounded-l-full opacity-80 hover:opacity-100 hover:bg-white/10' }}"
                   style="{{ $active ? '' : 'color:'.$__pal['on_primary'].';' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate flex-1">{{ $item['label'] }}</span>
                    @if(! empty($item['badge']))
                        <span class="mr-3 shrink-0 min-w-5 px-1.5 py-0.5 rounded-full text-[10px] font-bold text-center"
                              style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach

            @php
                $activeGroupKey = collect($staffGroups)->first(fn ($g) => request()->routeIs(...$g['patterns']))['key'] ?? null;
            @endphp
            <div class="space-y-1 pt-2" x-data="{ openGroup: @js($activeGroupKey) }">
                @foreach($staffGroups as $group)
                    @php
                        $groupActive = $activeGroupKey === $group['key'];
                        $groupBadge = collect($group['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                    @endphp
                    <div class="space-y-1">
                        <button type="button" @click="openGroup = openGroup === '{{ $group['key'] }}' ? null : '{{ $group['key'] }}'"
                                :aria-expanded="openGroup === '{{ $group['key'] }}'"
                                class="w-full flex items-center gap-3 pl-4 pr-4 py-2.5 rounded-l-full transition text-left {{ $groupActive ? 'bg-white/15 font-bold opacity-100' : 'opacity-80 hover:opacity-100 hover:bg-white/10' }}"
                                style="color: {{ $__pal['on_primary'] }};">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}"/>
                            </svg>
                            <span class="flex-1 truncate">{{ $group['label'] }}</span>
                            @if($groupBadge > 0)
                                <span x-show="openGroup !== '{{ $group['key'] }}'" class="shrink-0 min-w-5 px-1.5 py-0.5 rounded-full text-[10px] font-bold text-center"
                                      style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">{{ $groupBadge }}</span>
                            @endif
                            <svg class="w-3.5 h-3.5 opacity-70 transition-transform duration-150 shrink-0" :class="openGroup === '{{ $group['key'] }}' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="openGroup === '{{ $group['key'] }}'" x-cloak x-transition.opacity.duration.150ms class="pl-5 space-y-1 py-1">
                            @foreach($group['items'] as $sub)
                                @php
                                    $subPattern = is_array($sub['pattern']) ? $sub['pattern'] : [$sub['pattern']];
                                    $subActive = request()->routeIs(...$subPattern);
                                @endphp
                                <a href="{{ route($sub['route']) }}"
                                   class="flex items-center gap-2 pl-4 pr-3 py-2 text-[13px] transition {{ $subActive ? 'zs-curved-active' : 'rounded-l-full opacity-75 hover:opacity-100 hover:bg-white/10' }}"
                                   style="{{ $subActive ? '' : 'color:'.$__pal['on_primary'].';' }}">
                                    <span class="truncate flex-1">{{ $sub['label'] }}</span>
                                    @if(! empty($sub['badge']))
                                        <span class="mr-2 shrink-0 min-w-4 px-1 py-0.5 rounded-full text-[10px] font-bold text-center leading-none"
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
                   class="flex items-center gap-3 px-4 py-3 transition {{ $active ? 'zs-curved-active' : 'rounded-l-full opacity-80 hover:opacity-100 hover:bg-white/10' }}"
                   style="{{ $active ? '' : 'color:'.$__pal['on_primary'].';' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endif
    </nav>

    {{-- Clean High-Contrast Profile Footer (Jobie style) --}}
    <div class="px-5 py-5 shrink-0 space-y-3 border-t border-white/15">
        <a href="{{ route('profile.show') }}" class="flex items-center gap-3 px-2 py-1.5 rounded-xl hover:bg-white/10 transition" style="color: {{ $__pal['on_primary'] }} !important;">
            @if($user->avatar_path)
                <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover border-2 border-white/60 shrink-0">
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full text-xs font-extrabold shrink-0"
                      style="background: {{ $__pal['btn_primary_bg'] }}; color: {{ $__pal['btn_primary_text'] }};">{{ $user->initials() }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold truncate leading-tight" style="color: {{ $__pal['on_primary'] }};">{{ $user->name }}</div>
                <div class="text-[11px] opacity-80 truncate">{{ $user->roleLabel() }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()">
            @csrf
            <button type="submit" class="w-full py-2 rounded-full border border-white/25 text-xs font-semibold hover:bg-white/15 transition" style="color: {{ $__pal['on_primary'] }} !important;">
                Sign out
            </button>
        </form>
    </div>
</aside>
