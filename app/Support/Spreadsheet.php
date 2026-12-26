<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

/** Reads the first sheet of an uploaded Excel or CSV file as rows of trimmed strings. */
class Spreadsheet
{
    /**
     * @return array<int, array<int, string>> non-empty rows, header row first
     */
    public static function read(UploadedFile $file, int $maxRows = 5000): array
    {
        $reader = match (strtolower($file->getClientOriginalExtension())) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader,
            default => throw new RuntimeException('Upload an Excel (.xlsx) or CSV file.'),
        };

        $rows = [];
        $reader->open($file->getRealPath());
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = array_map(fn ($value) => self::cellToString($value), $row->toArray());
                    if (implode('', $values) === '') {
                        continue;
                    }
                    $rows[] = $values;
                    if (count($rows) > $maxRows + 1) {
                        throw new RuntimeException("That file has more than {$maxRows} rows. Split it into smaller files.");
                    }
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * Streams only the first $maxRows non-empty rows (for fast header/template scanning on large files).
     * Never throws on large files — stops reading immediately once the limit is reached.
     *
     * @return array<int, array<int, string>>
     */
    public static function readHead(UploadedFile $file, int $maxRows = 10): array
    {
        $reader = match (strtolower($file->getClientOriginalExtension())) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader,
            default => throw new RuntimeException('Upload an Excel (.xlsx) or CSV file.'),
        };

        $rows = [];
        $reader->open($file->getRealPath());
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = array_map(fn ($value) => self::cellToString($value), $row->toArray());
                    if (implode('', $values) === '') {
                        continue;
                    }
                    $rows[] = $values;
                    if (count($rows) >= $maxRows) {
                        break 2;
                    }
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /** Excel numbers like 1001234567.0 become "1001234567"; dates become YYYY-MM-DD. */
    public static function cellToString(mixed $value): string
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_float($value) && floor($value) == $value && abs($value) < 1e15 => sprintf('%.0f', $value),
            is_bool($value) => $value ? '1' : '0',
            default => trim((string) $value),
        };
    }

    /** Lower-case, punctuation-free header for matching ("NRC No." → "nrc no"). */
    public static function normalizeHeader(string $header): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9%]+/', ' ', strtolower($header))));
    }
}
