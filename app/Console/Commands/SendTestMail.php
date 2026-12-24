<?php

namespace App\Console\Commands;

use App\Services\MailTestService;
use Illuminate\Console\Command;

class SendTestMail extends Command
{
    protected $signature = 'mail:test {to : Email address to send the test message to}';

    protected $description = 'Send a test email using the configured mailer (e.g. Gmail SMTP)';

    public function handle(MailTestService $mail): int
    {
        $to = (string) $this->argument('to');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error("'{$to}' is not a valid email address.");

            return self::INVALID;
        }

        $status = $mail->status();
        $this->line("Mailer: {$status['mailer']}".($status['host'] ? " ({$status['host']}:{$status['port']})" : ''));
        $this->line("From:   {$status['from_name']} <{$status['from_address']}>");

        if ($status['mailer'] === 'smtp' && ! $status['is_configured']) {
            $this->error('SMTP is selected but MAIL_HOST, MAIL_USERNAME or MAIL_PASSWORD is empty in .env.');

            return self::FAILURE;
        }

        if ($error = $mail->send($to)) {
            $this->error($error);

            return self::FAILURE;
        }

        $this->info($status['mailer'] === 'log'
            ? 'Test email written to the log (MAIL_MAILER=log), not actually sent.'
            : "Test email sent to {$to}.");

        return self::SUCCESS;
    }
}
