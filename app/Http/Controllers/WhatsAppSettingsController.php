<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WaApiClient;
use App\Services\WhatsApp\WhatsAppNotificationService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppSettingsController extends Controller
{
    public function index(WaApiClient $waApi): View
    {
        $company = Tenant::company();
        $toggles = WhatsAppNotificationService::TOGGLES;
        $configured = $waApi->isConfigured();

        return view('admin.settings.whatsapp', compact('company', 'toggles', 'configured'));
    }

    public function update(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 404);

        $settings = [];
        foreach (array_keys(WhatsAppNotificationService::TOGGLES) as $key) {
            $settings[$key] = $request->boolean("settings.{$key}");
        }

        $company->update(['whatsapp_settings' => $settings]);

        return back()->with('success', 'WhatsApp notification preferences saved.');
    }
}
