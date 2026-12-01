<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class ActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly string $icon = 'bi-bell'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }

    /**
     * Kirim notifikasi ke semua user dengan role tertentu (kecuali pelaku aksi).
     *
     * @param list<string> $roles
     */
    public static function notifyRoles(
        array $roles,
        string $title,
        string $message,
        string $url,
        ?int $excludeUserId = null,
        string $icon = 'bi-bell'
    ): void {
        $recipients = User::all()->filter(
            fn (User $u) => $u->id !== $excludeUserId && $u->hasRole(...$roles)
        );

        static::notifyUsers($recipients, $title, $message, $url, $excludeUserId, $icon);
    }

    public static function notifyUsers(
        Collection $users,
        string $title,
        string $message,
        string $url,
        ?int $excludeUserId = null,
        string $icon = 'bi-bell'
    ): void {
        $filtered = $users->filter(fn (User $u) => $u->id !== $excludeUserId)->unique('id');
        if ($filtered->isEmpty()) {
            return;
        }

        NotificationFacade::send($filtered, new static($title, $message, $url, $icon));
    }
}
