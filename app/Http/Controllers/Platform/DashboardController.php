<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyProfile;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Publication;
use Illuminate\View\View;

/** Super Admin overview: employer verification queue and the public website at a glance. */
class DashboardController extends Controller
{
    public function index(): View
    {
        $employerCounts = CompanyProfile::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('platform.dashboard', [
            'employerCounts' => $employerCounts,
            'newInquiries' => Inquiry::where('status', Inquiry::STATUS_NEW)->count(),
            'openInquiries' => Inquiry::whereIn('status', [Inquiry::STATUS_NEW, Inquiry::STATUS_OPEN])->count(),
            'publishedCount' => Publication::published()->count(),
            'draftCount' => Publication::whereNull('published_at')->count(),
            'downloads' => (int) Publication::sum('download_count'),
            'faqCount' => Faq::published()->count(),
            'pendingEmployers' => CompanyProfile::where('status', CompanyProfile::STATUS_PENDING)->latest('submitted_at')->limit(5)->get(),
            'latestInquiries' => Inquiry::latest()->limit(5)->get(),
            'activity' => ActivityLog::platform()->with('user')->latest('created_at')->limit(8)->get(),
        ]);
    }

    public function activity(): View
    {
        $area = array_key_exists((string) request('area'), ActivityLog::AREAS) ? request('area') : null;

        return view('platform.activity', [
            'area' => $area,
            'entries' => ActivityLog::platform()->with('user')->when($area, fn ($q) => $q->where('area', $area))
                ->latest('created_at')->paginate(40)->withQueryString(),
        ]);
    }
}
