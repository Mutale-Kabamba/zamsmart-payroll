<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\CmsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Contact details, footer, social links, announcement bar and enquiry alerts for the public site. */
class SiteSettingsController extends Controller
{
    public function edit(): View
    {
        return view('platform.cms.settings', ['groups' => config('cms.settings')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $changed = CmsForm::save($request, collect(config('cms.settings'))->flatten(1)->all());

        if ($changed) {
            ActivityLog::record('settings', "Updated site settings ({$changed} ".str('field')->plural($changed).')', route('platform.settings.edit'));
        }

        return back()->with('success', $changed ? 'Site settings saved.' : 'No changes to save.');
    }
}
