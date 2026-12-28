@extends('layouts.app')

@section('title', 'Ask ZamSmart — Smart Assistant')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="smartAssistant({{ Js::from($quickPrompts) }})">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Ask ZamSmart</h1>
            <p class="text-sm text-slate-600 mt-1">Instant answers from your live payroll, staff, statutory returns, loans, and leave data — no waiting, no guesswork.</p>
        </div>
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 text-xs font-medium text-slate-700 self-start sm:self-auto">
            <span class="h-2 w-2 rounded-full bg-teal-600"></span>
            Live company data
        </div>
    </div>

    {{-- Search / Ask Bar --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <form @submit.prevent="submitQuestion()" class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <input
                    type="text"
                    x-model="question"
                    placeholder="Ask anything... e.g. Compare last two payrolls, Who is missing NRC?, How much PAYE do we owe?"
                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-teal-600"
                    :disabled="loading"
                >
            </div>
            <button
                type="submit"
                :disabled="loading || question.trim().length < 2"
                class="px-5 py-3 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-medium whitespace-nowrap disabled:opacity-50"
            >
                <span x-show="!loading">Ask</span>
                <span x-show="loading" x-cloak>Thinking…</span>
            </button>
        </form>

        <div class="flex flex-wrap gap-2">
            <template x-for="prompt in prompts" :key="prompt">
                <button
                    type="button"
                    @click="question = prompt; submitQuestion()"
                    class="px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 transition-colors"
                    x-text="prompt"
                ></button>
            </template>
        </div>

        <p x-show="error" x-cloak class="text-sm text-rose-700" x-text="error"></p>
    </div>

    {{-- Instant Answer Feed --}}
    <div x-show="history.length > 0" x-cloak class="space-y-4">
        <template x-for="(item, idx) in history" :key="idx">
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide" x-text="item.question"></p>
                        <h2 class="text-lg font-semibold text-slate-900 mt-1" x-text="item.title"></h2>
                    </div>
                    <button
                        type="button"
                        @click="history.splice(idx, 1)"
                        class="text-xs text-slate-400 hover:text-slate-600"
                    >Dismiss</button>
                </div>

                <p class="text-sm text-slate-700 leading-relaxed" x-text="item.summary"></p>

                <template x-if="item.metrics && item.metrics.length">
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                        <template x-for="m in item.metrics" :key="m.label">
                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2.5">
                                <p class="text-xs text-slate-500" x-text="m.label"></p>
                                <p class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5" x-text="m.value"></p>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="item.rows && item.rows.length">
                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <template x-for="col in item.columns" :key="col">
                                        <th class="px-3.5 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide" x-text="col"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(row, rIdx) in item.rows" :key="rIdx">
                                    <tr class="hover:bg-slate-50">
                                        <template x-for="(cell, cIdx) in row" :key="cIdx">
                                            <td class="px-3.5 py-2.5 text-slate-800 tabular-nums" x-text="cell"></td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>

                <template x-if="item.actions && item.actions.length">
                    <div class="flex flex-wrap gap-2 pt-1">
                        <template x-for="act in item.actions" :key="act.label">
                            <a
                                :href="act.url"
                                class="inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-800"
                                x-text="act.label + ' →'"
                            ></a>
                        </template>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Pre-Flight Payroll Health Score --}}
    @php
        $badgeTone = match ($health['tone']) {
            'teal' => 'bg-teal-50 text-teal-800 border-teal-200',
            'blue' => 'bg-blue-50 text-blue-800 border-blue-200',
            'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-rose-50 text-rose-800 border-rose-200',
        };
        $barTone = match ($health['tone']) {
            'teal' => 'bg-teal-600',
            'blue' => 'bg-blue-600',
            'amber' => 'bg-amber-500',
            default => 'bg-rose-600',
        };
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Pre-Flight Payroll Health</h2>
                <p class="text-sm text-slate-600 mt-0.5">{{ $health['summary'] }}</p>
            </div>
            <div class="flex items-center gap-3 self-start sm:self-auto">
                <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ $health['score'] }}<span class="text-sm font-normal text-slate-500">/100</span></span>
                <span class="px-2.5 py-1 rounded-full border text-xs font-medium {{ $badgeTone }}">{{ $health['grade'] }}</span>
            </div>
        </div>

        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full rounded-full {{ $barTone }}" style="width: {{ $health['score'] }}%"></div>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($health['checks'] as $check)
                @php
                    $pill = match ($check['status']) {
                        'ok' => ['label' => 'OK', 'class' => 'bg-teal-50 text-teal-800'],
                        'warn' => ['label' => 'Check', 'class' => 'bg-amber-50 text-amber-800'],
                        default => ['label' => 'Action', 'class' => 'bg-rose-50 text-rose-800'],
                    };
                @endphp
                <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[11px] font-semibold mt-0.5 {{ $pill['class'] }}">{{ $pill['label'] }}</span>
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $check['label'] }}</p>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $check['detail'] }}</p>
                        </div>
                    </div>
                    @if (! empty($check['action_url']))
                        <a href="{{ $check['action_url'] }}" class="text-xs font-medium text-teal-700 hover:text-teal-900 whitespace-nowrap self-start sm:self-center">
                            {{ $check['action_label'] }} →
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
function smartAssistant(prompts) {
    return {
        prompts,
        question: '',
        loading: false,
        error: '',
        history: [],
        async submitQuestion() {
            const q = this.question.trim();
            if (q.length < 2 || this.loading) return;
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch(@json(route('assistant.ask')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ question: q }),
                });
                if (!res.ok) {
                    throw new Error('Could not process that question right now.');
                }
                const data = await res.json();
                this.history.unshift(data);
                this.question = '';
            } catch (err) {
                this.error = err.message || 'Something went wrong.';
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endsection
