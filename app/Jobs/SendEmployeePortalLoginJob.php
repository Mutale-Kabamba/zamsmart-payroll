<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\EmployerOnboardingService;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Emails an employee their portal sign-in details in the background (used by bulk import).
 * The temporary password is generated inside the job, so it is never stored in the queue.
 */
class SendEmployeePortalLoginJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $userId) {}

    public function handle(EmployerOnboardingService $onboarding): void
    {
        $user = User::find($this->userId);
        if (! $user || ! $user->company || $user->role !== User::ROLE_EMPLOYEE) {
            return;
        }

        Tenant::run($user->company, function () use ($onboarding, $user) {
            if ($error = $onboarding->resendEmployeePortalLogin($user)) {
                throw new \RuntimeException($error); // retried by the queue
            }
        });
    }
}
