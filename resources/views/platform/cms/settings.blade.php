@extends('layouts.platform')
@section('title', 'Site settings')

@section('content')
    <x-platform.header eyebrow="Website" title="Site" accent="settings.">
        Contact details, footer, social links, the announcement bar and where enquiry alerts go.
        <x-slot:actions>
            <button type="submit" form="settings-form" class="btn btn-primary">Save settings</button>
        </x-slot:actions>
    </x-platform.header>

    <form id="settings-form" method="POST" action="{{ route('platform.settings.update') }}" class="mt-8 grid gap-6 xl:grid-cols-2 items-start">
        @csrf
        @method('PUT')
        @foreach($groups as $group => $fields)
            <section class="card p-6">
                <h2 class="text-lg font-semibold text-navy-900">{{ $group }}</h2>
                @if($group === 'Announcement bar')
                    <p class="mt-1 text-sm text-slate-500">A thin blue bar above the menu on every public page — for launches, deadlines or downtime notices.</p>
                @elseif($group === 'Social media')
                    <p class="mt-1 text-sm text-slate-500">Icons appear in the footer for the links you fill in.</p>
                @endif
                <div class="mt-5 space-y-5">
                    @foreach($fields as $field)
                        @include('platform.cms._field', ['field' => $field, 'form' => 'settings-form'])
                    @endforeach
                </div>
            </section>
        @endforeach
        <div class="xl:col-span-2 flex justify-end">
            <button type="submit" class="btn btn-primary">Save settings</button>
        </div>
    </form>
@endsection
