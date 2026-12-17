<?php

namespace App\Filament\Resources\CourseLessons\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CourseLessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('topic.course.title')->label('Курс'),
                TextColumn::make('topic.title')->label('Тема'),
                TextColumn::make('position')->label('№')->sortable(),
                TextColumn::make('title')->label('Урок')->searchable(),
                IconColumn::make('has_test')->label('Тест')->boolean(),
                IconColumn::make('has_essay')->label('Эссе')->boolean(),
            ])
            ->defaultSort('position')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
