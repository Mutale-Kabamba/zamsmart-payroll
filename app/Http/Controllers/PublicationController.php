<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public Publications page: ZamSmart news (default) and downloadable documents. Only published items are visible. */
class PublicationController extends Controller
{
    public function index(Request $request): View
    {
        $requestedType = $request->query('type');
        $type = match (true) {
            in_array($requestedType, array_keys(Publication::TYPES), true) => $requestedType,
            default => 'all',
        };

        $category = array_key_exists((string) $request->query('category'), Publication::CATEGORIES) ? $request->query('category') : null;
        $search = trim((string) $request->query('q'));
        $isFiltered = $category || $search !== '';

        // Show the large featured banner on the default All view or News tab (when not filtering)
        $featured = (! $isFiltered && in_array($type, ['all', Publication::TYPE_NEWS], true))
            ? Publication::published()->where('type', Publication::TYPE_NEWS)->where('is_featured', true)->latest('published_at')->first()
            : null;

        $applyFilters = fn ($q) => $q
            ->when($category, fn ($c) => $c->where('category', $category))
            ->when($search !== '', fn ($s) => $s->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('summary', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")));

        if ($type === 'all') {
            $news = $applyFilters(Publication::published()->where('type', Publication::TYPE_NEWS))
                ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
                ->latest('published_at')
                ->paginate(6, ['*'], 'news_page')
                ->withQueryString();

            $documents = $applyFilters(Publication::published()->where('type', Publication::TYPE_DOCUMENT))
                ->latest('published_at')
                ->paginate(10, ['*'], 'docs_page')
                ->withQueryString();

            return view('marketing.publications.index', compact('news', 'documents', 'featured', 'type', 'category', 'search'));
        }

        $publications = $applyFilters(Publication::published()->where('type', $type))
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->latest('published_at')
            ->paginate($type === Publication::TYPE_DOCUMENT ? 15 : 9)
            ->withQueryString();

        return view('marketing.publications.index', compact('publications', 'featured', 'type', 'category', 'search'));
    }

    public function show(Publication $publication): View
    {
        abort_unless($publication->isPublished(), 404);

        $related = Publication::published()
            ->whereKeyNot($publication->id)
            ->orderByRaw('type = ? desc', [$publication->type])
            ->orderByRaw('category = ? desc', [$publication->category])
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('marketing.publications.show', compact('publication', 'related'));
    }

    public function cover(Publication $publication): BinaryFileResponse
    {
        abort_unless($publication->isPublished() && $publication->hasCoverImage() && Storage::disk('local')->exists($publication->cover_image_path), 404);

        return response()->file(Storage::disk('local')->path($publication->cover_image_path));
    }

    public function download(Publication $publication): StreamedResponse
    {
        abort_unless($publication->isPublished() && $publication->hasFile() && Storage::disk('local')->exists($publication->file_path), 404);

        $publication->increment('download_count');

        return Storage::disk('local')->download($publication->file_path, $publication->original_filename);
    }
}
