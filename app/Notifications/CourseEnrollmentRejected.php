<?php

namespace App\Notifications;

use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class CourseEnrollmentRejected extends Notification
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

    public function toArray($notifiable): array
    {
        $course = $this->enrollment->course;

        return [
            'enrollment_id' => $this->enrollment->id,
            'slug' => $course->slug,
            'title' => $course->title,
            'message' => "Заявка на курс «{$course->title}» отклонена.",
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $course = $this->enrollment->course;

        return (new MailMessage)
            ->subject("Заявка на курс отклонена: {$course->title}")
            ->line("Преподаватель отклонил вашу заявку на курс «{$course->title}».")
            ->line('Вы можете связаться с преподавателем для уточнения причин.');
    }

    public function toWebPush($notifiable, $notification)
    {
        $course = $this->enrollment->course;

        return (new WebPushMessage)
            ->title("Заявка отклонена: {$course->title}")
            ->body('Вы можете выбрать другой курс.')
            ->icon('/icons/icon-192x192.png')
            ->data(['url' => rtrim(config('app.frontend_url'), '/').'/discipleship']);
    }
}
