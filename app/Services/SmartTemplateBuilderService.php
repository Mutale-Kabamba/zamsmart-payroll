<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Support\EmployeeFieldSetup;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Smart Data & Template Builder:
 * Employer uploads their existing CSV/Excel spreadsheet → system detects standard & custom columns →
 * prompts with tick-boxes for any missing mandatory or recommended statutory fields (NRC, TPIN, NAPSA, NHIMA) →
 * builds and locks the company's custom Excel template.
 */
class SmartTemplateBuilderService
{
    public const RECOMMENDED_STATUTORY = ['nrc_number', 'tpin', 'napsa_ssn', 'nhima_number'];

    public function __construct(private readonly EmployeeImportService $imports) {}

    /**
     * Parses an uploaded Excel/CSV file's header row (and optional 1st data row as sample values)
     * and categorises columns into matched standard fields, new custom fields, missing mandatory,
     * and missing recommended statutory fields.
     *
     * @return array<string, mixed>
     */
    public function analyzeFile(UploadedFile $file): array
    {
        // Stream only the top rows so large Excel/CSV files (even 50,000+ rows) scan instantaneously.
        $rows = Spreadsheet::readHead($file, 15);
        if (empty($rows)) {
            throw new RuntimeException('The uploaded file does not contain a readable header row.');
        }

        // Auto-detect the real header row (skips report title/banner rows with fewer filled cells).
        $scanLimit = min(5, count($rows));
        $headerIdx = 0;
        $bestFilled = 0;
        for ($i = 0; $i < $scanLimit; $i++) {
            $filled = count(array_filter($rows[$i], fn ($v) => trim((string) $v) !== ''));
            if ($filled > $bestFilled) {
                $bestFilled = $filled;
                $headerIdx = $i;
            }
        }

        $rawHeaders = $rows[$headerIdx] ?? [];
        $headers = [];
        $colIndexes = [];
        foreach ($rawHeaders as $colIdx => $cell) {
            $clean = trim(rtrim(trim((string) $cell), '*'));
            if ($clean !== '') {
                $headers[] = $clean;
                $colIndexes[] = $colIdx;
            }
        }

        if (empty($headers)) {
            throw new RuntimeException('The uploaded file does not contain a readable header row.');
        }

        // Build a representative sample row by picking the first non-empty value per column from data rows.
        $dataRows = array_slice($rows, $headerIdx + 1);
        $sampleRow = [];
        foreach ($colIndexes as $pos => $origIdx) {
            $sampleRow[$pos] = '';
            foreach ($dataRows as $dRow) {
                $val = trim((string) ($dRow[$origIdx] ?? ''));
                if ($val !== '') {
                    $sampleRow[$pos] = $val;
                    break;
                }
            }
        }

        return $this->analyzeHeaders($headers, $sampleRow, $file->getClientOriginalName());
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, mixed>  $sampleRow
     * @return array<string, mixed>
     */
    public function analyzeHeaders(array $headers, array $sampleRow = [], string $filename = 'uploaded-template'): array
    {
        $mapping = $this->imports->guessMapping($headers);
        $matched = [];
        $custom = [];
        $matchedKeys = [];

        foreach ($headers as $index => $header) {
            $mappedKey = $mapping[$index] ?? null;
            $example = trim((string) ($sampleRow[$index] ?? ''));

            if ($mappedKey === 'full_name') {
                // Split into first_name & last_name automatically
                foreach (['first_name', 'last_name'] as $nk) {
                    if (! in_array($nk, $matchedKeys, true)) {
                        $matched[] = [
                            'header' => $header,
                            'field_key' => $nk,
                            'label' => EmployeeImportService::FIELDS[$nk]['label'],
                            'required' => true,
                            'locked' => true,
                            'example' => $example,
                        ];
                        $matchedKeys[] = $nk;
                    }
                }

                continue;
            }

            if ($mappedKey && isset(EmployeeImportService::FIELDS[$mappedKey]) && ! in_array($mappedKey, $matchedKeys, true)) {
                $isLocked = in_array($mappedKey, EmployeeFieldSetup::LOCKED_FIELDS, true);
                $matched[] = [
                    'header' => $header,
                    'field_key' => $mappedKey,
                    'label' => $header,
                    'required' => $isLocked || in_array($mappedKey, self::RECOMMENDED_STATUTORY, true),
                    'locked' => $isLocked,
                    'example' => $example,
                ];
                $matchedKeys[] = $mappedKey;
            } else {
                $slug = Str::slug($header, '_');
                if ($slug === '') {
                    continue;
                }
                $custom[] = [
                    'key' => Str::limit($slug, 50, ''),
                    'label' => Str::limit($header, 80, ''),
                    'required' => false,
                    'example' => Str::limit($example, 60, ''),
                    'include' => true,
                ];
            }
        }

        $missingMandatory = [];
        foreach (EmployeeFieldSetup::LOCKED_FIELDS as $key) {
            if (! in_array($key, $matchedKeys, true)) {
                $missingMandatory[] = [
                    'key' => $key,
                    'label' => EmployeeImportService::FIELDS[$key]['label'],
                ];
            }
        }

        $missingStatutory = [];
        foreach (self::RECOMMENDED_STATUTORY as $key) {
            if (! in_array($key, $matchedKeys, true)) {
                $missingStatutory[] = [
                    'key' => $key,
                    'label' => EmployeeImportService::FIELDS[$key]['label'],
                ];
            }
        }

        return [
            'filename' => $filename,
            'headers' => $headers,
            'matched' => $matched,
            'custom' => $custom,
            'missing_mandatory' => $missingMandatory,
            'missing_statutory' => $missingStatutory,
        ];
    }

    /**
     * Builds and locks the employer's custom employee field configuration & Excel template.
     *
     * @param  array<string, array<string, mixed>>  $matchedInput
     * @param  array<int, array<string, mixed>>  $customInput
     * @param  array<int, string>  $addStatutory
     */
    public function buildAndLock(
        CompanyProfile $company,
        array $matchedInput,
        array $customInput,
        array $addStatutory = [],
        bool $lock = true,
    ): void {
        $config = [];

        foreach (EmployeeImportService::FIELDS as $key => $meta) {
            $isLocked = in_array($key, EmployeeFieldSetup::LOCKED_FIELDS, true);
            $row = $matchedInput[$key] ?? null;

            $enabled = $isLocked
                || ($row && ! empty($row['enabled']))
                || in_array($key, $addStatutory, true);

            $required = $isLocked
                || ($row && ! empty($row['required']))
                || in_array($key, $addStatutory, true);

            $label = trim((string) ($row['label'] ?? ''));

            $config[$key] = [
                'enabled' => (bool) $enabled,
                'required' => (bool) ($enabled && $required),
                'label' => $label !== '' && $label !== $meta['label'] ? Str::limit($label, 60, '') : '',
            ];
        }

        $custom = [];
        $seenKeys = [];
        foreach ($customInput as $row) {
            if (! is_array($row) || empty($row['include'])) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = trim((string) ($row['key'] ?? '')) ?: Str::slug($label, '_');
            $key = Str::limit($key, 50, '');
            if ($key === '' || in_array($key, $seenKeys, true)) {
                continue;
            }
            $seenKeys[] = $key;
            $custom[] = [
                'key' => $key,
                'label' => Str::limit($label, 80, ''),
                'required' => ! empty($row['required']),
                'example' => Str::limit(trim((string) ($row['example'] ?? '')), 60, ''),
            ];
        }

        $company->update([
            'employee_fields_config' => $config,
            'custom_employee_fields' => $custom,
            'onboarding_completed_at' => $company->onboarding_completed_at ?? now(),
            'template_locked_at' => $lock ? now() : null,
        ]);
    }
}
