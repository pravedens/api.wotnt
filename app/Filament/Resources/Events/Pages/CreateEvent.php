<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\User;
use App\Notifications\NewEventNotification;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Генерируем случайный цвет для календаря
        $r = random_int(0, 255);
        $g = random_int(0, 255);
        $b = random_int(0, 255);

        $data['color'] = sprintf('#%02X%02X%02X', $r, $g, $b);

        return $data;
    }

    protected function afterCreate(): void
    {
        $event = $this->record;

        // Находим всех, кто подписан хотя бы на один тип уведомлений
        $users = User::where('notify_events_email', true)
            ->orWhere('notify_events_push', true)
            ->get();

        foreach ($users as $user) {
            $user->notify(new NewEventNotification($event));
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
