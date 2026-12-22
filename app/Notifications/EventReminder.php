<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class EventReminder extends Notification
{
    use Queueable;

    /**
     * @param  string  $type  'day', 'hours', 'cancelled', 'rescheduled'
     */
    public function __construct(public Event $event, public string $type) {}

    public function via(User $notifiable): array
    {
        $channels = ['database', 'mail'];
        if ($notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    public function toArray($notifiable): array
    {
        $message = $this->getMessage();

        return [
            'event_id' => $this->event->id,
            'slug' => $this->event->slug,
            'title' => $this->event->title,
            'start_time' => $this->event->start_time->toIso8601String(),
            'type' => $this->type,
            'message' => $message,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = $this->getSubject();
        $message = (new MailMessage)
            ->subject($subject)
            ->line($this->getMessage());

        // Добавляем детали, если это не отмена
        if ($this->type !== 'cancelled') {
            $message->line("Начало: {$this->event->start_time->format('d.m.Y H:i')}");
            $message->line("Место: {$this->event->location}");
        }

        return $message->action('Открыть событие', url("/events/{$this->event->slug}"));
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title($this->getSubject())
            ->body($this->getMessage())
            ->icon('/icons/icon-192x192.png')
            ->action('Открыть', url("/events/{$this->event->slug}"))
            ->data(['url' => url("/events/{$this->event->slug}")]);
    }

    /**
     * Возвращает тему для письма и пуша в зависимости от типа
     */
    protected function getSubject(): string
    {
        return match ($this->type) {
            'day' => "Напоминание: {$this->event->title} завтра",
            'hours' => "Напоминание: {$this->event->title} через 2 часа",
            'cancelled' => "Событие отменено: {$this->event->title}",
            'rescheduled' => "Событие перенесено: {$this->event->title}",
            default => "Событие: {$this->event->title}",
        };
    }

    /**
     * Возвращает текст сообщения в зависимости от типа
     */
    protected function getMessage(): string
    {
        return match ($this->type) {
            'day' => "Событие «{$this->event->title}» начнётся завтра.",
            'hours' => "Событие «{$this->event->title}» начнётся через 2 часа.",
            'cancelled' => "Событие «{$this->event->title}» было отменено.",
            'rescheduled' => "Событие «{$this->event->title}» было перенесено на новую дату.",
            default => "Событие «{$this->event->title}».",
        };
    }
}
