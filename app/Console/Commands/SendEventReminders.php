<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Notifications\EventReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';
    protected $description = 'Напоминания о событиях за 1 день и 2 часа';

    public function handle(): int
    {
        $this->sendForWindow(now('Asia/Yekaterinburg')->addDay(), 'day');
        $this->sendForWindow(now('Asia/Yekaterinburg')->addHours(2), 'hours');
        return self::SUCCESS;
    }

    protected function sendForWindow(Carbon $target, string $type): void
    {
        // Ищем события в окне ±5 минут от целевого времени
        $events = Event::whereBetween('start_time', [
            $target->copy()->subMinutes(5),
            $target->copy()->addMinutes(5),
        ])->get();

        foreach ($events as $event) {
            foreach ($event->attendees as $user) {
                $user->notify(new EventReminder($event, $type));
            }
        }
    }
}
