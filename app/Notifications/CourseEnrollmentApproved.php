<?php

namespace App\Notifications;

use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class CourseEnrollmentApproved extends Notification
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

    protected function getCourseUrl(): string
    {
        $course = $this->enrollment->course;

        return rtrim(config('app.frontend_url'), '/')."/courses/{$course->slug}";
    }

    public function toArray($notifiable): array
    {
        $course = $this->enrollment->course;

        return [
            'enrollment_id' => $this->enrollment->id,
            'slug' => $course->slug,
            'title' => $course->title,
            'message' => "Вам назначен курс «{$course->title}». Можно приступать к урокам!",
            'url' => $this->getCourseUrl(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $course = $this->enrollment->course;

        return (new MailMessage)
            ->subject("Курс назначен: {$course->title}")
            ->line("Преподаватель назначил вам курс «{$course->title}».")
            ->line('Вы можете перейти к первому уроку.')
            ->action('Перейти к курсу', $this->getCourseUrl());
    }

    public function toWebPush($notifiable, $notification)
    {
        $course = $this->enrollment->course;

        return (new WebPushMessage)
            ->title("Курс назначен: {$course->title}")
            ->body('Нажмите, чтобы перейти к урокам.')
            ->icon('/icons/icon-192x192.png')
            ->action('Открыть', $this->getCourseUrl())
            ->data(['url' => $this->getCourseUrl()]);
    }
}
