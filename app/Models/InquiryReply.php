<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An email reply sent to an enquiry from the Super Admin console. */
class InquiryReply extends Model
{
    protected $fillable = ['inquiry_id', 'user_id', 'subject', 'body'];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
