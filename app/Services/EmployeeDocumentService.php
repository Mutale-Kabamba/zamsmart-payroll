<?php

namespace App\Services;

use App\Mail\DocumentRequestedMail;
use App\Models\DocumentRequirement;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EmployeeDocumentService
{
    /**
     * Prompt a single employee to upload a required or custom document.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function promptEmployee(
        Employee $employee,
        User $requester,
        array $attributes,
        bool $sendEmail = true
    ): EmployeeDocument {
        $requirement = ! empty($attributes['document_requirement_id'])
            ? DocumentRequirement::find($attributes['document_requirement_id'])
            : null;

        $title = trim((string) ($attributes['title'] ?? $requirement?->name ?? ''));
        $instructions = isset($attributes['instructions']) && trim((string) $attributes['instructions']) !== ''
            ? trim((string) $attributes['instructions'])
            : $requirement?->description;

        $doc = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_requirement_id' => $requirement?->id,
            'title' => $title,
            'instructions' => $instructions,
            'status' => 'requested',
            'due_date' => ! empty($attributes['due_date']) ? $attributes['due_date'] : null,
            'requested_by' => $requester->id,
        ]);

        if ($sendEmail) {
            $this->notifyEmployee($employee, collect([$doc]));
        }

        return $doc;
    }

    /**
     * Assign all active required document prompts to an employee (skipping any already assigned).
     *
     * @return Collection<int, EmployeeDocument>
     */
    public function assignRequiredDocuments(
        Employee $employee,
        ?User $requester = null,
        ?string $dueDate = null,
        bool $sendEmail = true
    ): Collection {
        DocumentRequirement::ensureDefaultsSeeded();

        $requirements = DocumentRequirement::active()->where('is_required', true)->get();
        $existingReqIds = $employee->documents()
            ->whereNotNull('document_requirement_id')
            ->pluck('document_requirement_id')
            ->all();

        $created = collect();
        foreach ($requirements as $req) {
            if (in_array($req->id, $existingReqIds, true)) {
                continue;
            }

            $created->push(EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_requirement_id' => $req->id,
                'title' => $req->name,
                'instructions' => $req->description,
                'status' => 'requested',
                'due_date' => $dueDate,
                'requested_by' => $requester?->id,
            ]));
        }

        if ($sendEmail && $created->isNotEmpty()) {
            $this->notifyEmployee($employee, $created);
        }

        return $created;
    }

    /**
     * Bulk prompt multiple employees for a single requirement or custom document.
     *
     * @param  Collection<int, Employee>  $employees
     * @param  array<string, mixed>  $attributes
     * @return array{created: int, skipped: int}
     */
    public function bulkPrompt(
        Collection $employees,
        User $requester,
        array $attributes,
        bool $skipIfAlreadyExists = true,
        bool $sendEmail = true
    ): array {
        $reqId = ! empty($attributes['document_requirement_id']) ? (int) $attributes['document_requirement_id'] : null;
        $createdCount = 0;
        $skippedCount = 0;

        foreach ($employees as $employee) {
            if ($skipIfAlreadyExists && $reqId) {
                $exists = EmployeeDocument::query()
                    ->where('employee_id', $employee->id)
                    ->where('document_requirement_id', $reqId)
                    ->whereIn('status', ['requested', 'uploaded', 'approved'])
                    ->exists();
                if ($exists) {
                    $skippedCount++;

                    continue;
                }
            }

            $this->promptEmployee($employee, $requester, $attributes, $sendEmail);
            $createdCount++;
        }

        return ['created' => $createdCount, 'skipped' => $skippedCount];
    }

    /**
     * Store an uploaded document file on the private local disk.
     */
    public function uploadFile(
        EmployeeDocument $document,
        UploadedFile $file,
        User $uploader,
        ?string $expiresAt = null,
        bool $autoApprove = false
    ): EmployeeDocument {
        $document->loadMissing('employee');

        // Delete previous file if replacing
        if ($document->file_path && Storage::disk()->exists($document->file_path)) {
            Storage::disk()->delete($document->file_path);
        }

        $safeStaffNo = Str::slug($document->employee->staff_no ?: 'emp-'.$document->employee_id);
        $ext = \App\Support\SafeUpload::extension($file, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx']);
        $filename = Str::slug($document->title).'-'.now()->format('YmdHis').'-'.Str::random(6).'.'.$ext;
        $path = $file->storeAs($document->employee->company->storagePath("employee-documents/{$safeStaffNo}"), $filename, config('filesystems.default'));

        $update = [
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => \App\Support\SafeUpload::mimeType($file),
            'file_size' => $file->getSize(),
            'expires_at' => $expiresAt ?: null,
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
            'status' => $autoApprove ? 'approved' : 'uploaded',
            'review_note' => $autoApprove ? 'Uploaded directly by HR' : null,
            'reviewed_by' => $autoApprove ? $uploader->id : null,
            'reviewed_at' => $autoApprove ? now() : null,
        ];

        $document->update($update);

        return $document->fresh();
    }

    /**
     * Approve or reject a submitted employee document.
     */
    public function reviewDocument(
        EmployeeDocument $document,
        User $reviewer,
        string $decision,
        ?string $reviewNote = null
    ): EmployeeDocument {
        $status = $decision === 'approved' ? 'approved' : 'rejected';

        $document->update([
            'status' => $status,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $reviewNote ? trim($reviewNote) : null,
        ]);

        if ($status === 'rejected') {
            $document->loadMissing('employee');
            $this->notifyEmployee($document->employee, collect([$document]));
        }

        return $document->fresh();
    }

    /**
     * Safely send an email notification to the employee without failing the request if mail isn't configured.
     *
     * @param  Collection<int, EmployeeDocument>  $documents
     */
    private function notifyEmployee(Employee $employee, Collection $documents): void
    {
        if (empty($employee->email) || $documents->isEmpty()) {
            return;
        }

        try {
            $company = $employee->company;
            Mail::to($employee->email)->send(new DocumentRequestedMail($employee, $documents, $company));
        } catch (Throwable $e) {
            Log::warning('Failed to send document request email', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
