<?php

namespace App\Console\Commands;

use App\Services\AttendanceAutomationService;
use Illuminate\Console\Command;

class AttendanceAutomationCommand extends Command
{
    protected $signature = 'zamsmart:attendance-automation';

    protected $description = 'Send end-of-shift clock-out prompts and auto-close shifts left away from site past COB';

    public function handle(AttendanceAutomationService $automation): int
    {
        $result = $automation->processAll();
        $this->info("COB prompts sent: {$result['cob_prompts']}, Auto-closed shifts: {$result['auto_closed']}");

        return self::SUCCESS;
    }
}
