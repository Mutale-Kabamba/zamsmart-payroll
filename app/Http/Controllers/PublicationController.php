<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public Publications page: ZamSmart news and downloadable documents. Only published items are visible. */
class PublicationController extends Controller
{
    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), array_keys(Publication::TYPES), true) ? $request->query('type') : null;
        $category = array_key_exists((string) $request->query('category'), Publication::CATEGORIES) ? $request->query('category') : null;
        $search = trim((string) $request->query('q'));
        $filtered = $type || $category || $search !== '';

        $featured = $filtered ? null : Publication::published()->where('is_featured', true)->latest('published_at')->first();

        $publications = Publication::published()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('summary', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")))
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('marketing.publications.index', compact('publications', 'featured', 'type', 'category', 'search'));
    }

    public function show(Publication $publication): View
    {
        abort_unless($publication->isPublished(), 404);

        $related = Publication::published()
            ->whereKeyNot($publication->id)
            ->orderByRaw('category = ? desc', [$publication->category])
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('marketing.publications.show', compact('publication', 'related'));
    }

    public function download(Publication $publication): StreamedResponse
    {
        abort_unless($publication->isPublished() && $publication->hasFile() && Storage::disk('local')->exists($publication->file_path), 404);

        $publication->increment('download_count');

        return Storage::disk('local')->download($publication->file_path, $publication->original_filename);
    }
}
