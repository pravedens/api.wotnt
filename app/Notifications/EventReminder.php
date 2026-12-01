<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminder extends Notification
{
    use Queueable;

    public function __construct(public Event $event, public string $type) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray($notifiable): array
    {
        return [
            'event_id' => $this->event->id,
            'title' => $this->event->title,
            'start_time' => $this->event->start_time->toIso8601String(),
            'type' => $this->type,
        ];
    }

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
}
