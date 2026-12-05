<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class EventReminder extends Notification
{
    use Queueable;

    public function __construct(public Event $event, public string $type) {}

    /**
     * Определяем каналы доставки.
     */
    public function via($notifiable): array
    {
        $channels = ['database', 'mail']; // Письмо и колокольчик на сайте

        // Добавляем пуш, если у пользователя есть подписка
        if ($notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /**
     * Данные для «колокольчика» (база данных).
     */
    public function toArray($notifiable): array
    {
        $label = $this->type === 'day' ? 'завтра' : 'через 2 часа';
        return [
            'event_id' => $this->event->id,
            'slug' => $this->event->slug,
            'title' => $this->event->title,
            'start_time' => $this->event->start_time->toIso8601String(),
            'type' => $this->type,
            'message' => "Напоминание: {$this->event->title} {$label}",
        ];
    }

    /**
     * Письмо на почту.
     */
    public function toMail($notifiable): MailMessage
    {
        $label = $this->type === 'day' ? 'завтра' : 'через 2 часа';

        return (new MailMessage)
            ->subject("Напоминание: {$this->event->title} {$label}")
            ->line("Событие «{$this->event->title}» начнётся {$label}.")
            ->line("Начало: {$this->event->start_time->format('d.m.Y H:i')}")
            ->line("Место: {$this->event->location}")
            ->action('Открыть событие', url("/events/{$this->event->slug}"));
    }

    /**
     * Web Push уведомление (всплывающее окно браузера).
     */
    public function toWebPush($notifiable, $notification)
    {
        $label = $this->type === 'day' ? 'завтра' : 'через 2 часа';

        return (new WebPushMessage)
            ->title("Напоминание: {$this->event->title}")
            ->body("Событие начнётся {$label}. Не забудьте!")
            ->icon('/icons/icon-192x192.png') // Путь к иконке на фронтенде
            ->action('Открыть', url("/events/{$this->event->slug}"))
            ->data(['url' => url("/events/{$this->event->slug}")]);
    }
}
