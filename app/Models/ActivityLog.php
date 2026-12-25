<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Who changed what" in the Super Admin console. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'area', 'description', 'url'];

    public const AREAS = [
        'pages' => 'Pages',
        'legal' => 'Legal',
        'settings' => 'Settings',
        'faqs' => 'FAQs',
        'publications' => 'Publications',
        'inquiries' => 'Enquiries',
        'employers' => 'Employers',
        'rules' => 'Statutory rules',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $area, string $description, ?string $url = null): void
    {
        rescue(fn () => static::create([
            'user_id' => auth()->id(),
            'area' => $area,
            'description' => mb_substr($description, 0, 300),
            'url' => $url,
        ]), report: false);
    }

    public function areaLabel(): string
    {
        return self::AREAS[$this->area] ?? ucfirst($this->area);
    }
}
