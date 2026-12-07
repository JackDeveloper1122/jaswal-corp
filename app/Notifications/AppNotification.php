<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<int, array{path: string, name?: string, mime?: string}>  $attachments
     */
    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $icon = 'fa-bell',
        public string $level = 'info',
        public array $attachments = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
            'level' => $this->level,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title)
            ->view('emails.notification', [
                'title' => $this->title,
                'body' => $this->body,
                'url' => $this->url,
                'level' => $this->level,
            ]);

        // Most mail providers reject messages over ~25MB; keep a safe
        // combined cap so a large drawing/document upload (allowed up to
        // 50MB on disk) can't produce an email that silently fails to send.
        // Anything that doesn't fit is simply left off — the "View in
        // Jaswal Corp" link in the email body still gets them to it.
        $maxTotalBytes = 15 * 1024 * 1024;
        $runningBytes = 0;

        foreach ($this->attachments as $attachment) {
            if (empty($attachment['path']) || ! is_file($attachment['path'])) {
                continue;
            }

            $size = filesize($attachment['path']);

            if ($size === false || $runningBytes + $size > $maxTotalBytes) {
                continue;
            }

            $runningBytes += $size;

            $mail->attach($attachment['path'], [
                'as' => $attachment['name'] ?? basename($attachment['path']),
                'mime' => $attachment['mime'] ?? null,
            ]);
        }

        return $mail;
    }
}
