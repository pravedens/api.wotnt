<?php

namespace App\Notifications;

use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class EssaySubmitted extends Notification
{
    use Queueable;

    public function __construct(public LessonProgress $progress) {}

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
        $lesson = $this->progress->lesson;

        return [
            'progress_id' => $this->progress->id,
            'lesson_id' => $lesson->id,
            'lesson_title' => $lesson->title,
            'student_name' => $this->progress->enrollment->user->name,
            'message' => "Новое эссе от {$this->progress->enrollment->user->name} по уроку «{$lesson->title}».",
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $lesson = $this->progress->lesson;
        $student = $this->progress->enrollment->user;

        return (new MailMessage)
            ->subject("Новое эссе: {$lesson->title}")
            ->line("Ученик {$student->name} отправил эссе по уроку «{$lesson->title}».")
            ->line('Проверьте эссе и выставьте оценку.')
            ->action('Проверить эссе', url("/admin/lesson-progress/{$this->progress->id}"));
    }

    public function toWebPush($notifiable, $notification)
    {
        $lesson = $this->progress->lesson;

        return (new WebPushMessage)
            ->title('Новое эссе на проверку')
            ->body("{$this->progress->enrollment->user->name} → {$lesson->title}")
            ->icon('/icons/icon-192x192.png')
            ->data(['url' => url('/admin/lesson-progress')]);
    }
}
