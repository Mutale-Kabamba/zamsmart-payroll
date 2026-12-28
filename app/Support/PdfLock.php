<?php

namespace App\Support;

use App\Models\Employee;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Str;

/**
 * Applies native PDF password encryption using an employee's self-set unlock code.
 * Locked PDFs open only with the employee's code (encrypted at rest in the database).
 */
class PdfLock
{
    public static function apply(PDF $pdf, ?Employee $employee): PDF
    {
        $code = $employee?->document_unlock_code;
        if (filled($code)) {
            $pdf->setEncryption((string) $code, Str::random(24), ['print']);
        }

        return $pdf;
    }
}
