<?php

namespace App\Notifications;

use App\Models\LessonProgress;
use Illuminate\Bus\Queueable;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class EssayChecked extends Notification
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
        $isCompleted = $this->progress->status === 'completed';

        return [
            'progress_id' => $this->progress->id,
            'lesson_id' => $lesson->id,
            'slug' => $lesson->topic->course->slug,
            'status' => $this->progress->status,
            'feedback' => $this->progress->teacher_feedback,
            'message' => $isCompleted
                ? "Эссе по уроку «{$lesson->title}» принято."
                : "Эссе по уроку «{$lesson->title}» отклонено.",
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $lesson = $this->progress->lesson;
        $isCompleted = $this->progress->status === 'completed';

        $mail = (new MailMessage)
            ->subject($isCompleted ? "Эссе принято: {$lesson->title}" : "Эссе отклонено: {$lesson->title}");

        if ($isCompleted) {
            $mail->line("Преподаватель принял ваше эссе по уроку «{$lesson->title}».");
        } else {
            $mail->line("Преподаватель отклонил ваше эссе по уроку «{$lesson->title}». Попробуйте ещё раз.");
        }

        if ($this->progress->teacher_feedback) {
            $mail->line("Комментарий преподавателя: {$this->progress->teacher_feedback}");
        }

        return $mail->action('Открыть курс', url("/courses/{$lesson->topic->course->slug}"));
    }

    public function toWebPush($notifiable, $notification)
    {
        $lesson = $this->progress->lesson;
        $isCompleted = $this->progress->status === 'completed';

        return (new WebPushMessage)
            ->title($isCompleted ? 'Эссе принято' : 'Эссе отклонено')
            ->body($lesson->title)
            ->icon('/icons/icon-192x192.png')
            ->action('Открыть', url("/courses/{$lesson->topic->course->slug}"))
            ->data(['url' => url("/courses/{$lesson->topic->course->slug}")]);
    }
}
