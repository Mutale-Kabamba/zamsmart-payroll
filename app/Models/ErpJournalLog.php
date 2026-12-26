<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpJournalLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total_debits' => 'float',
            'total_credits' => 'float',
            'response_code' => 'integer',
        ];
    }

    public function connector(): BelongsTo
    {
        return $this->belongsTo(ErpConnector::class, 'erp_connector_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
