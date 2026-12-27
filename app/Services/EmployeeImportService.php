<?php

namespace App\Services;

use App\Jobs\SendEmployeePortalLoginJob;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Support\EmployeeFieldSetup;
use App\Support\Spreadsheet;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;

/**
 * Bulk employee onboarding from Excel or CSV:
 * upload → headers matched automatically (editable) → every row checked → import the valid rows in one transaction.
 *
 * The parsed file is kept as a short-lived JSON draft per employer, so HR can fix the column mapping without re-uploading.
 */
class EmployeeImportService
{
    public const MAX_ROWS = 2000;

    /**
     * Importable fields: label, whether required, and header names we recognise automatically.
     *
     * @var array<string, array{label: string, required?: bool, synonyms: array<int, string>, example: string}>
     */
    public const FIELDS = [
        'staff_no' => ['label' => 'Staff No', 'synonyms' => ['staff no', 'staff number', 'employee no', 'employee number', 'emp no', 'emp id', 'employee id', 'payroll no', 'man no'], 'example' => ''],
        'first_name' => ['label' => 'First name', 'required' => true, 'synonyms' => ['first name', 'firstname', 'given name', 'forename', 'name'], 'example' => 'Chileshe'],
        'last_name' => ['label' => 'Last name', 'required' => true, 'synonyms' => ['last name', 'lastname', 'surname', 'family name'], 'example' => 'Banda'],
        'nrc_number' => ['label' => 'NRC', 'synonyms' => ['nrc', 'nrc number', 'nrc no', 'national registration', 'id number', 'national id'], 'example' => '123456/10/1'],
        'tpin' => ['label' => 'TPIN', 'synonyms' => ['tpin', 'tax pin', 'zra tpin', 'taxpayer pin'], 'example' => '1001234567'],
        'napsa_ssn' => ['label' => 'NAPSA SSN', 'synonyms' => ['napsa', 'napsa ssn', 'napsa no', 'napsa number', 'ssn', 'social security number'], 'example' => '123456789'],
        'nhima_number' => ['label' => 'NHIMA No', 'synonyms' => ['nhima', 'nhima no', 'nhima number', 'nhis'], 'example' => ''],
        'email' => ['label' => 'Email', 'synonyms' => ['email', 'e-mail', 'email address', 'work email'], 'example' => 'chileshe@example.com'],
        'whatsapp_phone' => ['label' => 'Phone / WhatsApp', 'synonyms' => ['phone', 'mobile', 'cell', 'whatsapp', 'phone number', 'mobile number', 'contact'], 'example' => '0977123456'],
        'job_title' => ['label' => 'Job title', 'synonyms' => ['job title', 'title', 'position', 'designation', 'role', 'occupation'], 'example' => 'Accounts Clerk'],
        'department' => ['label' => 'Department', 'synonyms' => ['department', 'dept', 'section', 'unit', 'division'], 'example' => 'Finance'],
        'job_category' => ['label' => 'Job category', 'synonyms' => ['job category', 'category', 'grade', 'wage category'], 'example' => 'general'],
        'hire_date' => ['label' => 'Hire date', 'synonyms' => ['hire date', 'date hired', 'start date', 'date joined', 'joining date', 'employment date', 'engagement date'], 'example' => '2026-01-15'],
        'payment_method' => ['label' => 'Payment method', 'synonyms' => ['payment method', 'pay method', 'payment mode', 'pay mode'], 'example' => 'bank'],
        'bank_name' => ['label' => 'Bank / provider', 'synonyms' => ['bank', 'bank name', 'provider', 'mobile money provider'], 'example' => 'Zanaco'],
        'bank_branch' => ['label' => 'Branch', 'synonyms' => ['branch', 'bank branch', 'branch name', 'sort code'], 'example' => 'Cairo Road'],
        'bank_account_no' => ['label' => 'Account / mobile no', 'synonyms' => ['account', 'account no', 'account number', 'bank account', 'acc no', 'mobile money number'], 'example' => '0123456789012'],
        'contract_type' => ['label' => 'Contract type', 'synonyms' => ['contract type', 'contract', 'employment type', 'terms'], 'example' => 'permanent'],
        'basic_salary' => ['label' => 'Basic salary', 'required' => true, 'synonyms' => ['basic salary', 'basic', 'basic pay', 'monthly salary', 'base salary', 'gross basic'], 'example' => '8500'],
        'housing_allowance' => ['label' => 'Housing allowance', 'synonyms' => ['housing', 'housing allowance', 'rent allowance'], 'example' => '2000'],
        'transport_allowance' => ['label' => 'Transport allowance', 'synonyms' => ['transport', 'transport allowance', 'travel allowance'], 'example' => '600'],
        'contract_end_date' => ['label' => 'Contract end date', 'synonyms' => ['contract end', 'end date', 'contract end date', 'expiry date'], 'example' => ''],
        'gratuity_percent' => ['label' => 'Gratuity %', 'synonyms' => ['gratuity', 'gratuity %', 'gratuity percent', 'gratuity rate'], 'example' => ''],
    ];

