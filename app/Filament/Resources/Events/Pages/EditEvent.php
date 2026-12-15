<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Notifications\EventReminder;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            Action::make('cancel')
                ->label('Снять с публикации')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->status === 'active')
                ->action(function () {
                    $this->record->update(['status' => 'cancelled']);

                    // Отправляем уведомление всем, кто нажал "Я буду"
                    foreach ($this->record->attendees as $user) {
                        $user->notify(new EventReminder($this->record, 'cancelled'));
                    }

                    Notification::make()
                        ->title('Событие снято с публикации')
                        ->success()
                        ->send();

                    // Обновляем страницу, чтобы кнопка исчезла
                    $this->redirect(static::getUrl(['record' => $this->record]));
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Вызывается после сохранения записи.
     */
    protected function afterSave(): void
    {
        $event = $this->record;

        // Если изменилась дата начала события
        if ($event->wasChanged('start_time')) {
            foreach ($event->attendees as $user) {
                $user->notify(new EventReminder($event, 'rescheduled'));
            }
        }
    }
}
