<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** Server-side recovery when someone (e.g. the Super Admin) lost both their phone and recovery codes. */
class ResetTwoFactor extends Command
{
    protected $signature = 'user:reset-two-factor {email : The account to reset}';

    protected $description = 'Turn off two-factor sign-in for an account so it can be set up again';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account with that email.');

            return self::FAILURE;
        }

        $user->disableTwoFactor();
        Log::warning('Two-factor sign-in reset from the command line', ['user_id' => $user->id]);
        $this->info("Two-factor sign-in reset for {$user->email}. They will set it up again at next sign-in.");

        return self::SUCCESS;
    }
}
