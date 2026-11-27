<?php

namespace App\Notifications;

use App\Models\SystemSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $category = 'system',
        public readonly string $severity = 'info',
        public readonly ?string $actionUrl = null,
        public readonly array $metadata = []
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (SystemSetting::getValue('email_notifications_enabled', false)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category,
            'severity' => $this->severity,
            'action_url' => $this->actionUrl,
            'metadata' => $this->metadata,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("[NIS-PCRMS] {$this->title}")
            ->greeting("Dear {$notifiable->rank} {$notifiable->name},")
            ->line($this->message);

        if ($this->actionUrl) {
            $mail->action('Open in NIS-PCRMS', $this->actionUrl);
        }

        return $mail->line('Nigeria Immigration Service - Document Fraud Unit');
    }
}
