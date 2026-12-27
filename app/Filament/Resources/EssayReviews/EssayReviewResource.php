<?php

namespace App\Filament\Resources\EssayReviews;

use App\Filament\Resources\EssayReviews\Pages\EditEssayReview;
use App\Filament\Resources\EssayReviews\Pages\ListEssayReviews;
use App\Models\LessonProgress;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EssayReviewResource extends Resource
{
    protected static ?string $model = LessonProgress::class;

    protected static ?string $navigationLabel = 'Проверка эссе';

    protected static ?string $modelLabel = 'Эссе';

    protected static ?string $pluralModelLabel = 'Эссе на проверку';

    protected static ?string $slug = 'essay-reviews';

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = Filament::auth()->user();

        return parent::getEloquentQuery()
            ->whereNotNull('essay_text')
            ->when($user && ! $user->hasRole('super_admin'), function (Builder $query) use ($user) {
                $query->whereHas('lesson.teachers', function (Builder $teachers) use ($user) {
                    $teachers->where('users.id', $user->id);
                });
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Placeholder::make('student')
                ->label('Ученик')
                ->content(fn (LessonProgress $record) => $record->enrollment?->user?->name ?? '—'),

            Placeholder::make('lesson')
                ->label('Урок')
                ->content(fn (LessonProgress $record) => $record->lesson?->title ?? '—'),

            Placeholder::make('essay_text')
                ->label('Текст эссе')
                ->content(fn (LessonProgress $record) => $record->essay_text ?? '—'),

            Select::make('status')
                ->label('Решение')
                ->options([
                    'completed' => 'Принять',
                    'rejected' => 'Отклонить',
                ])
                ->required(),

            Textarea::make('teacher_feedback')
                ->label('Комментарий преподавателя')
                ->required()
                ->rows(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('enrollment.user.name')
                    ->label('Ученик')
                    ->searchable(),

                TextColumn::make('lesson.title')
                    ->label('Урок')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge(),

                TextColumn::make('submitted_at')
                    ->label('Отправлено')
                    ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'essay_pending' => 'На проверке',
                        'completed' => 'Принято',
                        'rejected' => 'Отклонено',
                    ]),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->actions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEssayReviews::route('/'),
            'edit' => EditEssayReview::route('/{record}/edit'),
        ];
    }
}
