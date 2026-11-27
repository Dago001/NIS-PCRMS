<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SystemAlertNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notifyUser(
        User $recipient,
        string $title,
        string $message,
        string $category = 'system',
        string $severity = 'info',
        ?string $actionUrl = null,
        array $metadata = []
    ): void {
        $recipient->notify(new SystemAlertNotification(
            title: $title,
            message: $message,
            category: $category,
            severity: $severity,
            actionUrl: $actionUrl,
            metadata: $metadata
        ));
        $recipient->clearUnreadNotificationsCache();
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function notifyRoles(
        array $roleNames,
        string $title,
        string $message,
        string $category = 'system',
        string $severity = 'info',
        ?string $actionUrl = null,
        array $metadata = [],
        ?int $excludeUserId = null
    ): void {
        /** @var Collection<int, User> $users */
        $users = User::query()
            ->where('account_status', 'active')
            ->role($roleNames)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get();

        foreach ($users as $user) {
            $this->notifyUser($user, $title, $message, $category, $severity, $actionUrl, $metadata);
        }
    }
}
