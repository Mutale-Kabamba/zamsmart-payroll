<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\ApprovalInboxController;
use App\Http\Controllers\ApprovalSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailPreviewController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\EmployeeSetupController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\BankChangeController;
use App\Http\Controllers\BenefitSchemeController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ContractDocumentController;
use App\Http\Controllers\ContractorController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PortalAttendanceController;
use App\Http\Controllers\CompanySwitchController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\VerifyPayslipController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\Platform\BillingController as PlatformBillingController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\EmployerController as PlatformEmployerController;
use App\Http\Controllers\Platform\FaqController as PlatformFaqController;
use App\Http\Controllers\Platform\InquiryController as PlatformInquiryController;
use App\Http\Controllers\Platform\LegalPageController as PlatformLegalPageController;
use App\Http\Controllers\Platform\PageController as PlatformPageController;
use App\Http\Controllers\Platform\SiteSettingsController as PlatformSiteSettingsController;
use App\Http\Controllers\Platform\PublicationController as PlatformPublicationController;
use App\Http\Controllers\Platform\StatutoryRuleController as PlatformStatutoryRuleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SetPasswordController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (config('zamsmart_policy.countdown_lock', true)) {
        $contributors = \App\Models\Contributor::active()->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get();

        return view('marketing.countdown', compact('contributors'));
    }

    if (auth()->check()) {
        return redirect(auth()->user()->homeRoute());
    }

    return view('landing');
})->name('home');

// Original full marketing homepage kept safely accessible for launch day.
Route::get('/preview-home', fn () => view('landing'))->name('home.preview');

Route::get('/features', [MarketingController::class, 'features'])->name('features');
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('pricing');
Route::get('/how-it-works', [MarketingController::class, 'howItWorks'])->name('how-it-works');
Route::get('/compliance', [MarketingController::class, 'compliance'])->name('compliance');
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'send'])->name('contact.send')->middleware('throttle:5,1');

// Publications: public News & Documents (published by the ZamSmart Super Admin)
Route::get('/publications', [PublicationController::class, 'index'])->name('publications.index');
Route::get('/publications/{publication}', [PublicationController::class, 'show'])->name('publications.show');
Route::get('/publications/{publication}/cover', [PublicationController::class, 'cover'])->name('publications.cover');
Route::get('/publications/{publication}/download', [PublicationController::class, 'download'])->name('publications.download')->middleware('throttle:30,1');

// Public payslip verification (code / QR printed on every approved payslip)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/verify', [VerifyPayslipController::class, 'form'])->name('payslips.verify.form');
    Route::get('/verify/{code}', [VerifyPayslipController::class, 'show'])->where('code', '[A-Za-z0-9-]{1,24}')->name('payslips.verify');
});

// Public employee self-onboarding form (private token link, no login needed)
Route::get('/onboard/{token}', [\App\Http\Controllers\EmployeeOnboardingController::class, 'showPublic'])->name('onboard.show');
Route::post('/onboard/{token}', [\App\Http\Controllers\EmployeeOnboardingController::class, 'submitPublic'])->middleware('throttle:12,1')->name('onboard.submit');
// Public Contributors & Partners page (managed by Super Admin)
Route::get('/contributors', function () {
    $contributors = \App\Models\Contributor::active()->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get();
    $presentCategories = collect(\App\Models\Contributor::CATEGORIES)->filter(fn ($label, $key) => $contributors->contains('category', $key));

    return view('marketing.contributors', compact('contributors', 'presentCategories'));
})->name('contributors.index');
// Launch Countdown page (1 April 2027) with minimal contributor slider + contribution modal
Route::get('/countdown', function () {
    $contributors = \App\Models\Contributor::active()->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get();

    return view('marketing.countdown', compact('contributors'));
})->name('countdown');
Route::redirect('/launch', '/countdown', 302);
Route::post('/countdown/contribute', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'email' => ['required', 'email', 'max:150'],
        'phone' => ['nullable', 'string', 'max:40'],
        'company' => ['nullable', 'string', 'max:150'],
        'message' => ['nullable', 'string', 'max:3000'],
    ]);

    $message = trim((string) ($data['message'] ?? '')) ?: 'Interested in contributing to ZamSmart Payroll.';

    $inquiryData = [
        'name' => $data['name'],
        'email' => $data['email'],
        'phone' => $data['phone'] ?? null,
        'company' => $data['company'] ?? null,
        'topic' => 'Contribution',
        'message' => $message,
    ];

    \App\Models\Inquiry::create($inquiryData + [
        'status' => \App\Models\Inquiry::STATUS_NEW,
        'ip_address' => $request->ip(),
        'user_agent' => substr((string) $request->userAgent(), 0, 255),
    ]);

    try {
        \Illuminate\Support\Facades\Mail::to(cms('site.inquiry_email'))->send(new \App\Mail\ContactInquiryMail($inquiryData));
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('Countdown contribution alert email failed (saved)', [
            'sender' => $inquiryData['email'],
            'error' => $e->getMessage(),
        ]);
    }

    return back()->with('success', 'Thank you! Your contribution has been sent to the ZamSmart team.');
})->middleware('throttle:8,1')->name('countdown.contribute');
Route::post('/countdown/early-access', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'company_name' => ['required', 'string', 'max:150'],
        'name' => ['required', 'string', 'max:150'],
        'email' => ['required', 'email', 'max:150'],
        'phone' => ['required', 'string', 'max:40'],
        'staff_size' => ['required', 'string', 'max:30'],
        'industry' => ['nullable', 'string', 'max:120'],
        'current_method' => ['nullable', 'string', 'max:80'],
        'notes' => ['nullable', 'string', 'max:1500'],
    ]);

    $summary = implode("\n", array_filter([
        'Early Access Registration (Opens 1 Feb 2027)',
        "Company: {$data['company_name']}",
        "Staff Size: {$data['staff_size']}",
        ! empty($data['industry']) ? "Industry: {$data['industry']}" : null,
        ! empty($data['current_method']) ? "Current Method: {$data['current_method']}" : null,
        ! empty($data['notes']) ? "\nNotes:\n{$data['notes']}" : null,
    ]));

    $inquiryData = [
        'name' => $data['name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'company' => $data['company_name'],
        'topic' => 'Employer Onboarding',
        'message' => $summary,
    ];

    \App\Models\Inquiry::create($inquiryData + [
        'status' => \App\Models\Inquiry::STATUS_NEW,
        'ip_address' => $request->ip(),
        'user_agent' => substr((string) $request->userAgent(), 0, 255),
    ]);

    try {
        \Illuminate\Support\Facades\Mail::to(cms('site.inquiry_email'))->send(new \App\Mail\ContactInquiryMail($inquiryData));
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('Countdown early access alert email failed (saved)', [
            'sender' => $inquiryData['email'],
            'error' => $e->getMessage(),
        ]);
    }

    return back()->with('success', "You're registered for Early Access! We'll reach out ahead of 1 Feb 2027.");
})->middleware('throttle:8,1')->name('countdown.early-access');
// Signed 14-day public WHT Certificate PDF link (shared with consultants via WhatsApp)
Route::get('/wht-certificate/{payment}/download', [ContractorController::class, 'signedWhtCertificate'])->middleware('signed')->name('wht-certificate.signed');

