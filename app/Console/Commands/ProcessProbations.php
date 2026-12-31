<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Employee;
use Illuminate\Console\Command;

class ProcessProbations extends Command
{
    protected $signature = 'zamsmart:process-probations';

    protected $description = 'Activate employees whose probation end date has passed and record an audit log entry.';

    public function handle(): int
    {
        $today = now()->toDateString();

        $due = Employee::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereNotNull('probation_end_date')
            ->whereDate('probation_end_date', '<=', $today)
            ->get();

        $count = 0;
        foreach ($due as $employee) {
            $endedOn = $employee->probation_end_date?->format('d M Y');
            $employee->forceFill(['probation_end_date' => null])->save();

            ActivityLog::create([
                'company_profile_id' => $employee->company_profile_id,
                'user_id' => null,
                'area' => 'people',
                'description' => "Probation completed automatically for {$employee->full_name} ({$employee->staff_no}) — ended {$endedOn}.",
                'url' => route('employees.edit', $employee),
            ]);
            $count++;
        }

        $this->info("Processed {$count} completed probation(s).");

        return self::SUCCESS;
    }
}
