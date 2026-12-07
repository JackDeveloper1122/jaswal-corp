<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Log;

class Notifier
{
    /**
     * Send an AppNotification (database + mail) to each recipient, resolving
     * a per-recipient URL (since the same event links to a different route
     * per role), then also push it to any browsers that recipient has
     * subscribed for Web Push. Every failure is logged and swallowed so a
     * bad mail/push config can never break the real action the user just
     * performed.
     *
     * @param  iterable<User|null>  $recipients
     * @param  callable(User):string  $urlResolver
     * @param  array<int, array{path: string, name?: string, mime?: string}>  $attachments
     */
    public static function send(iterable $recipients, string $title, string $body, callable $urlResolver, string $icon = 'fa-bell', string $level = 'info', array $attachments = []): void
    {
        foreach ($recipients as $recipient) {
            if (! $recipient instanceof User) {
                continue;
            }

            $resolvedUrl = $urlResolver($recipient);

            try {
                $recipient->notify(new AppNotification(
                    title: $title,
                    body: $body,
                    url: $resolvedUrl,
                    icon: $icon,
                    level: $level,
                    attachments: $attachments,
                ));
            } catch (\Throwable $e) {
                Log::warning('Notification send failed: '.$e->getMessage());
            }

            foreach ($recipient->pushSubscriptions as $subscription) {
                try {
                    app(WebPushService::class)->send($subscription, $title, $body, $resolvedUrl);
                } catch (\Throwable $e) {
                    Log::warning('Push send failed: '.$e->getMessage());
                }
            }
        }
    }
}