// SEO, Sitemap & AI Discovery (LLMO)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('llms.full');

// Legal & Compliance Documentation
Route::get('/terms', [MarketingController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [MarketingController::class, 'privacy'])->name('legal.privacy');
Route::get('/data-policy', [MarketingController::class, 'dataPolicy'])->name('legal.data-policy');
Route::get('/cookies', [MarketingController::class, 'cookies'])->name('legal.cookies');
Route::get('/dpa', [MarketingController::class, 'dpa'])->name('legal.dpa');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/login/{slug}', [\App\Http\Controllers\BrandingController::class, 'brandedLogin'])->name('login.branded');
Route::post('/login/{slug}', [AuthController::class, 'login'])->name('login.branded.post');
Route::get('/brand-logo/{slug}/{variant?}', [\App\Http\Controllers\BrandingController::class, 'publicLogo'])
    ->whereIn('variant', ['light', 'dark'])
    ->name('brand.logo.public');

// Forgot / Reset password flow
Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:6,1');
Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Lenco payment webhooks: no session or CSRF; only requests signed by Lenco are accepted.
Route::post('/webhooks/lenco', \App\Http\Controllers\LencoWebhookController::class)
    ->middleware([\App\Http\Middleware\VerifyLencoSignature::class, 'throttle:120,1'])
    ->name('webhooks.lenco');

// Two-factor sign-in: code step after the password, and the setup / manage page.
Route::middleware('guest')->group(function () {
    Route::get('/two-factor-challenge', [\App\Http\Controllers\TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\TwoFactorChallengeController::class, 'verify'])->name('two-factor.verify')->middleware('throttle:10,1');
});
Route::middleware(['auth', 'password.changed'])->prefix('account/two-factor')->name('two-factor.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('show');
    Route::post('/confirm', [\App\Http\Controllers\TwoFactorController::class, 'confirm'])->name('confirm')->middleware('throttle:10,1');
    Route::post('/recovery-codes', [\App\Http\Controllers\TwoFactorController::class, 'regenerate'])->name('recovery-codes')->middleware('throttle:6,1');
    Route::delete('/', [\App\Http\Controllers\TwoFactorController::class, 'disable'])->name('disable')->middleware('throttle:6,1');
});

// Employer sign-up (verified by the ZamSmart Super Admin before use)
Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])->name('register.store')->middleware('throttle:10,1');

// Set-password link for employer admins registered by the Super Admin
Route::get('/set-password/{token}', [SetPasswordController::class, 'create'])->name('password.set');
Route::post('/set-password', [SetPasswordController::class, 'store'])->name('password.set.store')->middleware('throttle:10,1');

// Email verification: signed link from VerifyEmailMail (works signed out), plus inbox page / resend / fix typo
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->whereNumber('id')
    ->name('verification.verify')
    ->middleware('throttle:12,1');
// First sign-in with a generated temporary password: choose your own before anything else.
Route::middleware('auth')->group(function () {
    Route::get('/password/change', [ChangePasswordController::class, 'edit'])->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'update'])->name('password.change.update')->middleware('throttle:10,1');
});

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->name('verification.send')->middleware('throttle:6,1');
    Route::post('/email/change', [EmailVerificationController::class, 'changeEmail'])->name('verification.change-email')->middleware('throttle:6,1');
});

// Signed temporary download URL for zero-setup WhatsApp payslip links
Route::get('/payslips/signed/{payrollItem}', [PayrollRunController::class, 'signedDownloadPayslip'])
    ->name('payslips.signed-download')
    ->middleware('signed');

