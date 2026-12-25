<?php

namespace App\Http\Controllers;

use App\Models\ContractDocument;
use App\Models\Employee;
use App\Services\ContractDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ContractDocumentController extends Controller
{
    public function __construct(private readonly ContractDocumentService $contracts) {}

    public function index(Employee $employee): View
    {
        return view('admin.contracts.index', [
            'employee' => $employee,
            'documents' => ContractDocument::where('employee_id', $employee->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, Employee $employee): RedirectResponse
    {
        $doc = $this->contracts->draftFor($employee, $request->user());

        return redirect()->route('contracts.edit', $doc);
    }

    public function edit(ContractDocument $contract): View
    {
        $contract->load('employee');

        return view('admin.contracts.edit', [
            'doc' => $contract,
            'form' => ContractDocumentService::form(),
            'checklist' => $this->contracts->checklist($contract),
        ]);
    }

    public function update(Request $request, ContractDocument $contract): RedirectResponse
    {
        $data = $request->validate(ContractDocumentService::rules());

        try {
            $this->contracts->update($contract, ContractDocumentService::undot($data['p'] ?? []));
            if ($request->input('action') === 'send') {
                $this->contracts->send($contract->fresh(), $request->user());

                return redirect()->route('contracts.edit', $contract)->with('success', "Sent to {$contract->employee->first_name}'s portal for signature.");
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['contract' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Draft saved.');
    }

    public function preview(ContractDocument $contract): Response
    {
        // Drafts are rendered fresh so the preview always shows the latest wording.
        $path = $contract->isEditable() || ! $contract->pdf_path ? $this->contracts->renderPdf($contract) : $contract->pdf_path;

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="contract-'.$contract->id.'.pdf"',
        ]);
    }

    public function void(ContractDocument $contract): RedirectResponse
    {
        try {
            $this->contracts->void($contract);
        } catch (RuntimeException $e) {
            return back()->withErrors(['contract' => $e->getMessage()]);
        }

        return redirect()->route('employees.contracts.index', $contract->employee_id)->with('success', 'Contract withdrawn.');
    }

    public function notified(Request $request, ContractDocument $contract): RedirectResponse
    {
        $data = $request->validate([
            'notified_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->contracts->markCommissionerNotified($contract, $data['notified_on'], $data['reference'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['contract' => $e->getMessage()]);
        }

        return back()->with('success', 'Labour Commissioner notice recorded.');
    }
}
