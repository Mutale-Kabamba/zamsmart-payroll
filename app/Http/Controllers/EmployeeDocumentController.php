<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use Illuminate\Validation\Rule;
use App\Models\DocumentRequirement;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Services\EmployeeDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeDocumentController extends Controller
{
    public function __construct(
        private readonly EmployeeDocumentService $documentService,
    ) {}

    /**
     * Top-level HR Documents Hub: all pending reviews, statuses, and bulk prompting.
     */
    public function index(Request $request): View
    {
        DocumentRequirement::ensureDefaultsSeeded();

        $filter = (string) $request->query('status', 'all');

        $query = EmployeeDocument::with(['employee', 'requirement', 'reviewer'])
            ->latest();

        if (in_array($filter, ['requested', 'uploaded', 'approved', 'rejected'], true)) {
            $query->where('status', $filter);
        } elseif ($filter === 'expiring') {
            $query->whereNotNull('expires_at')->whereDate('expires_at', '<=', now()->addDays(30));
        }

        $documents = $query->get();

        $counts = [
            'all' => EmployeeDocument::count(),
            'uploaded' => EmployeeDocument::where('status', 'uploaded')->count(),
            'requested' => EmployeeDocument::where('status', 'requested')->count(),
            'rejected' => EmployeeDocument::where('status', 'rejected')->count(),
            'approved' => EmployeeDocument::where('status', 'approved')->count(),
            'expiring' => EmployeeDocument::whereNotNull('expires_at')->whereDate('expires_at', '<=', now()->addDays(30))->count(),
        ];

        $requirements = DocumentRequirement::active()->get();
        $employees = Employee::where('status', 'active')->orderBy('staff_no')->get();

        return view('admin.documents.index', compact('documents', 'counts', 'filter', 'requirements', 'employees'));
    }

    /**
     * Per-employee Documents management page.
     */
    public function employeeIndex(Employee $employee): View
    {
        DocumentRequirement::ensureDefaultsSeeded();

        $employee->load(['documents.requirement', 'documents.reviewer', 'documents.uploader', 'activeContract']);
        $requirements = DocumentRequirement::active()->get();

        return view('admin.employees.documents', compact('employee', 'requirements'));
    }

    /**
     * Prompt a single employee for a required or custom document.
     */
    public function prompt(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'document_requirement_id' => ['nullable', 'integer', Rule::exists('document_requirements', 'id')->where('company_profile_id', Tenant::id())],
            'title' => ['required_without:document_requirement_id', 'nullable', 'string', 'max:160'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
        ]);

        $doc = $this->documentService->promptEmployee($employee, Auth::user(), $data);

        return back()->with('success', "Prompted {$employee->full_name} to upload \"{$doc->title}\".");
    }

    /**
     * Assign all active required onboarding document prompts to an employee.
     */
    public function assignRequired(Employee $employee): RedirectResponse
    {
        $created = $this->documentService->assignRequiredDocuments($employee, Auth::user());

        if ($created->isEmpty()) {
            return back()->with('success', "{$employee->full_name} already has all required onboarding documents assigned.");
        }

        return back()->with('success', "Assigned {$created->count()} required document prompt(s) to {$employee->full_name}.");
    }

    /**
     * Bulk prompt all active or selected employees for a document.
     */
    public function bulkPrompt(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_requirement_id' => ['nullable', 'integer', Rule::exists('document_requirements', 'id')->where('company_profile_id', Tenant::id())],
            'title' => ['required_without:document_requirement_id', 'nullable', 'string', 'max:160'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
            'target' => ['required', 'in:all_active,selected'],
            'employee_ids' => ['required_if:target,selected', 'array'],
            'employee_ids.*' => ['integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'skip_existing' => ['nullable', 'boolean'],
        ]);

        $employees = $data['target'] === 'all_active'
            ? Employee::where('status', 'active')->get()
            : Employee::whereIn('id', $data['employee_ids'] ?? [])->get();

        $result = $this->documentService->bulkPrompt(
            $employees,
            Auth::user(),
            $data,
            $request->boolean('skip_existing', true)
        );

        return back()->with('success', "Bulk prompt sent: {$result['created']} employee(s) prompted, {$result['skipped']} skipped (already assigned).");
    }

    /**
     * HR uploads a document directly on behalf of an employee (auto-approved).
     */
    public function uploadOnBehalf(Request $request, EmployeeDocument $employeeDocument): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $this->documentService->uploadFile(
            $employeeDocument,
            $request->file('file'),
            Auth::user(),
            $data['expires_at'] ?? null,
            true
        );

        return back()->with('success', "Uploaded and verified \"{$employeeDocument->title}\" on behalf of {$employeeDocument->employee->full_name}.");
    }

    /**
     * HR approves or rejects an employee's uploaded document.
     */
    public function review(Request $request, EmployeeDocument $employeeDocument): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ]);

        $this->documentService->reviewDocument(
            $employeeDocument,
            Auth::user(),
            $data['decision'],
            $data['review_note'] ?? null
        );

        $verb = $data['decision'] === 'approved' ? 'approved' : 'rejected (employee notified to re-upload)';

        return back()->with('success', "Document \"{$employeeDocument->title}\" {$verb}.");
    }

    /**
     * Delete a document prompt and its stored file.
     */
    public function destroy(EmployeeDocument $employeeDocument): RedirectResponse
    {
        if ($employeeDocument->file_path && Storage::disk('local')->exists($employeeDocument->file_path)) {
            Storage::disk('local')->delete($employeeDocument->file_path);
        }

        $title = $employeeDocument->title;
        $employeeDocument->delete();

        return back()->with('success', "Removed document request \"{$title}\".");
    }

    /**
     * Authorized private file download (HR Admin or owning Employee).
     */
    public function download(EmployeeDocument $employeeDocument): BinaryFileResponse
    {
        $user = Auth::user();
        if (! $user->isEmployerStaff() && $employeeDocument->employee->user_id !== $user->id) {
            abort(403);
        }

        if (! $employeeDocument->file_path || ! Storage::disk('local')->exists($employeeDocument->file_path)) {
            abort(404, 'Document file not found.');
        }

        return response()->download(
            Storage::disk('local')->path($employeeDocument->file_path),
            $employeeDocument->original_filename ?: basename($employeeDocument->file_path)
        );
    }
}
