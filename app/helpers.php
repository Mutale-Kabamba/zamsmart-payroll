<?php

use App\Support\Cms;

if (! function_exists('cms')) {
    /** Editable public-site text: the Super Admin's saved value, or the default from config/cms.php. */
    function cms(string $key, ?string $fallback = null): ?string
    {
        return Cms::get($key, $fallback);
    }
}
