<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushNotifier
{
    /**
     * Send a push notification to every subscribed device of a user.
     *
     * @param  array{title: string, body: string, url?: string}  $payload
     */
    public function sendToUser(User $user, array $payload): void
    {
        if (blank(config('webpush.public_key')) || blank(config('webpush.private_key'))) {
            return;
        }

        $subscriptions = $user->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => (string) config('webpush.subject'),
                    'publicKey' => (string) config('webpush.public_key'),
                    'privateKey' => (string) config('webpush.private_key'),
                ],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $message = (string) json_encode($payload, JSON_UNESCAPED_UNICODE);

        /** @var PushSubscription $subscription */
        foreach ($subscriptions as $subscription) {
            try {
                $report = $webPush->sendOneNotification(
                    new Subscription(
                        $subscription->endpoint,
                        $subscription->p256dh,
                        $subscription->auth,
                        'aes128gcm',
                    ),
                    $message,
                );

                if ($report->isSubscriptionExpired()) {
                    $subscription->delete();
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
