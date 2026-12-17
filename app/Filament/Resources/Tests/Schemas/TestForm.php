<?php

namespace App\Filament\Resources\Tests\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;

class TestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('course_lesson_id')
                    ->label('Урок')
                    ->relationship('lesson', 'title')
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
