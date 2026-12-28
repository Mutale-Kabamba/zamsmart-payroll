<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WaApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppController extends Controller
{
    public function index(WaApiClient $waApi): View
    {
        $enabled = $waApi->isEnabled();
        $hasInstance = filled(config('services.waapi.instance_id'));
        $hasToken = filled(config('services.waapi.token'));
        $configured = $waApi->isConfigured();
        $baseUrl = config('services.waapi.base_url');
        $status = $configured ? $waApi->status() : null;

        return view('platform.whatsapp.index', compact('enabled', 'hasInstance', 'hasToken', 'configured', 'baseUrl', 'status'));
    }

    public function sendTest(Request $request, WaApiClient $waApi): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:25'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $text = trim((string) ($data['message'] ?? '')) ?: 'Test message from ZamSmart Payroll via WaAPI — WhatsApp delivery is working!';
        $res = $waApi->sendMessage($data['phone'], $text);

        return $res['ok']
            ? back()->with('success', "Test WhatsApp message sent to {$res['chat_id']}.")
            : back()->withErrors(['whatsapp' => $res['error'] ?? 'Failed to send test message.']);
    }
}
