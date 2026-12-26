<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\EmployeeImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Bulk employee onboarding: template → upload → check & map → import. */
class EmployeeImportController extends Controller
{
    public function __construct(private readonly EmployeeImportService $imports) {}

    public function create(): View
    {
        return view('admin.employees.import.upload', ['fields' => \App\Support\EmployeeFieldSetup::templateFields()]);
    }

    public function template(): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'zst').'.xlsx';
        $this->imports->writeTemplate($path);

        return response()->download($path, 'ZamSmart_Employee_Import_Template.xlsx')->deleteFileAfterSend();
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'file.mimes' => 'Upload an Excel (.xlsx) or CSV file.',
        ]);

        try {
            $token = $this->imports->upload($request->file('file'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'We could not read that file. Save it as .xlsx or .csv and try again.']);
        }

        return redirect()->route('employees.import.review', $token);
    }

    public function review(string $token): View|RedirectResponse
    {
        $draft = $this->imports->draft($token);
        if (! $draft) {
            return redirect()->route('employees.import.create')->withErrors(['file' => 'That import has expired. Upload the file again.']);
        }

        return view('admin.employees.import.review', [
            'token' => $token,
            'draft' => $draft,
            'report' => $this->imports->validate($draft),
            'fields' => \App\Support\EmployeeFieldSetup::templateFields(),
        ]);
    }

    public function mapping(Request $request, string $token): RedirectResponse
    {
        try {
            $this->imports->updateMapping($token, (array) $request->input('mapping', []));
        } catch (RuntimeException $e) {
            return redirect()->route('employees.import.create')->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('employees.import.review', $token)->with('success', 'Column matching updated and rows re-checked.');
    }

    public function commit(Request $request, string $token): RedirectResponse
    {
        try {
            [$imported, $invites] = $this->imports->commit($token, $request->boolean('create_portal_logins'), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['import' => $e->getMessage()]);
        }

        ActivityLog::record('people', "Imported {$imported} employees", route('employees.index'));
        $note = $invites ? " Portal sign-in details are being emailed to {$invites} of them." : '';

        return redirect()->route('employees.index')->with('success', "{$imported} employees imported with their contracts and document checklists.{$note}");
    }

    public function destroy(string $token): RedirectResponse
    {
        $this->imports->discard($token);

        return redirect()->route('employees.index')->with('success', 'Import cancelled. Nothing was saved.');
    }

    public function autoFix(string $token): RedirectResponse
    {
        try {
            $result = $this->imports->autoFixDraft($token);
        } catch (RuntimeException $e) {
            return redirect()->route('employees.import.create')->withErrors(['file' => $e->getMessage()]);
        }

        $parts = [];
        foreach (['nrc' => 'NRC', 'tpin' => 'TPIN', 'salary' => 'salary/allowance', 'email' => 'email', 'names' => 'name', 'contract_type' => 'contract type', 'staff_no' => 'Staff No'] as $k => $label) {
            if (($result['counts'][$k] ?? 0) > 0) {
                $parts[] = "{$result['counts'][$k]} {$label}";
            }
        }

        $message = $result['fixed_rows'] > 0
            ? "Smart Fixer updated {$result['fixed_rows']} ".($result['fixed_rows'] === 1 ? 'row' : 'rows').($parts ? ' ('.implode(', ', $parts).').' : '.')
            : 'No safe automatic formatting fixes were needed.';

        return redirect()->route('employees.import.review', $token)->with('success', $message);
    }

    public function updateRow(Request $request, string $token, int $index): RedirectResponse
    {
        try {
            $this->imports->updateRow($token, $index, (array) $request->input('values', []));
        } catch (RuntimeException $e) {
            return back()->withErrors(['import' => $e->getMessage()]);
        }

        return redirect()->route('employees.import.review', $token)->with('success', 'Row updated and re-checked.');
    }

    public function removeRow(string $token, int $index): RedirectResponse
    {
        try {
            $this->imports->removeRow($token, $index);
        } catch (RuntimeException $e) {
            return back()->withErrors(['import' => $e->getMessage()]);
        }

        return redirect()->route('employees.import.review', $token)->with('success', 'Row removed from this import.');
    }

    public function errorsCsv(string $token): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->imports->exportErrorsCsv($token);
    }
}
