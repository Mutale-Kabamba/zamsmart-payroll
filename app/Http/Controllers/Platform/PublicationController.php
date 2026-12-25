<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Publication;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Super Admin: write news posts and upload documents for the public Publications page. */
class PublicationController extends Controller
{
    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), array_keys(Publication::TYPES), true) ? $request->query('type') : null;
        $search = trim((string) $request->query('q'));

        $publications = Publication::query()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = Publication::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return view('platform.publications.index', compact('publications', 'type', 'search', 'counts'));
    }

    public function create(Request $request): View
    {
        $publication = new Publication([
            'type' => $request->query('type') === Publication::TYPE_DOCUMENT ? Publication::TYPE_DOCUMENT : Publication::TYPE_NEWS,
            'category' => 'general',
        ]);

        return view('platform.publications.form', compact('publication'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $publication = new Publication($this->attributes($request, $data));
        $publication->slug = Publication::uniqueSlug($data['title']);
        $publication->created_by = $request->user()->id;
        $this->attachFile($publication, $request->file('file'));
        $this->attachCoverImage($publication, $request->file('cover_image'));
        $publication->save();

        ActivityLog::record('publications', "Created {$publication->typeLabel()} “{$publication->title}” ({$publication->statusLabel()})", route('platform.publications.edit', $publication));

        return redirect()->route('platform.publications.edit', $publication)
            ->with('success', "“{$publication->title}” saved as {$this->statusWord($publication)}.");
    }

    public function edit(Publication $publication): View
    {
        return view('platform.publications.form', compact('publication'));
    }

    public function update(Request $request, Publication $publication): RedirectResponse
    {
        $data = $this->validated($request, $publication);

        $publication->fill($this->attributes($request, $data));

        if ($request->boolean('remove_file') && ! $request->hasFile('file') && ! $publication->isDocument()) {
            $this->deleteFile($publication);
        }
        $this->attachFile($publication, $request->file('file'));

        if ($request->boolean('remove_cover_image') && ! $request->hasFile('cover_image')) {
            $this->deleteCoverImage($publication);
        }
        $this->attachCoverImage($publication, $request->file('cover_image'));

        $publication->save();

        ActivityLog::record('publications', "Updated {$publication->typeLabel()} “{$publication->title}” ({$publication->statusLabel()})", route('platform.publications.edit', $publication));

        return back()->with('success', "“{$publication->title}” updated — {$this->statusWord($publication)}.");
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        $this->deleteFile($publication);
        $this->deleteCoverImage($publication);
        $publication->delete();

        ActivityLog::record('publications', "Deleted {$publication->typeLabel()} “{$publication->title}”");

        return redirect()->route('platform.publications.index')->with('success', "“{$publication->title}” deleted.");
    }

    /** Lets the Super Admin open the attached file, including on drafts. */
    public function file(Publication $publication): StreamedResponse
    {
        abort_unless($publication->hasFile() && Storage::disk('local')->exists($publication->file_path), 404);

        return Storage::disk('local')->download($publication->file_path, $publication->original_filename);
    }

    /** Lets the Super Admin preview the cover image, including on drafts. */
    public function cover(Publication $publication): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($publication->hasCoverImage() && Storage::disk('local')->exists($publication->cover_image_path), 404);

        return response()->file(Storage::disk('local')->path($publication->cover_image_path));
    }

    private function validated(Request $request, ?Publication $publication = null): array
    {
        // Clean the editor's HTML first; an editor with no visible text counts as empty.
        $body = RichText::clean((string) $request->input('body'));
        $request->merge(['body' => RichText::isBlank($body) ? null : $body]);

        $isDocument = $request->input('type') === Publication::TYPE_DOCUMENT;
        $needsFile = $isDocument && ! $publication?->hasFile();

        return $request->validate([
            'type' => ['required', Rule::in(array_keys(Publication::TYPES))],
            'category' => ['required', Rule::in(array_keys(Publication::CATEGORIES))],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => [$isDocument ? 'nullable' : 'required', 'string', 'max:200000'],
            'file' => [$needsFile ? 'required' : 'nullable', 'file', 'mimes:'.implode(',', Publication::FILE_MIMES), 'max:20480'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', Rule::in(['draft', 'publish'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Attach the document file (PDF, Word, Excel, PowerPoint or image).',
            'body.required' => 'Write the news article.',
        ], [
            'body' => $isDocument ? 'description' : 'article',
        ]);
    }

    private function attributes(Request $request, array $data): array
    {
        return [
            'type' => $data['type'],
            'category' => $data['category'],
            'title' => trim($data['title']),
            'summary' => filled($data['summary'] ?? null) ? trim($data['summary']) : null,
            'body' => filled($data['body'] ?? null) ? $data['body'] : null,
            'is_featured' => $request->boolean('is_featured'),
            // "publish" with no date = now; a future date schedules it; "draft" takes it off the site.
            'published_at' => $data['status'] === 'publish'
                ? (filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : now())
                : null,
        ];
    }

    private function attachFile(Publication $publication, ?UploadedFile $file): void
    {
        if (! $file) {
            return;
        }

        $this->deleteFile($publication);

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $publication->file_path = $file->storeAs(
            'publications/'.now()->format('Y'),
            Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'file').'-'.Str::random(8).'.'.$ext,
            'local',
        );
        $publication->original_filename = $file->getClientOriginalName();
        $publication->mime_type = $file->getClientMimeType() ?: $file->getMimeType();
        $publication->file_size = $file->getSize();
    }

    private function deleteFile(Publication $publication): void
    {
        if ($publication->file_path) {
            Storage::disk('local')->delete($publication->file_path);
        }

        $publication->forceFill(['file_path' => null, 'original_filename' => null, 'mime_type' => null, 'file_size' => null]);
    }

    private function attachCoverImage(Publication $publication, ?UploadedFile $image): void
    {
        if (! $image) {
            return;
        }

        $this->deleteCoverImage($publication);

        $ext = strtolower($image->getClientOriginalExtension() ?: $image->guessExtension() ?: 'jpg');
        $publication->cover_image_path = $image->storeAs(
            'publications/covers/'.now()->format('Y'),
            Str::slug(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME) ?: 'cover').'-'.Str::random(8).'.'.$ext,
            'local',
        );
    }

    private function deleteCoverImage(Publication $publication): void
    {
        if ($publication->cover_image_path) {
            Storage::disk('local')->delete($publication->cover_image_path);
        }

        $publication->forceFill(['cover_image_path' => null]);
    }

    private function statusWord(Publication $publication): string
    {
        return match (true) {
            $publication->isPublished() => 'published on the website',
            $publication->isScheduled() => 'scheduled for '.$publication->published_at->format('j M Y, H:i'),
            default => 'a draft (not visible on the website)',
        };
    }
}
