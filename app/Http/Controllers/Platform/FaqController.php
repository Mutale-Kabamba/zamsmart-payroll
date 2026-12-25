<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Questions and answers shown on the How it Works page. */
class FaqController extends Controller
{
    public function index(): View
    {
        return view('platform.cms.faqs', ['faqs' => Faq::ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faq = Faq::create($this->validated($request) + ['sort_order' => (int) Faq::max('sort_order') + 1]);
        ActivityLog::record('faqs', "Added FAQ “{$faq->question}”", route('platform.faqs.index'));

        return back()->with('success', 'Question added.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validated($request));
        ActivityLog::record('faqs', "Edited FAQ “{$faq->question}”", route('platform.faqs.index'));

        return back()->with('success', 'Question saved.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        ActivityLog::record('faqs', "Deleted FAQ “{$faq->question}”", route('platform.faqs.index'));

        return back()->with('success', 'Question deleted.');
    }

    /** Swap with the neighbour above or below. */
    public function move(Request $request, Faq $faq): RedirectResponse
    {
        $faqs = Faq::ordered()->get()->values();
        $index = $faqs->search(fn ($f) => $f->is($faq));
        $target = $index + ($request->input('direction') === 'up' ? -1 : 1);

        if ($faqs->has($target)) {
            $faqs->splice($index, 1);
            $faqs->splice($target, 0, [$faq]);
            $faqs->each(fn (Faq $f, int $i) => $f->sort_order === $i + 1 ?: $f->update(['sort_order' => $i + 1]));
        }

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:3000'],
        ]) + ['is_published' => $request->boolean('is_published')];
    }
}
