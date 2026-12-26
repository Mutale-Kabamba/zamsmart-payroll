<?php

namespace App\Services\Payroll;

use App\Models\ActivityLog;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeBenefitEnrollment;
use App\Models\EmployeeContract;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Keeps draft payroll runs in step with the people in them. When an employee's details, contract,
 * approved leave, loans or benefit enrolments change, their payslip in every draft regular run is
 * recalculated (or added / removed), once, after the change is saved.
 */
class DraftRunSync
{
    /** @var array<int, true> */
    private array $pending = [];

    private bool $scheduled = false;

    private bool $running = false;

    /** @var array<string, true> "runId:employeeId" pairs not to refresh (the payslip that was just edited by hand) */
    private array $skip = [];

    public function __construct(private readonly PayrollRunService $runs) {}

    /** Watch the records a payslip is built from. */
    public static function listen(): void
    {
        $touch = fn (Model $model) => app(self::class)->touch($model instanceof Employee ? $model->id : $model->employee_id);

        foreach ([Employee::class, EmployeeContract::class, LeaveRequest::class, EmployeeLoan::class, EmployeeBenefitEnrollment::class] as $class) {
            $class::saved($touch);
            if ($class !== Employee::class) {
                $class::deleted($touch);
            }
        }
    }

    public function touch(?int $employeeId): void
    {
        if (! $employeeId || $this->running) {
            return;
        }

        $this->pending[$employeeId] = true;
        if ($this->scheduled) {
            return;
        }

        $this->scheduled = true;
        DB::afterCommit(fn () => $this->flush());
    }

    /** A hand edit on this payslip caused the change: leave that payslip as the person saved it. */
    public function skip(int $runId, int $employeeId): void
    {
        $this->skip["{$runId}:{$employeeId}"] = true;
    }

    public function flush(): void
    {
        $ids = array_keys($this->pending);
        $skip = $this->skip;
        $this->pending = [];
        $this->skip = [];
        $this->scheduled = false;

        $this->running = true;
        try {
            foreach ($ids as $id) {
                $this->syncEmployee($id, $skip);
            }
        } finally {
            $this->running = false;
        }
    }

    private function syncEmployee(int $employeeId, array $skip): void
    {
        $employee = Employee::withoutGlobalScopes()->find($employeeId);
        $company = $employee ? CompanyProfile::find($employee->company_profile_id) : null;
        if (! $company) {
            return;
        }

        Tenant::run($company, function () use ($employee, $skip) {
            $runs = PayrollRun::query()
                ->where('run_type', 'regular')
                ->whereNotIn('status', ['approved', 'paid'])
                ->orderBy('period')
                ->get();

            foreach ($runs as $run) {
                if (isset($skip["{$run->id}:{$employee->id}"])) {
                    continue;
                }
                try {
                    $result = DB::transaction(fn () => $this->runs->syncEmployee($run, $employee));
                } catch (Throwable $e) {
                    // A refresh must never undo the change that triggered it; the run can still be recalculated by hand.
                    report($e);

                    continue;
                }

                if ($result) {
                    $verb = ['added' => 'Added', 'updated' => 'Updated', 'removed' => 'Removed'][$result];
                    ActivityLog::record('payroll', "{$verb} {$employee->full_name}'s payslip in draft {$run->displayName()} after a change to their records", route('payroll.show', $run));
                }
            }
        });
    }
}
