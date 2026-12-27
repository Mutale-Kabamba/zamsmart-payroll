<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Names stored uploads from what the file really is, never from what the browser claims,
 * so an "invoice.php" that is really a PDF is stored as .pdf.
 */
class SafeUpload
{
    /** @param  array<int, string>  $allowed  the extensions the upload was validated against */
    public static function extension(UploadedFile $file, array $allowed, string $fallback = 'bin'): string
    {
        $allowed = array_map('strtolower', $allowed);
        $client = strtolower((string) $file->getClientOriginalExtension());
        $guessed = strtolower((string) $file->guessExtension());

        // Office files often sniff as "zip"; the client extension is fine when it's one we validated.
        if ($client !== '' && in_array($client, $allowed, true) && ($guessed === $client || in_array($guessed, ['zip', 'bin', 'txt', ''], true) || $client === 'jpeg' && $guessed === 'jpg')) {
            return $client;
        }

        return in_array($guessed, $allowed, true) ? $guessed : $fallback;
    }

    /** The content type detected from the file itself. */
    public static function mimeType(UploadedFile $file): string
    {
        return (string) ($file->getMimeType() ?: 'application/octet-stream');
    }
}
