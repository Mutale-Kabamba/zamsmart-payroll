<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * A public news post or downloadable document on the marketing site
 * (Publications). Platform-wide: managed by the ZamSmart Super Admin.
 */
class Publication extends Model
{
    public const TYPE_NEWS = 'news';

    public const TYPE_DOCUMENT = 'document';

    public const TYPES = [
        self::TYPE_NEWS => 'News',
        self::TYPE_DOCUMENT => 'Document',
    ];

    public const CATEGORIES = [
        'tax' => 'Tax & PAYE',
        'napsa' => 'NAPSA',
        'nhima' => 'NHIMA',
        'employment' => 'Employment law',
        'guides' => 'Guides & how-tos',
        'product' => 'Product updates',
        'general' => 'General',
    ];

    /** Accepted uploads (max 20 MB). */
    public const FILE_MIMES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    protected $fillable = [
        'type', 'category', 'title', 'slug', 'summary', 'body', 'is_featured', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'file_size' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Live on the public site: has a publish date that has arrived. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isPublished() => 'Published',
            $this->isScheduled() => 'Scheduled',
            default => 'Draft',
        };
    }

    public function isDocument(): bool
    {
        return $this->type === self::TYPE_DOCUMENT;
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    /** "PDF", "DOCX", ... from the uploaded file name. */
    public function fileExtension(): ?string
    {
        return $this->original_filename ? strtoupper(pathinfo($this->original_filename, PATHINFO_EXTENSION)) : null;
    }

    public function fileSizeLabel(): ?string
    {
        if (! $this->file_size) {
            return null;
        }

        return $this->file_size >= 1048576
            ? number_format($this->file_size / 1048576, 1).' MB'
            : max(1, (int) round($this->file_size / 1024)).' KB';
    }

    /** Body as safe HTML: Markdown with any raw HTML stripped and unsafe links blocked. */
    public function bodyHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }

    /** Short text for cards: the summary, or the start of the body. */
    public function excerpt(int $limit = 160): string
    {
        return $this->summary ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) Str::markdown((string) $this->body)))), $limit);
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'publication';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
