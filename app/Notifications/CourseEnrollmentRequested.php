<?php

namespace App\Notifications;

use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class CourseEnrollmentRequested extends Notification
{
    use Queueable;

    public function __construct(public CourseEnrollment $enrollment) {}

    public function via(User $notifiable): array
    {
        $channels = ['database', 'mail'];
        if ($notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /**
     * Абсолютный URL на редактирование курса (в админке Filament).
     */
    protected function getCourseUrl(): string
    {
        return route(
            'filament.admin.resources.courses.edit',
            ['record' => $this->enrollment->course_id],
            true,
        );
    }

    public function toArray($notifiable): array
    {
        $course = $this->enrollment->course;

        return [
            'enrollment_id' => $this->enrollment->id,
            'course_slug' => $course->slug,
            'course_id' => $course->id,
            'message' => "Новая заявка на курс «{$course->title}» от {$this->enrollment->user->name}",
            'url' => $this->getCourseUrl(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $course = $this->enrollment->course;

        return (new MailMessage)
            ->subject('Новая заявка на курс')
            ->line("Пользователь {$this->enrollment->user->name} хочет записаться на курс «{$course->title}».")
            ->action('Открыть курс и проверить заявку', $this->getCourseUrl());
    }

    public function toWebPush($notifiable, $notification)
    {
        $course = $this->enrollment->course;

        return (new WebPushMessage)
            ->title('Новая заявка на курс')
            ->body("{$this->enrollment->user->name} → {$course->title}")
            ->action('Открыть', $this->getCourseUrl())
            ->data(['url' => $this->getCourseUrl()]);
    }
}
