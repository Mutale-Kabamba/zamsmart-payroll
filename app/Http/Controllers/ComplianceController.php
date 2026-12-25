<?php

namespace App\Http\Controllers;

use App\Models\StatutoryFiling;
use App\Services\ComplianceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplianceController extends Controller
{
    public function __construct(private readonly ComplianceService $compliance) {}

    public function index(Request $request): View
    {
        $months = in_array((int) $request->query('months'), [3, 6, 12], true) ? (int) $request->query('months') : 6;
        $rows = $this->compliance->obligations($months);

        return view('admin.compliance.index', [
            'rows' => $rows,
            'months' => $months,
            'counts' => $rows->countBy('status'),
            'outstanding' => $rows->where('status', '!=', 'done')->sum('amount'),
        ]);
    }

    public function record(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[0-9]|1[0-2])$/'],
            'agency' => ['required', 'in:PAYE,NAPSA,NHIMA,SDL,WHT,WCFCB'],
            'filed_at' => ['nullable', 'date', 'before_or_equal:today'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'receipt_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $this->compliance->record($data['period'], $data['agency'], $data, $request->user(), $request->file('proof'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['filing' => $e->getMessage()]);
        }

        return back()->with('success', "{$data['agency']} return saved.");
    }

    public function proof(StatutoryFiling $filing): StreamedResponse
    {
        abort_unless($filing->proof_path && Storage::disk('local')->exists($filing->proof_path), 404);

        return Storage::disk('local')->download($filing->proof_path, "{$filing->agency}-{$filing->period}-proof.".pathinfo($filing->proof_path, PATHINFO_EXTENSION));
    }
}
