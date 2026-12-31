@extends('layouts.platform')
@section('title', 'Contributors — ZamSmart Super Admin')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Contributors &amp; Partners</h1>
        <p class="text-sm text-slate-500">Manage the public <a href="{{ route('contributors.index') }}" target="_blank" class="text-teal-700 hover:underline">/contributors</a> page linked below the Legal column in the footer.</p>
    </div>
    <a href="{{ route('contributors.index') }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">View Public Page &rarr;</a>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($contributors as $c)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $c->is_active ? '' : 'opacity-50' }}">
                    <div class="flex items-start gap-3">
                        @if($avatar = $c->avatarUrl())
                            <img src="{{ $avatar }}" alt="{{ $c->name }}" class="h-11 w-11 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="h-11 w-11 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold text-xs shrink-0">{{ $c->initials() }}</div>
                        @endif
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-slate-900">{{ $c->name }}</span>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $c->categoryLabel() }}</span>
                                @if($c->is_featured)
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">Featured</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-600">{{ $c->role_title }} @if($c->organization) &bull; {{ $c->organization }} @endif</div>
                            @if($c->contribution)
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $c->contribution }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 text-xs font-semibold">
                        <form method="POST" action="{{ route('platform.contributors.toggle', $c) }}" class="inline">
                            @csrf
                            <input type="hidden" name="field" value="is_featured">
                            <button class="text-sky-700 hover:underline">{{ $c->is_featured ? 'Unfeature' : 'Feature' }}</button>
                        </form>
                        <form method="POST" action="{{ route('platform.contributors.toggle', $c) }}" class="inline">
                            @csrf
                            <input type="hidden" name="field" value="is_active">
                            <button class="text-slate-600 hover:underline">{{ $c->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <a href="{{ route('platform.contributors.index', ['edit' => $c->id]) }}" class="text-teal-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('platform.contributors.destroy', $c) }}" class="inline" onsubmit="return confirm('Remove {{ addslashes($c->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">No contributors added yet.</div>
            @endforelse
        </div>
    </div>

    <div>
        @php $item = $editing ?? new \App\Models\Contributor(['category' => 'hr_finance', 'is_active' => true, 'sort_order' => 0]); @endphp
        <form method="POST" action="{{ $editing ? route('platform.contributors.update', $editing) : route('platform.contributors.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            @csrf
            @if($editing) @method('PUT') @endif
            <h2 class="text-base font-bold text-slate-900">{{ $editing ? 'Edit '.$editing->name : 'Add Contributor' }}</h2>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name / Org *</label>
                <input name="name" value="{{ old('name', $item->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role / Title *</label>
                <input name="role_title" value="{{ old('role_title', $item->role_title) }}" required placeholder="e.g. HR, Finance & Management" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Organization</label>
                <input name="organization" value="{{ old('organization', $item->organization) }}" placeholder="e.g. Gemarcade / GemarPay" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                    <select name="category" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                        @foreach($categories as $k => $v)
                            <option value="{{ $k }}" @selected(old('category', $item->category) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sort Order</label>
                    <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contribution Summary</label>
                <textarea name="contribution" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="How they contributed to ZamSmart…">{{ old('contribution', $item->contribution) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Photo / Logo (auto-optimized WebP)</label>
                <input type="file" name="avatar" accept="image/*" class="w-full text-xs text-slate-600">
            </div>
            <input name="website_url" type="url" value="{{ old('website_url', $item->website_url) }}" placeholder="Website URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="linkedin_url" type="url" value="{{ old('linkedin_url', $item->linkedin_url) }}" placeholder="LinkedIn URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="github_url" type="url" value="{{ old('github_url', $item->github_url) }}" placeholder="GitHub URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="x_url" type="url" value="{{ old('x_url', $item->x_url) }}" placeholder="X / Twitter URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="facebook_url" type="url" value="{{ old('facebook_url', $item->facebook_url) }}" placeholder="Facebook URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="instagram_url" type="url" value="{{ old('instagram_url', $item->instagram_url) }}" placeholder="Instagram URL (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div class="flex items-center gap-4 text-xs text-slate-700 pt-1">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $item->is_featured)) class="rounded border-slate-300"> Featured</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true)) class="rounded border-slate-300"> Active (visible)</label>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-sm font-semibold">{{ $editing ? 'Save Changes' : 'Add Contributor' }}</button>
                @if($editing)
                    <a href="{{ route('platform.contributors.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Cancel</a>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
