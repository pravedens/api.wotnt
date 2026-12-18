<?php

namespace App\Filament\Resources\Tests\Schemas;

use App\Models\CourseLesson;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('course_lesson_id')
                    ->label('Урок')
                    ->options(
                        CourseLesson::with('topic.course')
                            ->where('has_test', true)
                            ->orderBy('position')
                            ->get()
                            ->mapWithKeys(fn ($l) => [
                                $l->id => "{$l->topic->course->title} → {$l->topic->title} → {$l->title}",
                            ])
                    )
                    ->searchable()
                    ->required(),

                Select::make('type')
                    ->label('Тип теста')
                    ->options([
                        'single' => 'Один правильный ответ',
                        'multiple' => 'Несколько правильных ответов',
                        'text' => 'Текстовый ответ',
                    ])
                    ->required(),

                TextInput::make('pass_score')
                    ->label('Проходной балл (%)')
                    ->numeric()
                    ->default(70),

                Repeater::make('questions')
                    ->relationship('questions')
                    ->schema([
                        Textarea::make('question')->label('Вопрос')->required(),
                        TextInput::make('position')->numeric()->default(0),

                        Repeater::make('answers')
                            ->relationship('answers')
                            ->schema([
                                TextInput::make('answer')->label('Ответ')->required(),
                                Toggle::make('is_correct')->label('Правильный'),
                            ])
                            ->addActionLabel('Добавить ответ')
                            ->reorderable()
                            ->collapsible(),
                    ])
                    ->addActionLabel('Добавить вопрос')
                    ->reorderable()
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }
}
