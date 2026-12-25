<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyProfile;
use App\Models\CompanyVerificationDocument;
use App\Services\EmployerOnboardingService;
use App\Support\EmployerRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ZamSmart Super Admin: employer registration and verification.
 * Deliberately exposes registration details only — never employees, payroll or pay data.
 */
class EmployerController extends Controller
{
    public function __construct(private readonly EmployerOnboardingService $onboarding) {}

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), CompanyProfile::STATUSES, true) ? $request->query('status') : CompanyProfile::STATUS_PENDING;
        $search = trim((string) $request->query('q'));

        $employers = CompanyProfile::query()
            ->where('status', $status)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('tpin', 'like', "%{$search}%")
                ->orWhere('pacra_number', 'like', "%{$search}%")))
            ->orderByDesc('submitted_at')
            ->paginate(20)
            ->withQueryString();

        $counts = CompanyProfile::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('platform.employers.index', compact('employers', 'status', 'search', 'counts'));
    }

    public function show(CompanyProfile $employer): View
    {
        $employer->load(['verificationDocuments', 'verifier', 'admins']);

        return view('platform.employers.show', compact('employer'));
    }

    public function create(): View
    {
        return view('platform.employers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            EmployerRules::company() + EmployerRules::admin(withPassword: false) + EmployerRules::documents(required: false),
            [],
            EmployerRules::attributes(),
        );

        $employer = $this->onboarding->registerBySuperAdmin($data['company'], $data['admin'], $request->file('documents', []), $request->user());

        ActivityLog::record('employers', "Registered and approved {$employer->name}", route('platform.employers.show', $employer));

        return redirect()->route('platform.employers.show', $employer)
            ->with('success', "{$employer->name} is registered and approved. An invitation to set a password was emailed to {$data['admin']['email']}.");
    }

    public function approve(Request $request, CompanyProfile $employer): RedirectResponse
    {
        return $this->act(fn () => $this->onboarding->approve($employer, $request->user()), "{$employer->name} approved. The employer has been notified.");
    }

    public function reject(Request $request, CompanyProfile $employer): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];

        return $this->act(fn () => $this->onboarding->reject($employer, $request->user(), $reason), "{$employer->name} rejected. The employer has been told why.");
    }

    public function suspend(Request $request, CompanyProfile $employer): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];

        return $this->act(fn () => $this->onboarding->suspend($employer, $request->user(), $reason), "{$employer->name} suspended.");
    }

    public function reactivate(Request $request, CompanyProfile $employer): RedirectResponse
    {
        return $this->act(fn () => $this->onboarding->reactivate($employer, $request->user()), "{$employer->name} reactivated.");
    }

    public function resendInvite(CompanyProfile $employer): RedirectResponse
    {
        $admin = $employer->admins()->firstOrFail();
        $this->onboarding->sendInvite($admin);

        ActivityLog::record('employers', "Re-sent the set-password link to {$employer->name}", route('platform.employers.show', $employer));

        return back()->with('success', "A new set-password link was emailed to {$admin->email}.");
    }

    public function document(CompanyProfile $employer, CompanyVerificationDocument $document): StreamedResponse
    {
        abort_unless($document->company_profile_id === $employer->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_filename);
    }

    private function act(callable $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        ActivityLog::record('employers', $message, url()->previous());

        return back()->with('success', $message);
    }
}
