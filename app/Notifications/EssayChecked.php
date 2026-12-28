<?php

namespace App\Notifications;

use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Bus\Queueable;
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
        $course = $lesson->topic->course;
        $isCompleted = $this->progress->status === 'completed';

        $frontend = rtrim(config('app.frontend_url', config('app.url')), '/');

        // Ведём на страницу урока в курсе; если хочешь на курс — убери /lessons/{id}
        $url = "{$frontend}/dashboard/courses/{$course->slug}/lessons/{$lesson->id}";

        return [
            'progress_id' => $this->progress->id,
            'lesson_id' => $lesson->id,
            'slug' => $course->slug,
            'status' => $this->progress->status,
            'feedback' => $this->progress->teacher_feedback,
            'message' => $isCompleted
                ? "Эссе по уроку «{$lesson->title}» принято."
                : "Эссе по уроку «{$lesson->title}» отклонено.",
            'url' => $url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $progress = $this->progress;
        $lesson = $progress->lesson;
        $course = $lesson?->topic?->course;
        $frontend = rtrim(config('app.frontend_url', config('app.url')), '/');

        $url = $course
            ? "{$frontend}/dashboard/courses/{$course->slug}"
            : "{$frontend}/dashboard/courses";

        $subject = $progress->status === 'completed' ? 'Эссе принято' : 'Эссе отклонено';

        return (new MailMessage)
            ->subject("{$subject}: {$lesson?->title}")
            ->greeting('Здравствуйте!')
            ->line($progress->status === 'completed'
                ? "Преподаватель принял ваше эссе по уроку «{$lesson?->title}»."
                : "Преподаватель отклонил ваше эссе по уроку «{$lesson?->title}».")
            ->line("Комментарий преподавателя: {$progress->teacher_feedback}")
            ->action('Открыть курс', $url)
            ->salutation('С уважением, Церковь Слово Истины');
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
