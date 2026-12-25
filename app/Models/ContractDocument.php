<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

class ContractDocument extends Model
{
    use BelongsToCompany;

    public const STATUSES = [
        'draft' => 'Draft',
        'sent' => 'Waiting for signature',
        'accepted' => 'Signed',
        'declined' => 'Declined',
        'void' => 'Withdrawn',
    ];

    public const CONTRACT_TYPES = [
        'permanent' => 'Permanent (no end date)',
        'fixed_term' => 'Fixed term',
        'casual' => 'Casual',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'particulars' => 'array',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'commissioner_notice_due' => 'date',
            'commissioner_notified_at' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function get(string $path, mixed $default = null): mixed
    {
        return Arr::get($this->particulars ?? [], $path, $default);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            'accepted' => 'bg-emerald-100 text-emerald-700',
            'sent' => 'bg-amber-100 text-amber-800',
            'declined' => 'bg-rose-100 text-rose-700',
            'void' => 'bg-slate-100 text-slate-500',
            default => 'bg-sky-100 text-sky-800',
        };
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    public function needsCommissionerNotice(): bool
    {
        return $this->status === 'accepted' && $this->commissioner_notice_due && ! $this->commissioner_notified_at;
    }
}