// Employer account status (pending / rejected / suspended) & User Profile (all roles)
Route::middleware(['auth', 'password.changed', 'email.verified'])->group(function () {
    Route::get('/account/status', [AccountStatusController::class, 'show'])->name('account.status');
    Route::post('/account/resubmit', [AccountStatusController::class, 'resubmit'])->name('account.resubmit');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/display', fn () => view('profile.display'))->name('display.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::post('/profile/phone/send-otp', [\App\Http\Controllers\PhoneVerificationController::class, 'sendOtp'])->middleware('throttle:5,1')->name('profile.phone.send-otp');
    Route::post('/profile/phone/verify-otp', [\App\Http\Controllers\PhoneVerificationController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('profile.phone.verify-otp');
});

// ZamSmart Super Admin console: employer verification and national statutory rules only.
Route::middleware(['auth', 'password.changed', 'email.verified', 'super_admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::get('/activity', [PlatformDashboardController::class, 'activity'])->name('activity');

    // Public website CMS
    Route::get('/pages', [PlatformPageController::class, 'index'])->name('pages.index');
    Route::get('/pages/{page}', [PlatformPageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [PlatformPageController::class, 'update'])->name('pages.update');
    Route::post('/pages/{page}/reset', [PlatformPageController::class, 'reset'])->name('pages.reset');

    Route::get('/legal', [PlatformLegalPageController::class, 'index'])->name('legal.index');
    Route::get('/legal/{document}', [PlatformLegalPageController::class, 'edit'])->name('legal.edit');
    Route::put('/legal/{document}', [PlatformLegalPageController::class, 'update'])->name('legal.update');
    Route::post('/legal/{document}/reset', [PlatformLegalPageController::class, 'reset'])->name('legal.reset');

    Route::get('/faqs', [PlatformFaqController::class, 'index'])->name('faqs.index');
    Route::post('/faqs', [PlatformFaqController::class, 'store'])->name('faqs.store');
    Route::put('/faqs/{faq}', [PlatformFaqController::class, 'update'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [PlatformFaqController::class, 'destroy'])->name('faqs.destroy');
    Route::post('/faqs/{faq}/move', [PlatformFaqController::class, 'move'])->name('faqs.move');

    Route::get('/contributors', [\App\Http\Controllers\Platform\ContributorController::class, 'index'])->name('contributors.index');
    Route::post('/contributors', [\App\Http\Controllers\Platform\ContributorController::class, 'store'])->name('contributors.store');
    Route::put('/contributors/{contributor}', [\App\Http\Controllers\Platform\ContributorController::class, 'update'])->name('contributors.update');
    Route::post('/contributors/{contributor}/toggle', [\App\Http\Controllers\Platform\ContributorController::class, 'toggle'])->name('contributors.toggle');
    Route::delete('/contributors/{contributor}', [\App\Http\Controllers\Platform\ContributorController::class, 'destroy'])->name('contributors.destroy');

    Route::get('/inquiries', [PlatformInquiryController::class, 'index'])->name('inquiries.index');
    Route::get('/inquiries/{inquiry}', [PlatformInquiryController::class, 'show'])->name('inquiries.show');
    Route::patch('/inquiries/{inquiry}', [PlatformInquiryController::class, 'update'])->name('inquiries.update');
    Route::post('/inquiries/{inquiry}/reply', [PlatformInquiryController::class, 'reply'])->name('inquiries.reply')->middleware('throttle:20,1');
    Route::delete('/inquiries/{inquiry}', [PlatformInquiryController::class, 'destroy'])->name('inquiries.destroy');

    Route::get('/site-settings', [PlatformSiteSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/site-settings', [PlatformSiteSettingsController::class, 'update'])->name('settings.update');

    Route::get('/employers', [PlatformEmployerController::class, 'index'])->name('employers.index');
    Route::get('/employers/create', [PlatformEmployerController::class, 'create'])->name('employers.create');
    Route::post('/employers', [PlatformEmployerController::class, 'store'])->name('employers.store');
    Route::get('/employers/{employer}', [PlatformEmployerController::class, 'show'])->name('employers.show');
    Route::post('/employers/{employer}/approve', [PlatformEmployerController::class, 'approve'])->name('employers.approve');
    Route::post('/employers/{employer}/reject', [PlatformEmployerController::class, 'reject'])->name('employers.reject');
    Route::post('/employers/{employer}/suspend', [PlatformEmployerController::class, 'suspend'])->name('employers.suspend');
    Route::post('/employers/{employer}/reactivate', [PlatformEmployerController::class, 'reactivate'])->name('employers.reactivate');
    Route::post('/employers/{employer}/resend-invite', [PlatformEmployerController::class, 'resendInvite'])->name('employers.resend-invite');
    Route::get('/employers/{employer}/documents/{document}', [PlatformEmployerController::class, 'document'])->name('employers.document');

    Route::get('/publications', [PlatformPublicationController::class, 'index'])->name('publications.index');
    Route::get('/publications/create', [PlatformPublicationController::class, 'create'])->name('publications.create');
    Route::post('/publications', [PlatformPublicationController::class, 'store'])->name('publications.store');
    Route::get('/publications/{publication}/edit', [PlatformPublicationController::class, 'edit'])->name('publications.edit');
    Route::put('/publications/{publication}', [PlatformPublicationController::class, 'update'])->name('publications.update');
    Route::delete('/publications/{publication}', [PlatformPublicationController::class, 'destroy'])->name('publications.destroy');
    Route::get('/publications/{publication}/file', [PlatformPublicationController::class, 'file'])->name('publications.file');
    Route::get('/publications/{publication}/cover', [PlatformPublicationController::class, 'cover'])->name('publications.cover');

    Route::get('/statutory-rules', [PlatformStatutoryRuleController::class, 'index'])->name('statutory-rules.index');
    Route::post('/statutory-rules/install-defaults', [PlatformStatutoryRuleController::class, 'installDefaults'])->name('statutory-rules.install-defaults');
    Route::post('/statutory-rules/{statutoryRuleVersion}', [PlatformStatutoryRuleController::class, 'update'])->name('statutory-rules.update');

    Route::get('/email', [\App\Http\Controllers\Platform\EmailDeliveryController::class, 'index'])->name('email.index');
    Route::post('/email/test', [\App\Http\Controllers\Platform\EmailDeliveryController::class, 'sendTest'])->name('email.test')->middleware('throttle:10,1');
    Route::get('/email/preview/{template}', [EmailPreviewController::class, 'show'])->name('email.preview');
    Route::get('/whatsapp', [\App\Http\Controllers\Platform\WhatsAppController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/test', [\App\Http\Controllers\Platform\WhatsAppController::class, 'sendTest'])->name('whatsapp.test')->middleware('throttle:10,1');

    // Employer email senders (branded name / reply-to / own SMTP): Super Admin only for now.
    Route::prefix('email-senders')->name('email-senders.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\EmailSenderController::class, 'index'])->name('index');
        Route::post('/{company}', [\App\Http\Controllers\Platform\EmailSenderController::class, 'update'])->name('update');
        Route::post('/{company}/test', [\App\Http\Controllers\Platform\EmailSenderController::class, 'test'])->middleware('throttle:5,1')->name('test');
        Route::post('/{company}/reset', [\App\Http\Controllers\Platform\EmailSenderController::class, 'reset'])->name('reset');
    });

    Route::prefix('erp-connectors')->name('erp.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'store'])->name('store');
        Route::patch('/{erpConnector}/mappings', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'updateMappings'])->name('mappings');
        Route::patch('/{erpConnector}/toggle', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'toggle'])->name('toggle');
        Route::get('/{erpConnector}/export/{format?}', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'exportSample'])->name('export');
        Route::post('/{erpConnector}/test-webhook', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'testWebhook'])->name('test-webhook');
        Route::delete('/{erpConnector}', [\App\Http\Controllers\Platform\ErpConnectorController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [PlatformBillingController::class, 'index'])->name('index');
        Route::post('/invoices/{invoice}/approve', [PlatformBillingController::class, 'approveInvoice'])->name('invoices.approve');
        Route::post('/invoices/{invoice}/reject', [PlatformBillingController::class, 'rejectInvoice'])->name('invoices.reject');
        Route::get('/invoices/{invoice}/proof', [PlatformBillingController::class, 'downloadProof'])->name('invoices.proof');
        Route::patch('/subscriptions/{company}', [PlatformBillingController::class, 'updateSubscription'])->name('subscriptions.update');
    });

    Route::prefix('growth')->name('growth.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\GrowthController::class, 'index'])->name('index');
        Route::post('/promos', [\App\Http\Controllers\Platform\GrowthController::class, 'storePromo'])->name('promos.store');
        Route::patch('/promos/{promoCode}/toggle', [\App\Http\Controllers\Platform\GrowthController::class, 'togglePromo'])->name('promos.toggle');
        Route::delete('/promos/{promoCode}', [\App\Http\Controllers\Platform\GrowthController::class, 'destroyPromo'])->name('promos.destroy');
    });

    Route::prefix('plans')->name('plans.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\PlanCatalogController::class, 'index'])->name('index');
        Route::put('/', [\App\Http\Controllers\Platform\PlanCatalogController::class, 'updatePlans'])->name('update');
        Route::put('/matrix', [\App\Http\Controllers\Platform\PlanCatalogController::class, 'updateMatrix'])->name('matrix');
        Route::post('/reset', [\App\Http\Controllers\Platform\PlanCatalogController::class, 'reset'])->name('reset');
    });
});

// Employer features: only for users of an approved employer (never the Super Admin).
Route::middleware(['auth', 'password.changed', 'email.verified', 'company.approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/payslips/{payrollItem}/download', [PayrollRunController::class, 'downloadPayslip'])->name('payslips.download');
    Route::get('/documents/{employeeDocument}/download', [EmployeeDocumentController::class, 'download'])->name('documents.download');

    // Approve or reject any item in an approval chain (staff and line managers; the chain decides who may act).
    Route::post('/approvals/{approvalRequest}/decide', [ApprovalInboxController::class, 'decide'])->middleware('throttle:60,1')->name('approvals.decide');

    // Bank of Zambia institution & searchable branch lookup (fast, cached, auth-scoped)
    Route::get('/lookup/banks', [\App\Http\Controllers\BankLookupController::class, 'banks'])->name('lookup.banks');
    Route::get('/lookup/banks/branches', [\App\Http\Controllers\BankLookupController::class, 'branches'])->name('lookup.banks.branches');

    // Employee Self-Service Portal
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [EmployeePortalController::class, 'index'])->name('index');
        Route::get('/payslips', [EmployeePortalController::class, 'payslips'])->name('payslips');
        Route::get('/leave', [EmployeePortalController::class, 'leave'])->name('leave');
        Route::get('/documents', [EmployeePortalController::class, 'documents'])->name('documents');
        Route::get('/requests', [EmployeePortalController::class, 'requests'])->name('requests');
        Route::get('/approvals', [ApprovalInboxController::class, 'portal'])->name('approvals');
        Route::post('/leave', [EmployeePortalController::class, 'storeLeave'])->middleware('throttle:20,1')->name('leave.store');
        Route::post('/leave/{leaveRequest}/cancel', [EmployeePortalController::class, 'cancelLeave'])->name('leave.cancel');
        Route::get('/contracts/{contract}/pdf', [EmployeePortalController::class, 'contractPdf'])->name('contracts.pdf');
        Route::post('/contracts/{contract}/accept', [EmployeePortalController::class, 'acceptContract'])->middleware('throttle:10,1')->name('contracts.accept');
        Route::post('/contracts/{contract}/decline', [EmployeePortalController::class, 'declineContract'])->middleware('throttle:10,1')->name('contracts.decline');
        Route::post('/payment-details', [EmployeePortalController::class, 'storeBankChange'])->middleware('throttle:5,1')->name('bank-change.store');
        Route::post('/advances', [EmployeePortalController::class, 'storeAdvance'])->middleware('throttle:10,1')->name('advances.store');
        Route::post('/documents/{employeeDocument}/upload', [EmployeePortalController::class, 'uploadDocument'])->name('documents.upload');
        Route::get('/p9/{year?}', [EmployeePortalController::class, 'downloadP9'])->name('p9');
        Route::get('/letters/employment', [EmployeePortalController::class, 'employmentLetter'])->name('letters.employment');
        Route::get('/profile', [\App\Http\Controllers\EmployeeProfileController::class, 'showPortal'])->name('profile');
        Route::patch('/profile/contact', [\App\Http\Controllers\EmployeeProfileController::class, 'updatePortalContact'])->name('profile.contact');
        Route::patch('/profile/document-lock', [\App\Http\Controllers\EmployeeProfileController::class, 'updateDocumentLock'])->name('profile.document-lock');
        Route::post('/profile/avatar', [\App\Http\Controllers\EmployeeProfileController::class, 'uploadPortalAvatar'])->name('profile.avatar');
        Route::get('/profile/avatar', [\App\Http\Controllers\EmployeeProfileController::class, 'showPortalAvatar'])->name('profile.avatar.show');
        Route::middleware('can:use-attendance')->group(function () {
            Route::post('/clock-in', [PortalAttendanceController::class, 'clockIn'])->middleware('throttle:10,1')->name('attendance.clock-in');
            Route::post('/clock-out', [PortalAttendanceController::class, 'clockOut'])->middleware('throttle:10,1')->name('attendance.clock-out');
            Route::post('/attendance/ping', [PortalAttendanceController::class, 'ping'])->middleware('throttle:30,1')->name('attendance.ping');
            Route::post('/attendance/apologies', [PortalAttendanceController::class, 'storeApology'])->middleware('throttle:10,1')->name('attendance.apologies.store');
            Route::post('/push/subscribe', [PortalAttendanceController::class, 'subscribePush'])->middleware('throttle:10,1')->name('push.subscribe');
            Route::post('/push/unsubscribe', [PortalAttendanceController::class, 'unsubscribePush'])->middleware('throttle:10,1')->name('push.unsubscribe');
            Route::post('/shift-swaps', [PortalAttendanceController::class, 'requestSwap'])->middleware('throttle:10,1')->name('swaps.store');
            Route::post('/shift-swaps/{swap}/respond', [PortalAttendanceController::class, 'respondSwap'])->name('swaps.respond');
        });
    });

    // HR / Admin routes
    Route::middleware('admin')->group(function () {
        Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
        Route::get('/assistant', [\App\Http\Controllers\SmartAssistantController::class, 'index'])->name('assistant.index');
        Route::post('/assistant/ask', [\App\Http\Controllers\SmartAssistantController::class, 'ask'])->middleware('throttle:60,1')->name('assistant.ask');
        Route::get('/approvals', [ApprovalInboxController::class, 'index'])->name('approvals.index');
        Route::prefix('settings/approvals')->name('settings.approvals.')->group(function () {
            Route::get('/', [ApprovalSettingsController::class, 'index'])->middleware('can:manage-people')->name('index');
            Route::middleware('can:manage-settings')->group(function () {
                Route::post('/presets', [ApprovalSettingsController::class, 'applyPreset'])->name('presets.store');
                Route::put('/{type}', [ApprovalSettingsController::class, 'update'])->name('update');
            });
        });
        Route::middleware('plan.feature:multi_company_switcher')->group(function () {
            Route::get('/companies', [CompanySwitchController::class, 'index'])->name('companies.index');
            Route::post('/companies/{company}/switch', [CompanySwitchController::class, 'switch'])->middleware('throttle:30,1')->name('companies.switch');
        });
        Route::middleware('can:manage-people')->prefix('employees/import')->name('employees.import.')->group(function () {
            Route::get('/', [EmployeeImportController::class, 'create'])->name('create');
            Route::get('/template', [EmployeeImportController::class, 'template'])->name('template');
            Route::post('/', [EmployeeImportController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::get('/{token}', [EmployeeImportController::class, 'review'])->name('review');
            Route::post('/{token}/mapping', [EmployeeImportController::class, 'mapping'])->name('mapping');
            Route::post('/{token}/auto-fix', [EmployeeImportController::class, 'autoFix'])->name('auto-fix');
            Route::patch('/{token}/rows/{index}', [EmployeeImportController::class, 'updateRow'])->whereNumber('index')->name('rows.update');
            Route::delete('/{token}/rows/{index}', [EmployeeImportController::class, 'removeRow'])->whereNumber('index')->name('rows.destroy');
            Route::get('/{token}/errors-csv', [EmployeeImportController::class, 'errorsCsv'])->name('errors-csv');
            Route::post('/{token}/commit', [EmployeeImportController::class, 'commit'])->name('commit');
            Route::delete('/{token}', [EmployeeImportController::class, 'destroy'])->name('destroy');
        });
        Route::middleware('can:manage-settings')->group(function () {
            Route::delete('/employees/clear-all', [EmployeeController::class, 'clearAll'])->name('employees.clear-all');
            Route::patch('/employees/{employee}/archive', [EmployeeController::class, 'archive'])->name('employees.archive');
            Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        });
        Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
        Route::get('/employees/{employee}', [\App\Http\Controllers\EmployeeProfileController::class, 'showAdmin'])->name('employees.show');
        Route::patch('/employees/{employee}/quick-update', [\App\Http\Controllers\EmployeeProfileController::class, 'quickUpdateAdmin'])->name('employees.quick-update');
        Route::post('/employees/{employee}/avatar', [\App\Http\Controllers\EmployeeProfileController::class, 'uploadAdminAvatar'])->name('employees.avatar');
        Route::get('/employees/{employee}/avatar', [\App\Http\Controllers\EmployeeProfileController::class, 'showAdminAvatar'])->name('employees.avatar.show');
        Route::prefix('employees-onboarding')->name('employees.self-onboarding.')->group(function () {
            Route::get('/', [\App\Http\Controllers\EmployeeOnboardingController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\EmployeeOnboardingController::class, 'store'])->name('store');
            Route::post('/{invite}/activate', [\App\Http\Controllers\EmployeeOnboardingController::class, 'activate'])->name('activate');
            Route::delete('/{invite}', [\App\Http\Controllers\EmployeeOnboardingController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('employees-exit-settlement')->name('employees.exit-settlement.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ExitSettlementController::class, 'index'])->name('index');
            Route::post('/calculate', [\App\Http\Controllers\ExitSettlementController::class, 'calculate'])->name('calculate');
            Route::post('/pdf', [\App\Http\Controllers\ExitSettlementController::class, 'pdf'])->name('pdf');
        });
        Route::post('/employees/{employee}/resend-login', [EmployeeController::class, 'resendLogin'])->name('employees.resend-login')->middleware('throttle:6,1');
        Route::get('/employees/{employee}/documents', [EmployeeDocumentController::class, 'employeeIndex'])->name('employees.documents.index');
        Route::post('/employees/{employee}/documents/prompt', [EmployeeDocumentController::class, 'prompt'])->name('employees.documents.prompt');
        Route::post('/employees/{employee}/documents/assign-required', [EmployeeDocumentController::class, 'assignRequired'])->name('employees.documents.assign-required');

        Route::get('/documents', [EmployeeDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/bulk-prompt', [EmployeeDocumentController::class, 'bulkPrompt'])->name('documents.bulk-prompt');
        Route::post('/documents/{employeeDocument}/upload-on-behalf', [EmployeeDocumentController::class, 'uploadOnBehalf'])->name('documents.upload-on-behalf');
        Route::post('/documents/{employeeDocument}/review', [EmployeeDocumentController::class, 'review'])->name('documents.review');
        Route::delete('/documents/{employeeDocument}', [EmployeeDocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('/payroll', [PayrollRunController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/gross-up', [\App\Http\Controllers\GrossUpCalculatorController::class, 'index'])->name('payroll.gross-up.index');
        Route::post('/payroll/gross-up/calculate', [\App\Http\Controllers\GrossUpCalculatorController::class, 'calculate'])->name('payroll.gross-up.calculate');
        Route::post('/payroll', [PayrollRunController::class, 'store'])->name('payroll.store');
        Route::prefix('payroll/adjustments')->name('payroll.adjustments.')->group(function () {
            Route::middleware('can:prepare-payroll')->group(function () {
                Route::get('/', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'index'])->name('index');
                Route::post('/preview', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'preview'])->name('preview');
                Route::post('/', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'store'])->name('store');
            });
            Route::middleware('can:approve-payroll')->group(function () {
                Route::post('/{batch}/approve', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'approve'])->name('approve');
                Route::post('/{batch}/reject', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'reject'])->name('reject');
                Route::post('/{batch}/revert', [\App\Http\Controllers\PayAdjustmentWizardController::class, 'revert'])->name('revert');
            });
        });
        Route::get('/payroll/{payrollRun}', [PayrollRunController::class, 'show'])->name('payroll.show');
        Route::post('/payroll-items/{payrollItem}/preview', [PayrollRunController::class, 'previewItem'])->name('payroll.items.preview');
        Route::patch('/payroll-items/{payrollItem}', [PayrollRunController::class, 'updateItem'])->name('payroll.items.update');
        Route::post('/payroll-items/{payrollItem}/bulk-apply', [PayrollRunController::class, 'bulkApplyItem'])->name('payroll.items.bulk-apply');
        Route::post('/anomalies/{anomalyFlag}/resolve', [PayrollRunController::class, 'resolveAnomaly'])->name('anomalies.resolve');
        Route::post('/payroll/{payrollRun}/approve', [PayrollRunController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payrollRun}/submit', [PayrollRunController::class, 'submit'])->middleware('can:prepare-payroll')->name('payroll.submit');
        Route::post('/payroll/{payrollRun}/withdraw', [PayrollRunController::class, 'withdraw'])->middleware('can:prepare-payroll')->name('payroll.withdraw');
        Route::post('/payroll/{payrollRun}/reopen', [PayrollRunController::class, 'reopen'])->middleware('can:approve-payroll')->name('payroll.reopen');
        Route::delete('/payroll/{payrollRun}', [PayrollRunController::class, 'destroy'])->middleware('can:prepare-payroll')->name('payroll.destroy');
        Route::post('/payroll-items/{payrollItem}/back-pay', [PayrollRunController::class, 'backPay'])->middleware('can:prepare-payroll')->name('payroll.items.back-pay');
        Route::post('/payroll/{payrollRun}/mark-paid', [PayrollRunController::class, 'markPaid'])->middleware('can:approve-payroll')->name('payroll.mark-paid');
        Route::post('/payroll-items/{payrollItem}/email', [PayrollRunController::class, 'sendEmail'])->name('payroll.items.email');
        Route::post('/payroll/{payrollRun}/email-all', [PayrollRunController::class, 'sendAllEmails'])->name('payroll.email-all');
        Route::post('/payroll/{payrollRun}/send-all', [PayrollRunController::class, 'sendAll'])->name('payroll.send-all');
        Route::get('/payroll/{payrollRun}/inputs-template', [PayrollRunController::class, 'inputsTemplate'])->middleware('can:prepare-payroll')->name('payroll.inputs.template');
        Route::post('/payroll/{payrollRun}/inputs', [PayrollRunController::class, 'importInputs'])->middleware(['can:prepare-payroll', 'throttle:20,1'])->name('payroll.inputs.import');
        Route::get('/payroll/{payrollRun}/email-status', [PayrollRunController::class, 'emailStatus'])->name('payroll.email-status');
        Route::get('/payroll-items/{payrollItem}/whatsapp', [PayrollRunController::class, 'openWhatsApp'])->name('payroll.items.whatsapp');
        Route::get('/payroll/{payrollRun}/export/{type}', [PayrollRunController::class, 'export'])->name('payroll.export');
        Route::get('/payroll/{payrollRun}/wage-bill', [PayrollRunController::class, 'wageBill'])->name('payroll.wage-bill');
        Route::get('/payroll/{payrollRun}/wage-bill/pdf', [PayrollRunController::class, 'wageBillPdf'])->name('payroll.wage-bill.pdf');
        Route::get('/payroll/{payrollRun}/wage-bill/export', [PayrollRunController::class, 'wageBillExport'])->name('payroll.wage-bill.export');
        Route::post('/payroll/{payrollRun}/exchange-rate', [PayrollRunController::class, 'exchangeRate'])->middleware('can:prepare-payroll')->name('payroll.exchange-rate');
        Route::get('/payroll/{payrollRun}/payouts/{layout}', [PayrollRunController::class, 'payouts'])->middleware('can:export-payroll')->name('payroll.payouts');

        Route::get('/leave', [LeaveRequestController::class, 'index'])->name('leave.index');
        Route::post('/leave/{leaveRequest}/decide', [LeaveRequestController::class, 'decide'])->name('leave.decide');
        Route::post('/leave', [LeaveRequestController::class, 'store'])->middleware('can:manage-people')->name('leave.record');
        Route::post('/leave/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->middleware('can:manage-people')->name('leave.cancel');
        Route::get('/leave/employees/{employee}', [LeaveRequestController::class, 'ledger'])->middleware('can:manage-people')->name('leave.ledger');
        Route::middleware('can:manage-settings')->prefix('settings/whatsapp')->name('settings.whatsapp.')->group(function () {
            Route::get('/', [\App\Http\Controllers\WhatsAppSettingsController::class, 'index'])->name('index');
            Route::put('/', [\App\Http\Controllers\WhatsAppSettingsController::class, 'update'])->name('update');
        });
        Route::middleware('can:manage-settings')->prefix('settings/departments')->name('settings.departments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\DepartmentController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\DepartmentController::class, 'store'])->name('store');
            Route::post('/standards', [\App\Http\Controllers\DepartmentController::class, 'addStandards'])->name('standards');
            Route::patch('/{department}/toggle', [\App\Http\Controllers\DepartmentController::class, 'toggle'])->name('toggle');
            Route::delete('/{department}', [\App\Http\Controllers\DepartmentController::class, 'destroy'])->name('destroy');
        });
        Route::middleware('can:manage-settings')->prefix('settings/leave-types')->name('settings.leave-types.')->group(function () {
            Route::get('/', [LeaveTypeController::class, 'index'])->name('index');
            Route::put('/rates', [LeaveTypeController::class, 'updateRates'])->name('rates');
            Route::post('/', [LeaveTypeController::class, 'store'])->name('store');
            Route::put('/{leaveType}', [LeaveTypeController::class, 'update'])->name('update');
        });
        Route::prefix('settings/working-hours')->name('settings.working-hours.')->group(function () {
            Route::get('/', [WorkScheduleController::class, 'index'])->middleware('can:manage-people')->name('index');
            Route::middleware('can:manage-settings')->group(function () {
                Route::post('/presets', [WorkScheduleController::class, 'storePreset'])->name('presets.store');
                Route::post('/shifts', [WorkScheduleController::class, 'storeShift'])->name('shifts.store');
                Route::patch('/shifts/{shiftTemplate}', [WorkScheduleController::class, 'updateShift'])->name('shifts.update');
                Route::put('/{workSchedule}', [WorkScheduleController::class, 'update'])->name('update');
                Route::post('/{workSchedule}/employees', [WorkScheduleController::class, 'assign'])->name('assign');
            });
            Route::get('/{workSchedule}', [WorkScheduleController::class, 'edit'])->middleware('can:manage-people')->name('edit');
        });

        Route::middleware('can:manage-people')->group(function () {
            Route::get('/employees/{employee}/contracts', [ContractDocumentController::class, 'index'])->name('employees.contracts.index');
            Route::post('/employees/{employee}/contracts', [ContractDocumentController::class, 'store'])->name('employees.contracts.store');
            Route::get('/contracts/{contract}', [ContractDocumentController::class, 'edit'])->name('contracts.edit');
            Route::put('/contracts/{contract}', [ContractDocumentController::class, 'update'])->name('contracts.update');
            Route::get('/contracts/{contract}/pdf', [ContractDocumentController::class, 'preview'])->name('contracts.pdf');
            Route::post('/contracts/{contract}/void', [ContractDocumentController::class, 'void'])->name('contracts.void');
            Route::post('/contracts/{contract}/notified', [ContractDocumentController::class, 'notified'])->name('contracts.notified');
        });
        Route::middleware(['can:manage-people', 'can:use-attendance'])->prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::post('/records', [AttendanceController::class, 'correct'])->name('correct');
            Route::get('/roster', [AttendanceController::class, 'roster'])->name('roster');
            Route::post('/roster/generate', [AttendanceController::class, 'generate'])->name('roster.generate');
            Route::post('/roster/publish', [AttendanceController::class, 'publish'])->name('roster.publish');
            Route::post('/swaps/{swap}/decide', [AttendanceController::class, 'decideSwap'])->name('swaps.decide');
            Route::get('/setup', [AttendanceController::class, 'setup'])->name('setup');
            Route::patch('/settings', [AttendanceController::class, 'updateSettings'])->name('settings.update');
            Route::get('/apologies', [AttendanceController::class, 'apologies'])->name('apologies.index');
            Route::post('/apologies/{apology}/decide', [AttendanceController::class, 'decideApology'])->name('apologies.decide');
            Route::post('/sites', [AttendanceController::class, 'storeSite'])->name('sites.store');
            Route::patch('/sites/{site}', [AttendanceController::class, 'updateSite'])->name('sites.update');
        });
        Route::post('/payroll/{payrollRun}/attendance', [AttendanceController::class, 'pull'])->middleware(['can:prepare-payroll', 'can:use-attendance'])->name('payroll.attendance.pull');
        Route::middleware(['can:export-payroll', 'plan.feature:contractor_wht'])->prefix('returns')->name('compliance.')->group(function () {
            Route::get('/', [ComplianceController::class, 'index'])->name('index');
            Route::post('/', [ComplianceController::class, 'record'])->name('record');
            Route::get('/{filing}/proof', [ComplianceController::class, 'proof'])->name('proof');
        });
        Route::middleware(['can:prepare-payroll', 'plan.feature:contractor_wht'])->prefix('contractors')->name('contractors.')->group(function () {
            Route::get('/', [ContractorController::class, 'index'])->name('index');
            Route::post('/', [ContractorController::class, 'store'])->name('store');
            Route::put('/{contractor}', [ContractorController::class, 'update'])->name('update');
            Route::post('/payments', [ContractorController::class, 'storePayment'])->name('payments.store');
            Route::post('/payments/{payment}/decide', [ContractorController::class, 'decide'])->name('payments.decide');
            Route::get('/payments/{payment}/wht-certificate', [ContractorController::class, 'whtCertificate'])->name('payments.wht-certificate');
            Route::post('/payments/{payment}/wht-whatsapp', [ContractorController::class, 'sendWhtWhatsApp'])->middleware('throttle:10,1')->name('payments.wht-whatsapp');
            Route::delete('/payments/{payment}', [ContractorController::class, 'destroyPayment'])->name('payments.destroy');
            Route::get('/export/{type}', [ContractorController::class, 'export'])->middleware('can:export-payroll')->name('export');
        });
        Route::middleware(['can:prepare-payroll'])->prefix('piece-work')->name('piece-work.')->group(function () {
            Route::get('/', [\App\Http\Controllers\PieceWorkController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\PieceWorkController::class, 'store'])->name('store');
            Route::post('/import', [\App\Http\Controllers\PieceWorkController::class, 'importCsv'])->name('import');
            Route::post('/{pieceWorkLog}/decide', [\App\Http\Controllers\PieceWorkController::class, 'decide'])->name('decide');
            Route::delete('/{pieceWorkLog}', [\App\Http\Controllers\PieceWorkController::class, 'destroy'])->name('destroy');
        });
        Route::middleware(['can:export-payroll'])->prefix('accounting')->name('accounting.')->group(function () {
            Route::get('/', [\App\Http\Controllers\AccountingController::class, 'index'])->name('index');
            Route::get('/missing-details', [\App\Http\Controllers\AccountingController::class, 'missingDetails'])->name('missing-details');
            Route::post('/accounts', [\App\Http\Controllers\AccountingController::class, 'updateAccounts'])->name('accounts.update');
            Route::post('/batches/{batch}/decide', [\App\Http\Controllers\AccountingController::class, 'decideBatch'])->name('batches.decide');
            Route::post('/{payrollRun}/reverse', [\App\Http\Controllers\AccountingController::class, 'reverseRun'])->middleware('can:approve-payroll')->name('reverse');
            Route::get('/{payrollRun}/journal/{type}', [\App\Http\Controllers\AccountingController::class, 'exportJournal'])->name('journal.export');
            Route::get('/{payrollRun}/portal-return/{type}', [\App\Http\Controllers\AccountingController::class, 'exportPortalReturn'])->name('portal-return');
            Route::get('/{payrollRun}/approval-pack', [\App\Http\Controllers\AccountingController::class, 'approvalPack'])->name('approval-pack');
            Route::get('/{payrollRun}/liabilities', [\App\Http\Controllers\AccountingController::class, 'liabilities'])->name('liabilities');
            Route::get('/{payrollRun}/liabilities/csv', [\App\Http\Controllers\AccountingController::class, 'liabilitiesCsv'])->name('liabilities.csv');
            Route::get('/{payrollRun}/reconciliation', [\App\Http\Controllers\AccountingController::class, 'reconciliation'])->name('reconciliation');
            Route::get('/{payrollRun}/remittance', [\App\Http\Controllers\AccountingController::class, 'remittanceSchedule'])->name('remittance');
            Route::get('/{payrollRun}/payslips-zip', [\App\Http\Controllers\AccountingController::class, 'payslipsZip'])->name('payslips-zip');
        });
        Route::middleware(['can:manage-people'])->prefix('disciplinary')->name('disciplinary.')->group(function () {
            Route::get('/', [\App\Http\Controllers\DisciplinaryController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\DisciplinaryController::class, 'store'])->name('store');
            Route::post('/{disciplinaryRecord}/status', [\App\Http\Controllers\DisciplinaryController::class, 'updateStatus'])->name('status');
            Route::delete('/{disciplinaryRecord}', [\App\Http\Controllers\DisciplinaryController::class, 'destroy'])->name('destroy');
        });
        Route::middleware(['can:export-payroll'])->prefix('reports/builder')->name('reports.builder')->group(function () {
            Route::get('/', [\App\Http\Controllers\AccountingController::class, 'reportBuilder']);
            Route::post('/export', [\App\Http\Controllers\AccountingController::class, 'exportCustomReport'])->name('.export');
            Route::post('/save', [\App\Http\Controllers\AccountingController::class, 'saveReport'])->name('.save');
            Route::delete('/saved/{savedReport}', [\App\Http\Controllers\AccountingController::class, 'deleteReport'])->name('.delete');
        });
        Route::middleware(['can:export-payroll'])->get('/reports/pivot/{payrollRun}', [\App\Http\Controllers\AccountingController::class, 'pivotSummary'])->name('reports.pivot');
        Route::middleware(['can:manage-people', 'plan.feature:maker_checker'])->prefix('bank-changes')->name('bank-changes.')->group(function () {
            Route::get('/', [BankChangeController::class, 'index'])->name('index');
            Route::post('/{change}/approve', [BankChangeController::class, 'approve'])->name('approve');
            Route::post('/{change}/reject', [BankChangeController::class, 'reject'])->name('reject');
        });
        Route::middleware(['can:manage-people', 'plan.feature:loans_and_advances'])->prefix('loans')->name('loans.')->group(function () {
            Route::get('/', [LoanController::class, 'index'])->name('index');
            Route::post('/', [LoanController::class, 'store'])->name('store');
            Route::post('/{loan}/approve', [LoanController::class, 'approve'])->name('approve');
            Route::post('/{loan}/reject', [LoanController::class, 'reject'])->name('reject');
            Route::post('/{loan}/payoff', [LoanController::class, 'payoff'])->name('payoff');
            Route::post('/{loan}/cancel', [LoanController::class, 'cancel'])->name('cancel');
        });
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/company', [SettingsController::class, 'company'])->name('settings.company');
        Route::get('/settings/statutory', [SettingsController::class, 'statutory'])->name('settings.statutory');
        Route::get('/settings/components', [SettingsController::class, 'components'])->name('settings.components.index');
        Route::get('/settings/document-requirements', [SettingsController::class, 'documentRequirements'])->name('settings.document-requirements.index');
        Route::middleware('can:manage-settings')->prefix('settings/branding')->name('settings.branding.')->group(function () {
            Route::get('/', [\App\Http\Controllers\BrandingController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\BrandingController::class, 'update'])->name('update');
            Route::post('/reset', [\App\Http\Controllers\BrandingController::class, 'reset'])->name('reset');
            Route::get('/logo/{variant?}', [\App\Http\Controllers\BrandingController::class, 'logo'])->name('logo');
            Route::get('/email-preview/{template}', [\App\Http\Controllers\BrandingController::class, 'previewEmail'])->name('email-preview');
            Route::get('/login-preview/{theme}', [\App\Http\Controllers\BrandingController::class, 'previewLogin'])->name('login-preview');
        });
        Route::middleware('can:manage-settings')->prefix('settings/benefits')->name('settings.benefits.')->group(function () {
            Route::get('/', [BenefitSchemeController::class, 'index'])->name('index');
            Route::post('/', [BenefitSchemeController::class, 'store'])->name('store');
            Route::post('/quick-add', [BenefitSchemeController::class, 'quickAdd'])->name('quick-add');
            Route::patch('/{benefitScheme}/toggle', [BenefitSchemeController::class, 'toggle'])->name('toggle');
            Route::post('/enroll', [BenefitSchemeController::class, 'enroll'])->name('enroll');
            Route::delete('/enroll/{enrollment}', [BenefitSchemeController::class, 'unenroll'])->name('unenroll');
        });
        Route::get('/payroll/{payrollRun}/benefits/{benefitScheme}/remittance', [BenefitSchemeController::class, 'exportRemittance'])
            ->middleware('can:export-payroll')
            ->name('payroll.benefits.remittance');
        Route::middleware('can:manage-people')->prefix('settings/onboarding')->name('settings.onboarding.')->group(function () {
            Route::get('/', [EmployeeSetupController::class, 'index'])->name('index');
            Route::post('/preset', [EmployeeSetupController::class, 'applyPreset'])->name('preset');
            Route::patch('/fields', [EmployeeSetupController::class, 'updateFields'])->name('fields');
            Route::post('/analyze-template', [EmployeeSetupController::class, 'analyzeTemplate'])->name('analyze-template');
            Route::post('/build-template', [EmployeeSetupController::class, 'buildTemplate'])->name('build-template');
            Route::post('/unlock-template', [EmployeeSetupController::class, 'unlockTemplate'])->middleware('can:manage-settings')->name('unlock-template');
        });
        Route::middleware('can:manage-people')->get('/settings/employee-setup', fn () => redirect()->route('settings.onboarding.index'))->name('settings.employee-setup');
        Route::middleware('can:manage-settings')->prefix('settings/billing')->name('settings.billing.')->group(function () {
            Route::get('/', [BillingController::class, 'index'])->name('index');
            Route::post('/invoices', [BillingController::class, 'createInvoice'])->name('invoices.store');
            Route::post('/invoices/{invoice}/proof', [BillingController::class, 'uploadProof'])->name('invoices.proof');
            Route::post('/addons', [BillingController::class, 'requestAddon'])->name('addons.store');
            // Online payment through Lenco: at most 3 payment prompts a minute per user (stops USSD prompt spam).
            Route::post('/invoices/{invoice}/lenco/mobile-money', [\App\Http\Controllers\LencoPaymentController::class, 'mobileMoney'])->middleware('throttle:payment-init')->name('lenco.mobile-money');
            Route::post('/invoices/{invoice}/lenco/checkout', [\App\Http\Controllers\LencoPaymentController::class, 'checkout'])->middleware('throttle:payment-init')->name('lenco.checkout');
            Route::get('/lenco/payments/{payment}', [\App\Http\Controllers\LencoPaymentController::class, 'status'])->middleware('throttle:30,1')->name('lenco.status');
        });
        Route::middleware(['can:manage-team'])->prefix('settings/team')->name('settings.team.')->group(function () {
            Route::get('/', [TeamController::class, 'index'])->name('index');
            Route::post('/', [TeamController::class, 'store'])->name('store');
            Route::patch('/{member}', [TeamController::class, 'update'])->name('update');
            Route::post('/{member}/deactivate', [TeamController::class, 'deactivate'])->name('deactivate');
            Route::post('/{member}/reactivate', [TeamController::class, 'reactivate'])->name('reactivate');
            Route::post('/{member}/resend', [TeamController::class, 'resendInvite'])->middleware('throttle:6,1')->name('resend');
            Route::post('/{member}/reset-two-factor', [TeamController::class, 'resetTwoFactor'])->middleware('throttle:6,1')->name('reset-two-factor');
        });
        Route::middleware(['can:manage-team'])->prefix('settings/roles')->name('settings.roles.')->group(function () {
            Route::get('/', [\App\Http\Controllers\OrgRoleController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\OrgRoleController::class, 'store'])->name('store');
            Route::put('/{orgRole}', [\App\Http\Controllers\OrgRoleController::class, 'update'])->name('update');
            Route::post('/{orgRole}/clone', [\App\Http\Controllers\OrgRoleController::class, 'cloneRole'])->name('clone');
            Route::delete('/{orgRole}', [\App\Http\Controllers\OrgRoleController::class, 'destroy'])->name('destroy');
        });
        Route::post('/settings/company', [SettingsController::class, 'updateCompany'])->middleware('can:manage-settings')->name('settings.company.update');
        Route::post('/settings/components', [SettingsController::class, 'storeComponent'])->name('settings.components.store');
        Route::patch('/settings/components/{payComponent}/toggle', [SettingsController::class, 'toggleComponent'])->name('settings.components.toggle');
        Route::post('/settings/document-requirements', [SettingsController::class, 'storeDocumentRequirement'])->middleware('can:manage-people')->name('settings.document-requirements.store');
        Route::patch('/settings/document-requirements/{documentRequirement}', [SettingsController::class, 'updateDocumentRequirement'])->middleware('can:manage-people')->name('settings.document-requirements.update');
        Route::patch('/settings/document-requirements/{documentRequirement}/toggle', [SettingsController::class, 'toggleDocumentRequirement'])->middleware('can:manage-people')->name('settings.document-requirements.toggle');
        Route::middleware('can:manage-settings')->prefix('settings/cba-scales')->name('settings.cba-scales.')->group(function () {
            Route::post('/', [\App\Http\Controllers\CbaWageScaleController::class, 'store'])->name('store');
            Route::patch('/{cbaWageScale}/toggle', [\App\Http\Controllers\CbaWageScaleController::class, 'toggle'])->name('toggle');
            Route::delete('/{cbaWageScale}', [\App\Http\Controllers\CbaWageScaleController::class, 'destroy'])->name('destroy');
        });
    });
});
