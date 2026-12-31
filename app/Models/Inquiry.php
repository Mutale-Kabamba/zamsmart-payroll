<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A message sent through the public contact form. */
class Inquiry extends Model
{
    public const TOPICS = [
        'General Inquiry',
        'Request a Demo',
        'Employer Onboarding',
        'Compliance & Statutory Question',
        'Contribution',
        'Technical Support',
    ];

    public const STATUS_NEW = 'new';

    public const STATUS_OPEN = 'open';

    public const STATUS_REPLIED = 'replied';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_OPEN => 'Open',
        self::STATUS_REPLIED => 'Replied',
        self::STATUS_CLOSED => 'Closed',
    ];

    protected $fillable = ['name', 'email', 'phone', 'company', 'topic', 'message', 'status', 'notes', 'ip_address', 'user_agent', 'replied_at'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function replies(): HasMany
    {
        return $this->hasMany(InquiryReply::class)->oldest();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_NEW => 'bg-accent/15 text-navy-700',
            self::STATUS_OPEN => 'bg-amber-100 text-amber-800',
            self::STATUS_REPLIED => 'bg-emerald-100 text-emerald-800',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
