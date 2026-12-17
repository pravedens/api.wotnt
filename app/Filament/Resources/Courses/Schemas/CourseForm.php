<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Str;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Название курса')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

            TextInput::make('slug')
                ->label('Slug')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),

            Textarea::make('description')
                ->label('Краткое содержание курса')
                ->rows(4)
                ->columnSpanFull(),

            FileUpload::make('thumbnail')
                ->label('Картинка курса')
                ->disk('yandex')
                ->directory('courses/thumbnails')
                ->image()
                ->imageEditor()
                ->saveUploadedFileUsing(function ($file) {
                    return Image::fromUpload($file)
                        ->orient()
                        ->cover(1200, 675)
                        ->toWebp()
                        ->quality(85)
                        ->store(path: 'courses/thumbnails', disk: 'yandex');
                })
                ->columnSpanFull(),
        ]);
    }
}
