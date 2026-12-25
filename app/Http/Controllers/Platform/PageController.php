<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CmsEntry;
use App\Support\Cms;
use App\Support\CmsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Edit the text of each public page (fields defined in config/cms.php). */
class PageController extends Controller
{
    public function index(): View
    {
        $pages = collect(config('cms.pages'))->map(function (array $page, string $slug) {
            $keys = collect($page['groups'])->flatten(1)->pluck('key');
            $entries = CmsEntry::whereIn('key', $keys)->latest('updated_at')->get();

            return $page + [
                'slug' => $slug,
                'field_count' => $keys->count(),
                'customised' => $entries->count(),
                'updated_at' => $entries->first()?->updated_at,
            ];
        });

        return view('platform.cms.pages.index', compact('pages'));
    }

    public function edit(string $page): View
    {
        $definition = $this->definition($page);

        return view('platform.cms.pages.edit', ['slug' => $page, 'page' => $definition]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $definition = $this->definition($page);
        $changed = CmsForm::save($request, collect($definition['groups'])->flatten(1)->all());

        if ($changed) {
            ActivityLog::record('pages', "Updated the {$definition['label']} page ({$changed} ".str('field')->plural($changed).')', route('platform.pages.edit', $page));
        }

        return back()->with('success', $changed ? "{$definition['label']} saved — the website is updated." : 'No changes to save.');
    }

    public function reset(string $page): RedirectResponse
    {
        $definition = $this->definition($page);
        Cms::forget(collect($definition['groups'])->flatten(1)->pluck('key')->all());
        ActivityLog::record('pages', "Reset the {$definition['label']} page to the original text", route('platform.pages.edit', $page));

        return back()->with('success', "{$definition['label']} reset to the original text.");
    }

    private function definition(string $page): array
    {
        return config("cms.pages.{$page}") ?? abort(404);
    }
}
