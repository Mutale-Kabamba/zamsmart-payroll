<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CmsEntry;
use App\Support\Cms;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Terms, privacy and the other legal documents, edited in the rich text editor. */
class LegalPageController extends Controller
{
    private const FIELDS = ['title', 'subtitle', 'intro', 'effective', 'body'];

    public function index(): View
    {
        $documents = collect(config('cms.legal'))->map(function (array $doc, string $key) {
            $entry = CmsEntry::where('key', "legal.{$key}.body")->first();

            return $doc + ['key' => $key, 'customised' => (bool) $entry, 'updated_at' => $entry?->updated_at];
        });

        return view('platform.cms.legal.index', compact('documents'));
    }

    public function edit(string $document): View
    {
        $doc = $this->definition($document);
        $saved = collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => Cms::saved("legal.{$document}.{$f}")]);
        $builtIn = $this->builtIn($doc['view']);

        return view('platform.cms.legal.edit', [
            'key' => $document,
            'doc' => $doc,
            'values' => [
                'title' => $saved['title'] ?? $builtIn['title'],
                'subtitle' => $saved['subtitle'] ?? $builtIn['subtitle'],
                'intro' => $saved['intro'] ?? $builtIn['intro'],
                'effective' => $saved['effective'] ?? $builtIn['effective'],
                // Start from the live text so editing feels like editing the page, not a blank sheet.
                'body' => $saved['body'] ?? RichText::clean($builtIn['body']),
            ],
            'usingBuiltIn' => $saved['body'] === null,
        ]);
    }

    public function update(Request $request, string $document): RedirectResponse
    {
        $doc = $this->definition($document);
        $body = RichText::clean((string) $request->input('body'));
        $request->merge(['body' => RichText::isBlank($body) ? null : $body]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:500'],
            'effective' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:200000'],
        ], ['body.required' => 'The document can\'t be empty.']);

        Cms::save(collect(self::FIELDS)->mapWithKeys(fn ($f) => ["legal.{$document}.{$f}" => filled($data[$f] ?? null) ? trim($data[$f]) : null])->all());
        ActivityLog::record('legal', "Updated the {$doc['label']}", route('platform.legal.edit', $document));

        return back()->with('success', "{$doc['label']} saved — the website is updated.");
    }

    public function reset(string $document): RedirectResponse
    {
        $doc = $this->definition($document);
        Cms::forget(collect(self::FIELDS)->map(fn ($f) => "legal.{$document}.{$f}")->all());
        ActivityLog::record('legal', "Restored the original {$doc['label']}", route('platform.legal.edit', $document));

        return back()->with('success', "{$doc['label']} restored to the original text.");
    }

    private function definition(string $document): array
    {
        return config("cms.legal.{$document}") ?? abort(404);
    }

    /** The texts written in the original Blade view, read from a render of the live page. */
    private function builtIn(string $view): array
    {
        try {
            Cms::flush();
            $html = view($view)->render();
        } catch (Throwable) {
            $html = '';
        }

        preg_match('/<!--cms-legal-body-->(.*?)<!--\/cms-legal-body-->/s', $html, $body);
        $source = (string) @file_get_contents(resource_path('views/'.str_replace('.', '/', $view).'.blade.php'));
        $param = fn (string $name) => preg_match("/'{$name}' => '((?:[^'\\\\]|\\\\.)*)'/", $source, $m) ? stripslashes($m[1]) : null;

        return [
            'title' => $param('pageTitle') ?? '',
            'subtitle' => $param('pageSubtitle'),
            'intro' => $param('pageIntro'),
            'effective' => $param('effectiveDate') ?? 'December 2026',
            'body' => $body[1] ?? '',
        ];
    }
}
