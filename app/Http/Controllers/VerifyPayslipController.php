<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public payslip check for banks, landlords and lenders: confirms a payslip was issued by
 * ZamSmart and shows only what is needed to compare it with the paper copy.
 */
class VerifyPayslipController extends Controller
{
    public function form(Request $request): View|RedirectResponse
    {
        if ($request->filled('code')) {
            $code = PayrollItem::normalizeVerificationCode((string) $request->query('code'));

            return $code === '' ? redirect()->route('payslips.verify.form') : redirect()->route('payslips.verify', $code);
        }

        return view('verify.payslip', ['code' => null, 'item' => null]);
    }

    public function show(string $code): View
    {
        $code = PayrollItem::normalizeVerificationCode($code);

        $item = PayrollItem::withoutGlobalScopes()
            ->where('verification_code', $code)
            ->with([
                'payrollRun' => fn ($q) => $q->withoutGlobalScopes(),
                'employee' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->first();

        // Only payslips of approved or paid runs are valid; a reopened run's code stops working.
        if ($item && ! in_array($item->payrollRun?->status, ['approved', 'paid'], true)) {
            $item = null;
        }

        return view('verify.payslip', [
            'code' => implode('-', str_split($code, 4)),
            'item' => $item,
            'company' => $item ? \App\Models\CompanyProfile::find($item->company_profile_id) : null,
            'maskedName' => $item ? self::maskName($item->snapshot['employee']['full_name'] ?? $item->employee?->full_name ?? '') : null,
        ]);
    }

    /** "Mwansa Banda" → "Mwansa B." */
    private static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = array_shift($parts) ?? '';
        $initials = array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)).'.', $parts);

        return trim($first.' '.implode(' ', $initials));
    }
}
