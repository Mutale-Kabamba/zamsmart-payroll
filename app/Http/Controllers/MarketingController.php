<?php

namespace App\Http\Controllers;

use App\Models\StatutoryRuleVersion;
use Illuminate\View\View;

class MarketingController extends Controller
{
    public function features(): View
    {
        return view('marketing.features');
    }

    public function pricing(): View
    {
        return view('marketing.pricing');
    }

    public function howItWorks(): View
    {
        return view('marketing.how-it-works');
    }

    /**
     * Shows the statutory rates currently configured in the system, so the
     * public page always matches what payroll actually calculates with.
     */
    public function compliance(): View
    {
        $rules = rescue(
            fn () => StatutoryRuleVersion::activeForDate(now()->toDateString()),
            null,
            report: false,
        );

        return view('marketing.compliance', ['rules' => $rules]);
    }

    public function terms(): View
    {
        return view('marketing.legal.terms');
    }

    public function privacy(): View
    {
        return view('marketing.legal.privacy');
    }

    public function dataPolicy(): View
    {
        return view('marketing.legal.data-policy');
    }

    public function cookies(): View
    {
        return view('marketing.legal.cookies');
    }

    public function dpa(): View
    {
        return view('marketing.legal.dpa');
    }
}
