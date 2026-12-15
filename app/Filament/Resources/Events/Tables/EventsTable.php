<?php

namespace App\Filament\Resources\Events\Tables;

use App\Notifications\EventReminder; // <-- Используем существующий класс
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('start_time')
                    ->label('Начало')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('end_time')
                    ->label('Окончание')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('location')
                    ->label('Место')
                    ->limit(30),

                IconColumn::make('is_public')
                    ->label('Публичное')
                    ->boolean(),

                TextColumn::make('attendees_count')
                    ->label('Записалось')
                    ->counts('attendees')
                    ->sortable(),
            ])
            ->defaultSort('start_time', 'desc')
            ->recordActions([
                EditAction::make(),
                Action::make('cancel')
                    ->label('Снять с публикации')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record && $record->status == 'active')
                    ->action(function ($record) {
                        $record->update(['status' => 'cancelled']);

                        // Отправляем уведомление всем, кто нажал "Я буду"
                        foreach ($record->attendees as $user) {
                            $user->notify(new EventReminder($record, 'cancelled'));
                        }

                        Notification::make()
                            ->title('Событие снято с публикации')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
