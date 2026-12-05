<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewEventNotification extends Notification
{
    use Queueable;

    public function __construct(public Event $event) {}

    /**
     * Определяем каналы доставки.
     */
    public function via($notifiable): array
    {
        $channels = ['database']; // Колокольчик на сайте

        // Если пользователь подписан на почту
        if ($notifiable->notify_events_email) {
            $channels[] = 'mail';
        }

        // Если пользователь подписан на пуш и у него есть активная подписка
        if ($notifiable->notify_events_push && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /**
     * Данные для колокольчика (канал database).
     */
    public function toArray($notifiable): array
    {
        return [
            'event_id' => $this->event->id,
            'slug' => $this->event->slug, // Для перехода на страницу
            'title' => $this->event->title,
            'message' => "Новое событие: {$this->event->title}",
            'start_time' => $this->event->start_time->toIso8601String(),
        ];
    }

    /**
     * Письмо на почту.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Новое событие: {$this->event->title}")
            ->line("Опубликовано новое событие: «{$this->event->title}».")
            ->line("Дата: {$this->event->start_time->format('d.m.Y H:i')}")
            ->action('Подробнее', url("/events/{$this->event->slug}"));
    }

    /**
     * Web Push уведомление.
     */
    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title("Новое событие: {$this->event->title}")
            ->body('Нажмите, чтобы узнать подробнее.')
            ->icon('/icons/icon-192x192.png')
            ->action('Открыть', url("/events/{$this->event->slug}"))
            ->data(['url' => url("/events/{$this->event->slug}")]); // Для обработки клика
    }
}
