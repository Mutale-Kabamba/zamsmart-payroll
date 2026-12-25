{{-- Optional site-wide message, managed in Super Admin → Site settings → Announcement bar. --}}
@if(cms('site.announcement_enabled') === '1' && filled(cms('site.announcement_text')))
    <div class="relative z-30 bg-accent text-navy-950">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-2.5 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-sm font-semibold text-center">
            <span>{{ cms('site.announcement_text') }}</span>
            @if(filled(cms('site.announcement_link_url')))
                <a href="{{ cms('site.announcement_link_url') }}" class="underline underline-offset-4 decoration-navy-950/40 hover:decoration-navy-950">{{ cms('site.announcement_link_label') ?: 'Learn more' }} →</a>
            @endif
        </div>
    </div>
@endif
