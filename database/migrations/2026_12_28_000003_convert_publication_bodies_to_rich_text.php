<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Publication bodies were Markdown; the editor now stores rich text HTML. Convert any existing ones. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('publications')->whereNotNull('body')->orderBy('id')->each(function ($row) {
            if (str_starts_with(ltrim($row->body), '<')) {
                return; // already HTML
            }

            $html = RichText::clean(Str::markdown($row->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
            DB::table('publications')->where('id', $row->id)->update(['body' => $html]);
        });
    }

    public function down(): void
    {
        // HTML is kept; it still displays correctly.
    }
};
