@extends('layouts.platform')
@section('title', 'Statutory Rules')

@section('content')
    <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> National rates</p>
    <h1 class="mt-2 text-3xl font-bold text-navy-900">Statutory <span class="font-light text-accent">rules.</span></h1>
    <p class="mt-2 max-w-3xl text-slate-600">PAYE bands, NAPSA, NHIMA and minimum wages shared by every employer. Each payroll run uses the version in force on its pay date; employers see these rates read-only.</p>

    <div class="mt-8 max-w-3xl">
        @if($activeRule)
            @include('statutory._editor')
        @else
            <div class="bg-white border border-slate-200 p-6 text-slate-600">No statutory rule set exists yet. Run the database seeder to create the default Zambian rule sets.</div>
        @endif
    </div>
@endsection
