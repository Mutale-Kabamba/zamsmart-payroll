<?php

namespace App\Console\Commands;

use App\Services\Lenco\LencoClient;
use App\Services\Lenco\LencoPaymentService;
use Illuminate\Console\Command;

/** Safety net for missed webhooks: asks Lenco about payments still waiting after 10 minutes. */
class ReconcileLencoPayments extends Command
{
    protected $signature = 'lenco:reconcile';

    protected $description = 'Check Lenco for payments still pending after 10 minutes';

    public function handle(LencoClient $client, LencoPaymentService $payments): int
    {
        if (! $client->enabled()) {
            $this->line('Lenco is not enabled.');

            return self::SUCCESS;
        }

        $counts = $payments->reconcile();
        $this->info("Checked {$counts['checked']}: {$counts['successful']} paid, {$counts['failed']} failed, {$counts['errors']} errors.");

        return self::SUCCESS;
    }
}
