<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends Web Push notifications (VAPID) to subscribed browsers/PWAs.
 * Fails softly when VAPID keys are not yet configured in .env.
 */
class WebPushService
{
    public function isConfigured(): bool
    {
        return filled(config('attendance.vapid.public_key')) && filled(config('attendance.vapid.private_key'));
    }

    public function publicKey(): ?string
    {
        return config('attendance.vapid.public_key') ?: null;
    }

    /**
     * @param  array{title: string, body: string, url?: string, tag?: string, actions?: array<int, array{action: string, title: string}>}  $payload
     * @return int number of notifications successfully queued/sent
     */
    public function sendToUser(?User $user, array $payload): int
    {
        if (! $user || ! $this->isConfigured()) {
            return 0;
        }

        $subscriptions = PushSubscription::where('user_id', $user->id)->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $auth = [
            'VAPID' => [
                'subject' => config('attendance.vapid.subject', 'mailto:zamsmartpayroll@gmail.com'),
                'publicKey' => config('attendance.vapid.public_key'),
                'privateKey' => config('attendance.vapid.private_key'),
            ],
        ];

        $webPush = new WebPush($auth);
        $json = json_encode($payload);
        $sent = 0;

        foreach ($subscriptions as $sub) {
            try {
                $subscription = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->p256dh,
                    'authToken' => $sub->auth,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);
                $webPush->queueNotification($subscription, $json);
            } catch (\Throwable $e) {
                Log::warning('Failed to queue Web Push notification', ['sub_id' => $sub->id, 'error' => $e->getMessage()]);
            }
        }

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();
            if ($report->isSuccess()) {
                $sent++;
                PushSubscription::where('endpoint', $endpoint)->update(['last_used_at' => now()]);
            } elseif ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', $endpoint)->delete();
            } else {
                Log::info('Web Push delivery failed', ['endpoint' => $endpoint, 'reason' => $report->getReason()]);
            }
        }

        return $sent;
    }
}
