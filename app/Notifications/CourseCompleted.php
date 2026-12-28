<?php

namespace App\Notifications;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class CourseCompleted extends Notification
{
    use Queueable;

    public function __construct(public Certificate $certificate) {}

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
        $course = $this->certificate->course;

        return [
            'certificate_uuid' => $this->certificate->certificate_uuid,
            'course_id' => $course->id,
            'course_title' => $course->title,
            'message' => "Вы завершили курс «{$course->title}»! Сертификат готов.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontend = rtrim(config('app.frontend_url', config('app.url')), '/');
        $url = "{$frontend}/dashboard/certificates";

        return (new MailMessage)
            ->subject("Курс завершён: {$this->certificate->course->title}")
            ->greeting('Здравствуйте!')
            ->line("Поздравляем! Вы успешно завершили курс «{$this->certificate->course->title}».")
            ->line('Сертификат доступен в вашем личном кабинете.')
            ->action('Проверить сертификат', $url)
            ->salutation('С уважением, Церковь Слово Истины');
    }

    public function toWebPush($notifiable, $notification)
    {
        $course = $this->certificate->course;

        return (new WebPushMessage)
            ->title("Курс завершён: {$course->title}")
            ->body('Ваш сертификат готов!')
            ->icon('/icons/icon-192x192.png')
            ->action('Открыть', url('/dashboard/certificates'))
            ->data(['url' => url('/dashboard/certificates')]);
    }
}
