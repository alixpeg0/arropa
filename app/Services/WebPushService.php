<?php

namespace App\Services;

use App\Models\{Notification, PushSubscription};
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\{Subscription, WebPush};

/** Avisos push del navegador (VAPID). Un fallo aquí nunca interrumpe un pago. */
class WebPushService
{
    /** Solo servicios de push de navegadores: evita que el servidor llame a direcciones arbitrarias. */
    public const HOSTS = '/^https:\/\/(fcm\.googleapis\.com|[a-z0-9.-]+\.push\.services\.mozilla\.com|[a-z0-9.-]+\.notify\.windows\.com|[a-z0-9.-]+\.push\.apple\.com)\//';

    public function send(Notification $notification): void
    {
        if (! config('push.private_key')) {
            return;
        }
        $subscriptions = PushSubscription::where('user_id', $notification->user_id)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }
        try {
            $push = new WebPush(['VAPID' => ['subject' => config('push.subject'),
                'publicKey' => config('push.public_key'), 'privateKey' => config('push.private_key')]], [], new \GuzzleHttp\Client(['timeout' => 8]));
            $payload = json_encode(['title' => 'Arropa', 'body' => $notification->message, 'url' => $notification->url]);
            foreach ($subscriptions as $s) {
                $push->queueNotification(Subscription::create(['endpoint' => $s->endpoint, 'publicKey' => $s->public_key,
                    'authToken' => $s->auth_token, 'contentEncoding' => 'aes128gcm']), $payload);
            }
            foreach ($push->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                } elseif (! $report->isSuccess()) {
                    Log::warning('Push rechazado', ['reason' => $report->getReason()]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Push: no se pudo enviar', ['error' => $e->getMessage()]);
        }
    }
}
