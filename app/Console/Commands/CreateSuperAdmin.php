<?php

namespace App\Console\Commands;

use App\Mail\SuperAdminInvitedMail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

/**
 * Creates the ZamSmart Super Admin on a live server. Defaults to the platform
 * address in config('app.super_admin_email') (zamsmartpayroll@gmail.com).
 *
 *   php artisan zamsmart:create-super-admin            # asks for a password
 *   php artisan zamsmart:create-super-admin --invite   # emails a set-password link instead
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'zamsmart:create-super-admin
        {--name= : Full name (default: ZAMSMART_SUPER_ADMIN_NAME)}
        {--email= : Sign-in email (default: ZAMSMART_SUPER_ADMIN_EMAIL)}
        {--invite : Email a set-password link instead of typing a password (no terminal input needed)}';

    protected $description = 'Create the ZamSmart Super Admin (verifies employers; cannot see employer data)';

    public function handle(): int
    {
        $name = $this->option('name') ?: (string) config('app.super_admin_name', 'ZamSmart Super Admin');
        $email = strtolower(trim($this->option('email') ?: (string) config('app.super_admin_email')));
        $invite = (bool) $this->option('invite') || ! $this->input->isInteractive();

        $existing = User::where('email', $email)->first();
        if ($existing) {
            if ($existing->isSuperAdmin()) {
                if (! $invite) {
                    $this->info("{$email} is already a Super Admin. Nothing to do.");
                    $this->line('Lost the password? Run this again with --invite to email a new set-password link.');

                    return self::SUCCESS;
                }

                return $this->sendInvite($existing, deleteOnFailure: false)
                    ? $this->done("A new set-password link was emailed to {$email} (valid for 3 days). The current password keeps working until it's changed.")
                    : self::FAILURE;
            }

            $this->error("{$email} is already used by an employer or employee account, so it can't be the Super Admin.");

            return self::FAILURE;
        }

        $password = null;
        if (! $invite) {
            $password = $this->secret('Password (min 8 characters, letters and numbers)');
            $confirm = $this->secret('Confirm password');
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm ?? null],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email'],
                'password' => $invite ? ['nullable'] : ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            // With --invite: an unusable random password until they set their own from the emailed link.
            'password' => $password ?? Hash::make(Str::random(64)),
            'role' => User::ROLE_SUPER_ADMIN,
            'company_profile_id' => null,
        ]);

        if (! $invite) {
            // Created by the server operator, so the address is treated as confirmed.
            $user->markEmailAsVerified();
            $this->info("Super Admin {$email} created. Sign in at ".route('login'));

            return self::SUCCESS;
        }

        return $this->sendInvite($user, deleteOnFailure: true)
            ? $this->done("Super Admin {$email} created. A link to create the password was emailed to {$email} (valid for 3 days).")
            : self::FAILURE;
    }

    /** Emails a set-password link; opening it also confirms the address (see SetPasswordController). */
    private function sendInvite(User $user, bool $deleteOnFailure): bool
    {
        $token = PasswordBroker::broker('invites')->createToken($user);
        $url = route('password.set', ['token' => $token, 'email' => $user->email]);

        try {
            Mail::to($user->email)->send(new SuperAdminInvitedMail($user, $url));
        } catch (Throwable $e) {
            if ($deleteOnFailure) {
                $user->delete();
            }
            $this->error("The set-password email couldn't be sent".($deleteOnFailure ? ', so nothing was created' : '').": {$e->getMessage()}");
            $this->line("Check the MAIL_* settings (try: php artisan mail:test {$user->email}), then run this again.");

            return false;
        }

        return true;
    }

    private function done(string $message): int
    {
        $this->info($message);

        return self::SUCCESS;
    }
}
