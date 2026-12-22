<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Models\CourseEnrollment;
use App\Notifications\CourseEnrollmentApproved;
use App\Notifications\CourseEnrollmentRejected;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Заявки на курс';

    public function table(Table $table): Table
    {
        $pending = CourseEnrollment::where('course_id', $this->getOwnerRecord()->id)
            ->where('status', 'pending')
            ->count();

        return $table
            ->heading($pending > 0 ? "Заявки на курс — новых: {$pending}" : 'Заявки на курс')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Пользователь')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'completed' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'На рассмотрении',
                        'approved' => 'Одобрена',
                        'rejected' => 'Отклонена',
                        'completed' => 'Завершён',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата заявки')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label('Одобрить')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (CourseEnrollment $record) => $record->status === 'pending')
                    ->action(function (CourseEnrollment $record) {
                        $record->update([
                            'status' => 'approved',
                            'reviewed_by' => Filament::auth()->id(),
                            'reviewed_at' => now(),
                        ]);

                        $record->user->notify(new CourseEnrollmentApproved($record));

                        $studentRole = Role::firstOrCreate(
                            ['name' => 'student', 'guard_name' => 'web'],
                        );

                        if (! $record->user->hasRole($studentRole)) {
                            $record->user->assignRole($studentRole);
                        }

                        Notification::make()
                            ->title('Заявка одобрена')
                            ->success()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('Отклонить')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CourseEnrollment $record) => $record->status === 'pending')
                    ->action(function (CourseEnrollment $record) {
                        $record->update([
                            'status' => 'rejected',
                            'reviewed_by' => Filament::auth()->id(),
                            'reviewed_at' => now(),
                        ]);

                        $record->user->notify(new CourseEnrollmentRejected($record));

                        Notification::make()
                            ->title('Заявка отклонена')
                            ->warning()
                            ->send();
                    }),

                Action::make('unlock')
                    ->label('Разблокировать')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (CourseEnrollment $record) => $record->status === 'rejected')
                    ->action(function (CourseEnrollment $record) {
                        $record->update([
                            'status' => 'pending',
                            'reviewed_by' => null,
                            'reviewed_at' => null,
                        ]);

                        Notification::make()
                            ->title('Заявка разблокирована')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
