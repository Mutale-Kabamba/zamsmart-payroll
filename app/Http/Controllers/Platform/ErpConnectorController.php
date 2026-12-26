<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ErpConnector;
use App\Models\ErpJournalLog;
use App\Services\ErpConnectorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Super Admin-only ERP / Accounting Connectors console.
 * Manages connector templates, default Zambian GL mappings, sample journal exports,
 * and HMAC-signed REST webhook tests without exposing any employer payroll data.
 */
class ErpConnectorController extends Controller
{
    public function __construct(
        private readonly ErpConnectorService $service,
    ) {}

    public function index(Request $request): View
    {
        $connectors = ErpConnector::withCount('logs')->latest()->get();
        $selected = $request->filled('connector')
            ? $connectors->firstWhere('id', (int) $request->query('connector'))
            : $connectors->first();

        $preview = $selected ? $this->service->sampleJournal($selected) : null;
        $logs = ErpJournalLog::with(['connector', 'user'])->latest()->limit(20)->get();
        $defaults = ErpConnector::defaultZambianMappings();

        return view('platform.erp-connectors', compact('connectors', 'selected', 'preview', 'logs', 'defaults'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'provider' => ['required', 'in:'.implode(',', array_keys(ErpConnector::PROVIDERS))],
            'webhook_url' => ['nullable', 'url', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'split_by_department' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $connector = ErpConnector::create([
            'name' => $data['name'],
            'provider' => $data['provider'],
            'mode' => $data['provider'] === 'webhook' ? 'webhook' : 'file',
            'webhook_url' => $data['webhook_url'] ?? null,
            'webhook_secret' => $data['webhook_secret'] ?? null,
            'split_by_department' => $request->boolean('split_by_department'),
            'is_active' => true,
            'account_mappings' => ErpConnector::defaultZambianMappings(),
            'notes' => $data['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        ActivityLog::record('erp', "Created ERP connector “{$connector->name}” ({$connector->providerLabel()})", route('platform.erp.index', ['connector' => $connector->id]));

        return redirect()->route('platform.erp.index', ['connector' => $connector->id])
            ->with('success', "ERP connector “{$connector->name}” created with default Zambian Chart of Accounts.");
    }

    public function updateMappings(Request $request, ErpConnector $erpConnector): RedirectResponse
    {
        $data = $request->validate([
            'mappings' => ['required', 'array'],
            'mappings.*.code' => ['required', 'string', 'max:40'],
            'mappings.*.name' => ['required', 'string', 'max:120'],
            'mappings.*.type' => ['required', 'in:debit,credit'],
            'split_by_department' => ['nullable', 'boolean'],
            'webhook_url' => ['nullable', 'url', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        $update = [
            'account_mappings' => $data['mappings'],
            'split_by_department' => $request->boolean('split_by_department'),
        ];
        if (array_key_exists('webhook_url', $data)) {
            $update['webhook_url'] = $data['webhook_url'];
        }
        if (! empty($data['webhook_secret'])) {
            $update['webhook_secret'] = $data['webhook_secret'];
        }

        $erpConnector->update($update);

        return back()->with('success', "Mappings saved for “{$erpConnector->name}”.");
    }

    public function toggle(ErpConnector $erpConnector): RedirectResponse
    {
        $erpConnector->update(['is_active' => ! $erpConnector->is_active]);

        return back()->with('success', "Connector “{$erpConnector->name}” ".($erpConnector->is_active ? 'activated.' : 'paused.'));
    }

    public function exportSample(ErpConnector $erpConnector, string $format = 'auto'): StreamedResponse
    {
        $allowed = ['auto', 'csv', 'xml', 'json'];
        $fmt = in_array($format, $allowed, true) ? $format : 'auto';

        return $this->service->downloadSample($erpConnector, $fmt, Auth::user());
    }

    public function testWebhook(ErpConnector $erpConnector): RedirectResponse
    {
        if (empty($erpConnector->webhook_url)) {
            return back()->withErrors(['webhook_url' => 'Set a webhook URL before running a test.']);
        }

        $log = $this->service->testWebhook($erpConnector, Auth::user());

        return $log->status === 'success'
            ? back()->with('success', "Webhook test succeeded (HTTP {$log->response_code}).")
            : back()->withErrors(['webhook' => "Webhook test failed: {$log->response_message}"]);
    }

    public function destroy(ErpConnector $erpConnector): RedirectResponse
    {
        $name = $erpConnector->name;
        $erpConnector->delete();

        return redirect()->route('platform.erp.index')->with('success', "Connector “{$name}” deleted.");
    }
}
