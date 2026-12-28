<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\Employee;
use App\Models\PayrollRun;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Command palette search: the signed-in employer's people, runs and pages only (tenant scope applies). */
class SearchController extends Controller
{
    private const LIMIT = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 60);
        $user = $request->user();
        $results = [];

        foreach ($this->pages($user) as $page) {
            if ($q === '' || str_contains(mb_strtolower($page['label'].' '.$page['keywords']), mb_strtolower($q))) {
                $results[] = ['group' => 'Go to', 'label' => $page['label'], 'sub' => null, 'url' => $page['url']];
            }
        }

        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

            if ($user->can('manage-people')) {
                Employee::query()
                    ->where(function ($w) use ($q, $like) {
                        // Every word must hit a name ("mwansa ban" finds Mwansa Banda); works on SQLite and MySQL.
                        $w->where(function ($names) use ($q) {
                            foreach (preg_split('/\s+/', $q) as $word) {
                                $wl = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%';
                                $names->where(fn ($n) => $n->where('first_name', 'like', $wl)->orWhere('last_name', 'like', $wl));
                            }
                        })
                            ->orWhere('staff_no', 'like', $like)->orWhere('nrc_number', 'like', $like)
                            ->orWhere('job_title', 'like', $like)->orWhere('department', 'like', $like);
                    })
                    ->orderByRaw("case when status = 'active' then 0 else 1 end")->orderBy('first_name')
                    ->limit(self::LIMIT)->get()
                    ->each(function (Employee $e) use (&$results) {
                        $results[] = [
                            'group' => 'Employees',
                            'label' => $e->full_name,
                            'sub' => trim("{$e->staff_no} · {$e->job_title}".($e->status !== 'active' ? ' · '.ucfirst($e->status) : ''), ' ·'),
                            'url' => route('employees.show', $e),
                        ];
                    });
            }

            if ($user->can('prepare-payroll')) {
                $periods = $this->periodsMatching($q);
                PayrollRun::query()
                    ->where(fn ($w) => $w->where('period', 'like', $like)->orWhere('label', 'like', $like)
                        ->when($periods, fn ($w2) => $w2->orWhereIn('period', $periods)))
                    ->orderByDesc('period')->orderBy('sequence')
                    ->limit(self::LIMIT)->get()
                    ->each(function (PayrollRun $r) use (&$results) {
                        $results[] = ['group' => 'Payroll runs', 'label' => $r->displayName(), 'sub' => ucfirst($r->status), 'url' => route('payroll.show', $r)];
                    });

                Contractor::query()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('tpin', 'like', $like))
                    ->orderBy('name')->limit(3)->get()
                    ->each(function (Contractor $c) use (&$results) {
                        $results[] = ['group' => 'Contractors', 'label' => $c->name, 'sub' => $c->tpin ? "TPIN {$c->tpin}" : null, 'url' => route('contractors.index')];
                    });
            }
        }

        return response()->json(['results' => array_slice($results, 0, 20)]);
    }

    /** Lets "nov 2026" or "november" find run periods. */
    private function periodsMatching(string $q): array
    {
        if (! preg_match('/^([a-z]{3,9})\.?\s*(\d{4})?$/i', $q, $m)) {
            return [];
        }
        try {
            $month = Carbon::parse("1 {$m[1]} 2000")->month;
        } catch (\Throwable) {
            return [];
        }
        $years = isset($m[2]) ? [(int) $m[2]] : range((int) now()->year - 2, (int) now()->year + 1);

        return array_map(fn ($y) => sprintf('%04d-%02d', $y, $month), $years);
    }

    private function pages($user): array
    {
        $pages = [
            ['label' => 'Dashboard', 'keywords' => 'home overview', 'url' => route('dashboard')],
            ['label' => 'Ask ZamSmart', 'keywords' => 'assistant ai health score query variance', 'url' => route('assistant.index')],
        ];
        if ($user->can('manage-people')) {
            array_push($pages,
                ['label' => 'Employees', 'keywords' => 'staff people', 'url' => route('employees.index')],
                ['label' => 'Add employee', 'keywords' => 'new hire create', 'url' => route('employees.create')],
                ['label' => 'Self-onboarding links', 'keywords' => 'invite new hire link', 'url' => route('employees.self-onboarding.index')],
                ['label' => 'Exit & gratuity calculator', 'keywords' => 'termination severance settlement certificate', 'url' => route('employees.exit-settlement.index')],
                ['label' => 'Import employees', 'keywords' => 'bulk upload excel csv', 'url' => route('employees.import.create')],
                ['label' => 'Documents', 'keywords' => 'files nrc', 'url' => route('documents.index')],
                ['label' => 'Leave', 'keywords' => 'holiday sick absence', 'url' => route('leave.index')],
                ['label' => 'Loans & advances', 'keywords' => 'salary advance', 'url' => route('loans.index')],
                ['label' => 'Bank detail changes', 'keywords' => 'account mobile money approve', 'url' => route('bank-changes.index')],
            );
        }
        if ($user->can('prepare-payroll')) {
            array_push($pages,
                ['label' => 'Payroll runs', 'keywords' => 'pay salaries run payslips', 'url' => route('payroll.index')],
                ['label' => 'Gross-up calculator', 'keywords' => 'net to gross reverse paye salary', 'url' => route('payroll.gross-up.index')],
                ['label' => 'Contractors', 'keywords' => 'withholding tax wht consultants', 'url' => route('contractors.index')],
            );
        }
        if ($user->can('export-payroll')) {
            $pages[] = ['label' => 'Compliance centre', 'keywords' => 'returns zra paye napsa nhima sdl wcfcb filing due', 'url' => route('compliance.index')];
        }
        if ($user->can('manage-settings')) {
            array_push($pages,
                ['label' => 'Settings', 'keywords' => 'company profile', 'url' => route('settings.index')],
                ['label' => 'Departments', 'keywords' => 'teams units org structure', 'url' => route('settings.departments.index')],
                ['label' => 'WhatsApp alerts', 'keywords' => 'waapi notifications otp reminders', 'url' => route('settings.whatsapp.index')],
                ['label' => 'Leave types', 'keywords' => 'settings annual sick maternity rates divisor', 'url' => route('settings.leave-types.index')],
            );
        }
        if ($user->memberships()->whereNull('deactivated_at')->count() > 1) {
            $pages[] = ['label' => 'My companies', 'keywords' => 'switch employer workspace group accountant', 'url' => route('companies.index')];
        }
        if ($user->can('manage-team')) {
            $pages[] = ['label' => 'Team', 'keywords' => 'users admin hr accountant invite', 'url' => route('settings.team.index')];
        }

        return $pages;
    }
}
