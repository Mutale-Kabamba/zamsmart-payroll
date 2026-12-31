<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Contributor;
use App\Support\ImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContributorController extends Controller
{
    public function index(Request $request): View
    {
        $contributors = Contributor::orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $editing = $request->integer('edit') ? Contributor::find($request->integer('edit')) : null;

        return view('platform.contributors.index', [
            'contributors' => $contributors,
            'editing' => $editing,
            'categories' => Contributor::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = ImageOptimizer::storeAvatar($request->file('avatar'), 'contributors', 'public', 'contrib');
        }
        unset($data['avatar']);

        Contributor::create($data);

        return redirect()->route('platform.contributors.index')->with('success', 'Contributor added.');
    }

    public function update(Request $request, Contributor $contributor): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('avatar')) {
            if ($contributor->avatar_path) {
                Storage::disk('public')->delete($contributor->avatar_path);
            }
            $data['avatar_path'] = ImageOptimizer::storeAvatar($request->file('avatar'), 'contributors', 'public', 'contrib');
        }
        unset($data['avatar']);

        $contributor->update($data);

        return redirect()->route('platform.contributors.index')->with('success', "{$contributor->name} updated.");
    }

    public function toggle(Request $request, Contributor $contributor): RedirectResponse
    {
        $field = $request->validate(['field' => ['required', 'in:is_active,is_featured']])['field'];
        $contributor->update([$field => ! $contributor->{$field}]);

        return back()->with('success', "{$contributor->name} updated.");
    }

    public function destroy(Contributor $contributor): RedirectResponse
    {
        if ($contributor->avatar_path) {
            Storage::disk('public')->delete($contributor->avatar_path);
        }
        $contributor->delete();

        return redirect()->route('platform.contributors.index')->with('success', 'Contributor removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'role_title' => ['required', 'string', 'max:150'],
            'organization' => ['nullable', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(Contributor::CATEGORIES))],
            'contribution' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'x_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
