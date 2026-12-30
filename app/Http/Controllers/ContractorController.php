<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\ContractorPayment;
use App\Models\StatutoryRuleVersion;
use App\Services\ContractorService;
use App\Services\Payroll\StatutoryExportService as X;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractorController extends Controller
{
    use Concerns\DecidesApprovals;

    public function __construct(private readonly ContractorService $service) {}

    public function index(Request $request): View
    {
        $period = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('period')) ? $request->query('period') : now()->format('Y-m');
        $payments = ContractorPayment::with(['contractor', 'creator'])->where('period', $period)->latest('payment_date')->get();
        $counted = $payments->whereIn('status', ['approved', 'paid']);

        return view('admin.contractors.index', [
            'period' => $period,
            'contractors' => Contractor::orderByDesc('is_active')->orderBy('name')->get(),
            'payments' => $payments,
            'totals' => ['gross' => $counted->sum('gross'), 'wht' => $counted->sum('wht_amount'), 'net' => $counted->sum('net')],
            'rules' => StatutoryRuleVersion::activeForDate(now()->toDateString()),
            'editing' => $request->integer('edit') ? Contractor::find($request->integer('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Contractor::create($this->validated($request));

        return back()->with('success', 'Contractor added.');
    }

    public function update(Request $request, Contractor $contractor): RedirectResponse
    {
        $contractor->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('contractors.index')->with('success', "{$contractor->name} updated.");
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contractor_id' => ['required', 'integer', Rule::exists('contractors', 'id')->where('company_profile_id', Tenant::id())->where('is_active', true)],
            'payment_date' => ['required', 'date'],
            'gross' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'invoice_no' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $this->service->record($data, $request->user());

        return redirect()->route('contractors.index', ['period' => $payment->period])->with('success',
            'Payment recorded: K'.number_format($payment->net, 2).' to pay, K'.number_format($payment->wht_amount, 2).' withholding tax for ZRA.'
            .($payment->status === 'pending' ? ' Waiting for an admin to approve.' : ''));
    }

    public function decide(Request $request, ContractorPayment $payment): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', 'in:approve,reject,paid']])['action'];

        if ($action !== 'paid') {
            return $this->decideApproval($payment, $action, $request->input('note'), 'payment', fn () => 'Payment updated.');
        }

        abort_unless($request->user()->can('approve-payroll'), 403);

        try {
            $this->service->markPaid($payment);
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Payment updated.');
    }

    public function destroyPayment(ContractorPayment $payment): RedirectResponse
    {
        if ($payment->isLocked()) {
            return back()->withErrors(['payment' => 'Approved payments cannot be deleted.']);
        }
        $payment->delete();

        return back()->with('success', 'Payment deleted.');
    }

    /** WHT schedule for ZRA, or the bank file to pay contractors, for one month. */
    public function export(Request $request, X $exports, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['wht', 'bank'], true), 404);
        $period = $request->validate(['period' => ['required', 'date_format:Y-m']])['period'];
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        $payments = ContractorPayment::with('contractor')->where('period', $period)->whereIn('status', ['approved', 'paid'])->orderBy('payment_date')->get();

        if ($type === 'wht') {
            $rows = $payments->map(fn (ContractorPayment $p) => [
                $p->contractor->tpin, $p->contractor->name, $p->contractor->is_resident ? 'Resident' : 'Non-resident', $p->invoice_no,
                $p->payment_date->format('Y-m-d'), $p->description, $p->gross, round($p->wht_rate * 100, 2), $p->wht_amount, $p->net,
            ])->all();
            $rows[] = ['', 'Total', '', '', '', '', round($payments->sum('gross'), 2), null, round($payments->sum('wht_amount'), 2), round($payments->sum('net'), 2)];

            return $exports->streamTable("WHT_Schedule_{$period}", [
                ['Payee TPIN', X::TEXT], ['Payee Name', X::TEXT], ['Residence', X::TEXT], ['Invoice No', X::TEXT], ['Payment Date', X::TEXT],
                ['Nature of Payment', X::TEXT], ['Gross (ZMW)', X::MONEY], ['WHT Rate %', X::NUMBER], ['WHT (ZMW)', X::MONEY], ['Net Paid (ZMW)', X::MONEY],
            ], $rows, $format);
        }

        return $exports->streamTable("Contractor_Payments_{$period}", [
            ['Beneficiary Name', X::TEXT], ['Payment Method', X::TEXT], ['Bank / Provider', X::TEXT], ['Branch', X::TEXT],
            ['Account / Mobile No', X::TEXT], ['Amount (ZMW)', X::MONEY], ['Reference', X::TEXT],
        ], $payments->where('status', 'approved')->map(fn (ContractorPayment $p) => [
            $p->contractor->name, strtoupper($p->contractor->payment_method), $p->contractor->bank_name, $p->contractor->bank_branch,
            $p->contractor->bank_account_no, $p->net, 'INV '.($p->invoice_no ?: $p->id),
        ])->values()->all(), $format);
    }

    /** Downloadable ZRA Withholding Tax (WHT) Certificate PDF for an approved or paid payment. */
    public function whtCertificate(ContractorPayment $payment)
    {
        abort_unless(in_array($payment->status, ['approved', 'paid'], true), 404);
        $payment->load(['contractor', 'approver']);
        $company = Tenant::company() ?? \App\Models\CompanyProfile::findOrFail($payment->company_profile_id);
        $ref = 'WHT-'.$payment->period.'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.wht-certificate', [
            'payment' => $payment,
            'contractor' => $payment->contractor,
            'company' => $company,
            'ref' => $ref,
        ])->setPaper('a4', 'landscape')->download("WHT_Certificate_{$ref}.pdf");
    }

    /** Public signed URL target so consultants can open their WHT Certificate PDF from WhatsApp. */
    public function signedWhtCertificate(ContractorPayment $payment)
    {
        abort_unless(in_array($payment->status, ['approved', 'paid'], true), 404);
        $payment->load(['contractor', 'approver']);
        $company = \App\Models\CompanyProfile::findOrFail($payment->company_profile_id);
        $ref = 'WHT-'.$payment->period.'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.wht-certificate', [
            'payment' => $payment,
            'contractor' => $payment->contractor,
            'company' => $company,
            'ref' => $ref,
        ])->setPaper('a4', 'landscape')->stream("WHT_Certificate_{$ref}.pdf");
    }

    /** Send the consultant's WHT Certificate PDF via WhatsApp (WaAPI) with a 14-day signed download link. */
    public function sendWhtWhatsApp(ContractorPayment $payment, \App\Services\WhatsApp\WaApiClient $waApi): RedirectResponse
    {
        abort_unless(in_array($payment->status, ['approved', 'paid'], true), 404);
        $payment->load('contractor');
        $contractor = $payment->contractor;
        $phone = $contractor->whatsapp_phone ?: $contractor->phone;

        if (blank($phone)) {
            return back()->withErrors(['contractor' => "Add a WhatsApp / phone number for {$contractor->name} first."]);
        }

        $company = Tenant::company();
        $ref = 'WHT-'.$payment->period.'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);
        $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'wht-certificate.signed',
            now()->addDays(14),
            ['payment' => $payment->id]
        );

        $caption = "*{$company?->name}* — WHT Certificate ({$ref})\n"
            ."Invoice: ".($payment->invoice_no ?: '—')."\n"
            ."Gross: K".number_format($payment->gross, 2)."\n"
            ."WHT (".number_format($payment->wht_rate * 100, 1)."%): K".number_format($payment->wht_amount, 2)."\n"
            ."Net Paid: K".number_format($payment->net, 2)."\n"
            ."Download (valid 14 days): {$signedUrl}";

        $result = $waApi->sendDocument($phone, $signedUrl, "WHT_Certificate_{$ref}.pdf", $caption);
        if (! $result['ok']) {
            return back()->withErrors(['contractor' => 'WhatsApp delivery failed: '.($result['error'] ?? 'Unknown error')]);
        }

        return back()->with('success', "WHT Certificate {$ref} sent via WhatsApp to {$contractor->name}.");
    }

    private function validated(Request $request): array
    {
        $request->merge([
            'tpin' => \App\Support\ZambiaInput::normalizeDigits($request->input('tpin')),
            'nrc_number' => \App\Support\ZambiaInput::normalizeNrc($request->input('nrc_number')),
            'phone' => \App\Support\ZambiaInput::normalizePhone($request->input('phone')),
            'whatsapp_phone' => \App\Support\ZambiaInput::normalizePhone($request->input('whatsapp_phone')),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'engagement_type' => ['nullable', 'in:individual_consultant,company_vendor,retainer'],
            'contract_end_date' => ['nullable', 'date'],
            'tpin' => ['nullable', 'string', 'max:50', \App\Support\ZambiaInput::tpinRule()],
            'nrc_number' => ['nullable', 'string', 'max:30', \App\Support\ZambiaInput::nrcRule()],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\ZambiaInput::phoneRule()],
            'whatsapp_phone' => ['nullable', 'string', 'max:30', \App\Support\ZambiaInput::phoneRule()],
            'has_own_tpin' => ['nullable', 'boolean'],
            'provides_own_tools' => ['nullable', 'boolean'],
            'invoice_based' => ['nullable', 'boolean'],
            'service' => ['nullable', 'string', 'max:255'],
            'is_resident' => ['nullable', 'boolean'],
            'wht_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'payment_method' => ['required', 'in:bank,mobile_money,cash'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'bank_swift_code' => ['nullable', 'string', 'max:20'],
            'bank_branch' => ['nullable', 'string', 'max:100'],
            'bank_sort_code' => ['nullable', 'string', 'max:20'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
        ]);

        $data['is_resident'] = $request->boolean('is_resident');
        $data['has_own_tpin'] = $request->boolean('has_own_tpin') || filled($data['tpin'] ?? null);
        $data['provides_own_tools'] = $request->boolean('provides_own_tools');
        $data['invoice_based'] = $request->has('invoice_based') ? $request->boolean('invoice_based') : true;
        $data['engagement_type'] = $data['engagement_type'] ?? 'individual_consultant';
        $data['wht_rate'] = isset($data['wht_rate_percent']) && $data['wht_rate_percent'] !== '' ? round($data['wht_rate_percent'] / 100, 4) : null;
        unset($data['wht_rate_percent']);

        return $data;
    }
}