    /** Fields that hold identifiers: always kept as text so leading zeros and long numbers survive. */
    private const ID_FIELDS = ['staff_no', 'nrc_number', 'tpin', 'napsa_ssn', 'nhima_number', 'whatsapp_phone', 'bank_account_no', 'bank_branch'];

    /** Excel template built specifically from what THIS employer chose to collect. */
    public function writeTemplate(string $path): void
    {
        $header = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '05214F');
        $text = new Style(format: '@');
        $templateFields = array_values(EmployeeFieldSetup::templateFields());

        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(new Row(array_map(
            fn ($field) => new StringCell($field['label'].(! empty($field['required']) ? ' *' : ''), $header),
            $templateFields
        )));
        $writer->addRow(new Row(array_map(
            fn ($field) => new StringCell($field['example'] ?? '', $text),
            $templateFields
        )));
        $writer->close();
    }

    /**
     * Reads the upload and stores it as a draft. Returns the draft token.
     */
    public function upload(UploadedFile $file): string
    {
        $rows = Spreadsheet::read($file, self::MAX_ROWS);

        if (count($rows) < 2) {
            throw new RuntimeException('The file needs a header row and at least one employee.');
        }

        $headers = array_map(fn ($h) => trim(rtrim(trim((string) $h), '*')), array_shift($rows));
        $width = count($headers);
        $rows = array_map(fn ($row) => array_pad(array_slice($row, 0, $width), $width, ''), $rows);

        $this->pruneOldDrafts();
        $token = Str::random(32);
        $this->saveDraft($token, [
            'filename' => $file->getClientOriginalName(),
            'headers' => $headers,
            'mapping' => $this->guessMapping($headers),
            'rows' => $rows,
            'created_at' => now()->toIso8601String(),
        ]);

        return $token;
    }

    /**
     * Header index → field key, matched by our synonyms (exact first, then contains).
     *
     * @param  array<int, string>  $headers
     * @return array<int, string|null>
     */
    public function guessMapping(array $headers): array
    {
        $mapping = [];
        $taken = [];
        $employerFields = EmployeeFieldSetup::allFields();
        $customFields = EmployeeFieldSetup::customFields();

        foreach ([true, false] as $exact) {
            foreach ($headers as $index => $header) {
                if (isset($mapping[$index])) {
                    continue;
                }
                $normalized = $this->normalizeHeader($header);
                foreach (self::FIELDS as $key => $field) {
                    if (isset($taken[$key])) {
                        continue;
                    }
                    $customLabel = $this->normalizeHeader($employerFields[$key]['label'] ?? '');
                    $labels = array_filter([...$field['synonyms'], $this->normalizeHeader($field['label']), $customLabel]);
                    $match = $exact
                        ? in_array($normalized, $labels, true)
                        : collect($labels)->contains(fn ($s) => strlen($s) > 3 && str_contains($normalized, $s));
                    if ($match) {
                        $mapping[$index] = $key;
                        $taken[$key] = true;
                        break;
                    }
                }
                if (! isset($mapping[$index])) {
                    foreach ($customFields as $cf) {
                        $cKey = 'custom:'.$cf['key'];
                        if (isset($taken[$cKey])) {
                            continue;
                        }
                        $cLabel = $this->normalizeHeader($cf['label']);
                        $match = $exact
                            ? $normalized === $cLabel
                            : (strlen($cLabel) > 3 && str_contains($normalized, $cLabel));
                        if ($match) {
                            $mapping[$index] = $cKey;
                            $taken[$cKey] = true;
                            break;
                        }
                    }
                }
            }
        }

        // A single "Full name" column fills first and last name.
        foreach ($headers as $index => $header) {
            if (! isset($mapping[$index]) && in_array($this->normalizeHeader($header), ['full name', 'employee name', 'names'], true)
                && ! isset($taken['first_name']) && ! isset($taken['last_name'])) {
                $mapping[$index] = 'full_name';
            }
        }

        return array_replace(array_fill(0, count($headers), null), $mapping);
    }

    /** @return array<string, mixed>|null */
    public function draft(string $token): ?array
    {
        $path = $this->draftPath($token);

        return Storage::disk()->exists($path) ? json_decode(Storage::disk()->get($path), true) : null;
    }

    /** @param  array<int, string|null>  $mapping */
    public function updateMapping(string $token, array $mapping): void
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        $customKeys = array_map(fn ($cf) => 'custom:'.$cf['key'], EmployeeFieldSetup::customFields());
        $allowed = [...array_keys(self::FIELDS), ...$customKeys, 'full_name'];
        $clean = [];
        foreach (array_keys($draft['headers']) as $index) {
            $value = $mapping[$index] ?? null;
            $clean[$index] = in_array($value, $allowed, true) ? $value : null;
        }
        $draft['mapping'] = $clean;
        $this->saveDraft($token, $draft);
    }

    public function discard(string $token): void
    {
        Storage::disk()->delete($this->draftPath($token));
    }

    /**
     * Automatically fixes common formatting issues across every row in the draft JSON.
     *
     * @return array{fixed_rows: int, counts: array<string, int>}
     */
    public function autoFixDraft(string $token): array
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        $mapping = $draft['mapping'];
        $rows = $draft['rows'];

        $colFor = [];
        foreach ($mapping as $idx => $field) {
            if ($field) {
                $colFor[$field] = $idx;
            }
        }

        $counts = [
            'nrc' => 0,
            'tpin' => 0,
            'salary' => 0,
            'email' => 0,
            'names' => 0,
            'contract_type' => 0,
            'staff_no' => 0,
        ];
        $fixedRows = 0;

        $existingStaff = Employee::query()->pluck('staff_no')->map(fn ($v) => strtoupper((string) $v))->flip()->all();
        $usedStaff = $existingStaff;

        // Track next numeric suffix for auto-assigning duplicate Staff Nos.
        $nextNum = 1;
        $prefix = \App\Support\Tenant::company()?->staff_no_prefix ?: 'EMP-';
        foreach (array_keys($existingStaff) as $code) {
            if (preg_match('/(\d+)$/', $code, $m)) {
                $nextNum = max($nextNum, ((int) $m[1]) + 1);
            }
        }

        $emailTypos = [
            '@gamil.com' => '@gmail.com',
            '@gmial.com' => '@gmail.com',
            '@gmal.com' => '@gmail.com',
            '@gmail.co' => '@gmail.com',
            '@yaho.com' => '@yahoo.com',
            '@yahooo.com' => '@yahoo.com',
            '@hotnail.com' => '@hotmail.com',
            '@outlok.com' => '@outlook.com',
        ];

        foreach ($rows as $rIdx => $row) {
            $changed = false;

            // Trim all cells
            foreach ($row as $cIdx => $val) {
                $trimmed = trim(preg_replace('/\s+/', ' ', (string) $val));
                if ($trimmed !== (string) $val) {
                    $row[$cIdx] = $trimmed;
                    $changed = true;
                }
            }

            // Fix NRC format using shared ZambiaInput normalizer (e.g. 123456101 -> 123456/10/1)
            if (isset($colFor['nrc_number'])) {
                $c = $colFor['nrc_number'];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '') {
                    $formatted = \App\Support\ZambiaInput::normalizeNrc($orig);
                    if ($formatted && $formatted !== $orig && \App\Support\ZambiaInput::isValidNrc($formatted)) {
                        $row[$c] = $formatted;
                        $counts['nrc']++;
                        $changed = true;
                    }
                }
            }

            // Fix TPIN using shared ZambiaInput normalizer (strip spaces/dashes/Excel .0 -> 10 digits)
            if (isset($colFor['tpin'])) {
                $c = $colFor['tpin'];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '') {
                    $digits = \App\Support\ZambiaInput::normalizeDigits($orig);
                    if ($digits && \App\Support\ZambiaInput::isValidTpin($digits) && $digits !== $orig) {
                        $row[$c] = $digits;
                        $counts['tpin']++;
                        $changed = true;
                    }
                }
            }

            // Fix Phone / WhatsApp (supports Airtel 097/077/057, MTN 096/076/056, Zamtel 095/075/055, and international E.164)
            if (isset($colFor['whatsapp_phone'])) {
                $c = $colFor['whatsapp_phone'];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '') {
                    $norm = \App\Support\ZambiaInput::normalizePhone($orig);
                    if ($norm && $norm !== $orig && \App\Support\ZambiaInput::isValidPhone($norm)) {
                        $row[$c] = $norm;
                        $changed = true;
                    }
                }
            }

            // Normalize bank name to BOZ canonical short name (e.g. "ZANACO PLC" -> "Zanaco")
            if (isset($colFor['bank_name'])) {
                $c = $colFor['bank_name'];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '') {
                    $canonical = \App\Models\Bank::canonicalName($orig);
                    if ($canonical && $canonical !== $orig) {
                        $row[$c] = $canonical;
                        $changed = true;
                    }
                }
            }

            // Fix salary & allowance currency text (e.g. "K 12,500/mo" -> "12500.00")
            foreach (['basic_salary', 'housing_allowance', 'transport_allowance'] as $moneyField) {
                if (! isset($colFor[$moneyField])) {
                    continue;
                }
                $c = $colFor[$moneyField];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig === '') {
                    continue;
                }
                $cleaned = preg_replace('/(\/mo|\/month|per\s*month|zmw|kwacha|k|,|\s)/i', '', $orig);
                if (is_numeric($cleaned)) {
                    $formatted = number_format((float) $cleaned, 2, '.', '');
                    if ($orig !== $formatted && ! is_numeric($orig)) {
                        $row[$c] = $formatted;
                        $counts['salary']++;
                        $changed = true;
                    }
                }
            }

            // Fix email casing & common domain typos
            if (isset($colFor['email'])) {
                $c = $colFor['email'];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '') {
                    $fixed = str_replace(' ', '', strtolower($orig));
                    foreach ($emailTypos as $bad => $good) {
                        if (str_ends_with($fixed, $bad)) {
                            $fixed = substr($fixed, 0, -strlen($bad)).$good;
                        }
                    }
                    if ($fixed !== $orig) {
                        $row[$c] = $fixed;
                        $counts['email']++;
                        $changed = true;
                    }
                }
            }

            // Fix ALL-CAPS / lowercase names
            foreach (['first_name', 'last_name', 'full_name'] as $nameField) {
                if (! isset($colFor[$nameField])) {
                    continue;
                }
                $c = $colFor[$nameField];
                $orig = trim((string) ($row[$c] ?? ''));
                if ($orig !== '' && ($orig === strtoupper($orig) || $orig === strtolower($orig))) {
                    $fixed = Str::title(strtolower($orig));
                    if ($fixed !== $orig) {
                        $row[$c] = $fixed;
                        $counts['names']++;
                        $changed = true;
                    }
                }
            }

            // Normalize contract type aliases
            if (isset($colFor['contract_type'])) {
                $c = $colFor['contract_type'];
                $orig = strtolower(trim((string) ($row[$c] ?? '')));
                $mapped = match (true) {
                    $orig === '' => '',
                    str_contains($orig, 'perm') => 'permanent',
                    (bool) preg_match('/fixed|ftc|term|contract/', $orig) => 'fixed_term',
                    (bool) preg_match('/casual|temp/', $orig) => 'casual',
                    default => $row[$c],
                };
                if ($mapped !== '' && $mapped !== $row[$c]) {
                    $row[$c] = $mapped;
                    $counts['contract_type']++;
                    $changed = true;
                }
            }

            // Auto-assign next free Staff No on duplicates
            if (isset($colFor['staff_no'])) {
                $c = $colFor['staff_no'];
                $val = strtoupper(trim((string) ($row[$c] ?? '')));
                if ($val !== '') {
                    if (isset($usedStaff[$val])) {
                        do {
                            $candidate = $prefix.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
                            $nextNum++;
                        } while (isset($usedStaff[strtoupper($candidate)]));
                        $row[$c] = $candidate;
                        $usedStaff[strtoupper($candidate)] = true;
                        $counts['staff_no']++;
                        $changed = true;
                    } else {
                        $usedStaff[$val] = true;
                    }
                }
            }

            if ($changed) {
                $rows[$rIdx] = $row;
                $fixedRows++;
            }
        }

        $draft['rows'] = $rows;
        $this->saveDraft($token, $draft);

        return ['fixed_rows' => $fixedRows, 'counts' => $counts];
    }

    /** Updates one row in the draft JSON by 0-based row index. */
    public function updateRow(string $token, int $rowIndex, array $values): void
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        if (! isset($draft['rows'][$rowIndex])) {
            throw new RuntimeException('Row not found in this import draft.');
        }

        foreach (array_keys($draft['headers']) as $colIdx) {
            if (array_key_exists($colIdx, $values)) {
                $draft['rows'][$rowIndex][$colIdx] = trim((string) $values[$colIdx]);
            }
        }

        $this->saveDraft($token, $draft);
    }

    /** Removes a row from the draft JSON by 0-based row index. */
    public function removeRow(string $token, int $rowIndex): void
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        if (! isset($draft['rows'][$rowIndex])) {
            throw new RuntimeException('Row not found in this import draft.');
        }

        array_splice($draft['rows'], $rowIndex, 1);
        $this->saveDraft($token, $draft);
    }

    /** Streams a CSV containing only rows that still have errors, with an Issues column appended. */
    public function exportErrorsCsv(string $token): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        $report = $this->validate($draft);

        return response()->streamDownload(function () use ($draft, $report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [...$draft['headers'], 'Issues to Fix']);
            foreach ($report['rows'] as $i => $row) {
                if ($row['errors'] !== []) {
                    fputcsv($out, [...($draft['rows'][$i] ?? []), implode(' | ', $row['errors'])]);
                }
            }
            fclose($out);
        }, 'ZamSmart_Import_Rows_To_Fix.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Applies the mapping and checks every row against the employer's existing staff.
     *
     * @param  array<string, mixed>  $draft
     * @return array{rows: array<int, array{line: int, data: array<string, mixed>, errors: array<int, string>, warnings: array<int, string>}>, valid: int, invalid: int, missing_required: array<int, string>}
     */
    public function validate(array $draft): array
    {
        $mapping = $draft['mapping'];
        $mapped = array_filter($mapping);
        $missing = [];
        $templateFields = EmployeeFieldSetup::templateFields();
        foreach ($templateFields as $key => $field) {
            $covered = in_array($key, $mapped, true) || (in_array($key, ['first_name', 'last_name'], true) && in_array('full_name', $mapped, true));
            if (! empty($field['required']) && ! $covered) {
                $missing[] = $field['label'];
            }
        }

        $existingStaffNos = Employee::query()->pluck('staff_no')->map(fn ($v) => strtoupper((string) $v))->flip();
        $existingNrcs = Employee::query()->whereNotNull('nrc_number')->pluck('nrc_number')->map(fn ($v) => $this->normalizeNrc($v))->flip();
        $existingEmails = User::query()->pluck('email')->map(fn ($v) => strtolower($v))->flip();

        $seenStaff = [];
        $seenNrc = [];
        $seenEmail = [];
        $results = [];

        foreach ($draft['rows'] as $i => $row) {
            $data = [];
            foreach ($mapping as $index => $field) {
                if ($field) {
                    $data[$field] = trim((string) ($row[$index] ?? ''));
                }
            }
            if (isset($data['full_name'])) {
                $parts = preg_split('/\s+/', $data['full_name'], 2);
                $data['first_name'] = $data['first_name'] ?? ($parts[0] ?? '');
                $data['last_name'] = $data['last_name'] ?? ($parts[1] ?? '');
                unset($data['full_name']);
            }

            [$data, $errors, $warnings] = $this->checkRow($data);

            if (! empty($data['staff_no'])) {
                $key = strtoupper($data['staff_no']);
                if ($existingStaffNos->has($key)) {
                    $errors[] = "Staff No {$data['staff_no']} already exists.";
                } elseif (isset($seenStaff[$key])) {
                    $errors[] = "Staff No {$data['staff_no']} is repeated in this file (line {$seenStaff[$key]}).";
                }
                $seenStaff[$key] = $i + 2;
            }
            if (! empty($data['nrc_number'])) {
                $key = $this->normalizeNrc($data['nrc_number']);
                if ($existingNrcs->has($key)) {
                    $errors[] = "NRC {$data['nrc_number']} already belongs to an employee.";
                } elseif (isset($seenNrc[$key])) {
                    $errors[] = "NRC {$data['nrc_number']} is repeated in this file (line {$seenNrc[$key]}).";
                }
                $seenNrc[$key] = $i + 2;
            }
            if (! empty($data['email'])) {
                $key = strtolower($data['email']);
                if (isset($seenEmail[$key])) {
                    $warnings[] = "Email is repeated in this file (line {$seenEmail[$key]}); only the first can get a portal login.";
                } elseif ($existingEmails->has($key)) {
                    $warnings[] = 'Email already has a ZamSmart login, so no new portal login will be created.';
                }
                $seenEmail[$key] = $i + 2;
            }

            $results[] = ['line' => $i + 2, 'data' => $data, 'errors' => $errors, 'warnings' => $warnings];
        }

        $invalid = count(array_filter($results, fn ($r) => $r['errors'] !== []));

        return [
            'rows' => $results,
            'valid' => $missing ? 0 : count($results) - $invalid,
            'invalid' => $invalid,
            'missing_required' => $missing,
        ];
    }

    /**
     * Imports every valid row in one transaction. Returns [imported count, portal invites queued].
     *
     * @return array{0: int, 1: int}
     */
    public function commit(string $token, bool $createPortalLogins, User $by): array
    {
        $draft = $this->draft($token) ?? throw new RuntimeException('This import has expired. Upload the file again.');
        $report = $this->validate($draft);
        if ($report['missing_required']) {
            throw new RuntimeException('Match these columns first: '.implode(', ', $report['missing_required']).'.');
        }

        $valid = array_filter($report['rows'], fn ($r) => $r['errors'] === []);
        if ($valid === []) {
            throw new RuntimeException('There are no valid rows to import.');
        }

        $documents = app(EmployeeDocumentService::class);
        $invites = [];

        DB::transaction(function () use ($valid, $createPortalLogins, $by, $documents, &$invites) {
            foreach ($valid as $row) {
                $data = $row['data'];

                $userId = null;
                if ($createPortalLogins && ! empty($data['email']) && ! User::where('email', $data['email'])->exists()) {
                    $user = User::create([
                        'name' => "{$data['first_name']} {$data['last_name']}",
                        'email' => $data['email'],
                        'password' => Str::password(32),
                        'role' => User::ROLE_EMPLOYEE,
                        'company_profile_id' => Tenant::id(),
                    ]);
                    $userId = $user->id;
                    $invites[] = $user->id;
                }

                $customValues = [];
                foreach ($data as $k => $v) {
                    if (str_starts_with($k, 'custom:')) {
                        $customValues[substr($k, 7)] = $v;
                    }
                }

                $employee = Employee::create([
                    'user_id' => $userId,
                    'staff_no' => $data['staff_no'] ?: Employee::nextStaffNo(),
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'nrc_number' => $data['nrc_number'] ?: null,
                    'tpin' => $data['tpin'] ?: null,
                    'napsa_ssn' => $data['napsa_ssn'] ?: null,
                    'nhima_number' => $data['nhima_number'] ?: null,
                    'email' => $data['email'] ?: null,
                    'whatsapp_phone' => $data['whatsapp_phone'] ?: null,
                    'job_title' => $data['job_title'],
                    'department' => $data['department'] ?: null,
                    'job_category' => $data['job_category'],
                    'bank_name' => $data['bank_name'] ?: null,
                    'bank_branch' => $data['bank_branch'] ?: null,
                    'bank_account_no' => $data['bank_account_no'] ?: null,
                    'payment_method' => $data['payment_method'],
                    'hire_date' => $data['hire_date'],
                    'annual_leave_balance' => 0,
                    'status' => 'active',
                    'custom_fields' => $customValues ?: null,
                ]);

                EmployeeContract::create([
                    'employee_id' => $employee->id,
                    'contract_type' => $data['contract_type'],
                    'basic_salary' => $data['basic_salary'],
                    'housing_allowance' => $data['housing_allowance'],
                    'transport_allowance' => $data['transport_allowance'],
                    'other_taxable_allowances' => 0,
                    'non_taxable_allowances' => 0,
                    'recurring_earnings' => [],
                    'recurring_deductions' => [],
                    'gratuity_rate' => $data['contract_type'] === 'fixed_term' ? ($data['gratuity_percent'] ?? 25) / 100 : 0,
                    'start_date' => $data['hire_date'],
                    'end_date' => $data['contract_end_date'] ?: null,
                    'is_active' => true,
                ]);

                $documents->assignRequiredDocuments($employee, $by, sendEmail: false);
            }
        });

        // Sign-in details are generated and emailed in the background, one employee at a time.
        foreach ($invites as $userId) {
            SendEmployeePortalLoginJob::dispatch($userId)->afterCommit();
        }

        $this->discard($token);

        return [count($valid), count($invites)];
    }

    /**
     * Normalises one row and lists what's wrong with it.
     *
     * @param  array<string, string>  $data
     * @return array{0: array<string, mixed>, 1: array<int, string>, 2: array<int, string>}
     */
    private function checkRow(array $data): array
    {
        $errors = [];
        $warnings = [];
        $get = fn (string $key) => trim((string) ($data[$key] ?? ''));

        $clean = array_fill_keys(array_keys(self::FIELDS), '');
        foreach ($clean as $key => $_) {
            $clean[$key] = $get($key);
        }

        foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
            if ($clean[$key] === '') {
                $errors[] = "{$label} is missing.";
            }
        }

        $salary = $this->toNumber($clean['basic_salary']);
        if ($salary === null || $salary < 0) {
            $errors[] = $clean['basic_salary'] === '' ? 'Basic salary is missing.' : "Basic salary \"{$clean['basic_salary']}\" is not a number.";
        }
        $clean['basic_salary'] = round((float) $salary, 2);

        foreach (['housing_allowance' => 'Housing allowance', 'transport_allowance' => 'Transport allowance'] as $key => $label) {
            $value = $clean[$key] === '' ? 0.0 : $this->toNumber($clean[$key]);
            if ($value === null || $value < 0) {
                $errors[] = "{$label} \"{$clean[$key]}\" is not a number.";
            }
            $clean[$key] = round((float) $value, 2);
        }

        if ($clean['nrc_number'] !== '') {
            $nrc = preg_replace('/\s+/', '', $clean['nrc_number']);
            if (! preg_match('/^\d{6}\/\d{2}\/\d$/', $nrc)) {
                $errors[] = "NRC \"{$clean['nrc_number']}\" should look like 123456/10/1.";
            }
            $clean['nrc_number'] = $nrc;
        }
        if ($clean['tpin'] !== '' && ! preg_match('/^\d{10}$/', $clean['tpin'])) {
            $errors[] = "TPIN \"{$clean['tpin']}\" should be 10 digits.";
        }
        if ($clean['email'] !== '' && ! filter_var($clean['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email \"{$clean['email']}\" is not valid.";
        }

        $clean['hire_date'] = $this->toDate($clean['hire_date'], 'Hire date', $errors) ?? '';
        if ($clean['hire_date'] === '') {
            $clean['hire_date'] = now()->toDateString();
            $warnings[] = 'No hire date — today\'s date will be used.';
        }
        $clean['contract_end_date'] = $this->toDate($clean['contract_end_date'], 'Contract end date', $errors) ?? '';

        $type = strtolower($clean['contract_type']);
        if ($type === '' || str_contains($type, 'perm')) {
            $clean['contract_type'] = 'permanent';
        } elseif (preg_match('/fixed|term|contract/', $type)) {
            $clean['contract_type'] = 'fixed_term';
        } elseif (preg_match('/casual|temp/', $type)) {
            $clean['contract_type'] = 'casual';
        } else {
            $errors[] = "Contract type \"{$clean['contract_type']}\" should be permanent, fixed term or casual.";
            $clean['contract_type'] = 'permanent';
        }

        $gratuity = $clean['gratuity_percent'] === '' ? null : $this->toNumber(rtrim($clean['gratuity_percent'], '%'));
        $clean['gratuity_percent'] = $gratuity === null ? null : ($gratuity <= 1 ? $gratuity * 100 : $gratuity);

        $clean['job_title'] = $clean['job_title'] ?: 'Employee';
        $category = strtolower($clean['job_category']);
        $clean['job_category'] = in_array($category, ['domestic', 'general', 'shop', 'skilled', 'management'], true) ? $category : 'general';
        if ($category !== '' && $clean['job_category'] !== $category) {
            $warnings[] = "Job category \"{$clean['job_category']}\" isn't recognised; using General.";
        }

        $method = strtolower($clean['payment_method']);
        $clean['payment_method'] = match (true) {
            (bool) preg_match('/mobile|momo|airtel|mtn|zamtel/', $method) => 'mobile_money',
            (bool) preg_match('/cash/', $method) => 'cash',
            $method === '' && $clean['bank_account_no'] === '' => 'cash',
            default => 'bank',
        };
        if ($clean['payment_method'] !== 'cash' && $clean['bank_account_no'] === '') {
            $warnings[] = 'No account or mobile number — add it before the first payroll.';
        } elseif ($clean['payment_method'] !== 'cash') {
            if ($clean['payment_method'] === 'mobile_money' && trim((string) $clean['bank_name']) === '' && preg_match('/airtel|mtn|zamtel/', $method)) {
                $clean['bank_name'] = $method; // "Airtel" in the payment column names the provider
            }
            $normalized = \App\Support\PaymentDetails::normalize($clean);
            $clean['bank_name'] = $normalized['bank_name'] ?? $clean['bank_name'];
            $clean['bank_account_no'] = $normalized['bank_account_no'] ?? $clean['bank_account_no'];
            foreach (\App\Support\PaymentDetails::problems($clean['payment_method'], $clean['bank_name'], $clean['bank_account_no']) as $problem) {
                $warnings[] = $problem.' Fix it before the first payroll.';
            }
        }

        return [$clean, $errors, $warnings];
    }

    /** @param  array<int, string>  $errors */
    private function toDate(string $value, string $label, array &$errors): ?string
    {
        if ($value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString(); // Excel serial date
        }
        foreach (['Y-m-d', 'd/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y', 'd.m.Y', 'd M Y', 'j M Y', 'd F Y', 'j F Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }
            // Reject roll-overs such as 31/02/2026 by requiring the date to print back the same way.
            if ($date && strcasecmp($date->format($format), $value) === 0) {
                return $date->toDateString();
            }
        }
        $errors[] = "{$label} \"{$value}\" isn't a date we understand — use YYYY-MM-DD or DD/MM/YYYY.";

        return null;
    }

    private function toNumber(string $value): ?float
    {
        $value = str_ireplace(['zmw', 'k', ',', ' '], '', $value);

        return is_numeric($value) ? (float) $value : null;
    }

    private function normalizeHeader(string $header): string
    {
        return Spreadsheet::normalizeHeader($header);
    }

    private function normalizeNrc(?string $nrc): string
    {
        return preg_replace('/[^0-9]/', '', (string) $nrc);
    }

    /** @param  array<string, mixed>  $draft */
    private function saveDraft(string $token, array $draft): void
    {
        Storage::disk()->put($this->draftPath($token), json_encode($draft));
    }

    private function draftPath(string $token): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{32}$/', $token), 404);

        return 'companies/'.Tenant::id().'/imports/'.$token.'.json';
    }

    private function pruneOldDrafts(): void
    {
        $disk = Storage::disk();
        foreach ($disk->files('companies/'.Tenant::id().'/imports') as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
