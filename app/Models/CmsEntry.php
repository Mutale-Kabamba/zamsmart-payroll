<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A saved value for one editable key of the public website (see config/cms.php). */
class CmsEntry extends Model
{
    protected $fillable = ['key', 'value', 'updated_by'];

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
