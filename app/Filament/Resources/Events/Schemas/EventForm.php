<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Str;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                DateTimePicker::make('start_time')
                    ->label('Начало')
                    ->required(),

                DateTimePicker::make('end_time')
                    ->label('Окончание'),

                TextInput::make('location')
                    ->label('Место проведения')
                    ->maxLength(255),

                Textarea::make('description')
                    ->label('Краткое описание')
                    ->rows(3)
                    ->columnSpanFull(),

                RichEditor::make('content')
                    ->label('Полный текст')
                    ->columnSpanFull(),

                FileUpload::make('thumbnail')
                    ->label('Обложка события')
                    ->disk('yandex')
                    ->directory('events/thumbnails')
                    ->image()
                    ->imageEditor()
                    ->saveUploadedFileUsing(function ($file) {
                        return Image::fromUpload($file)
                            ->orient()
                            ->cover(1200, 675)
                            ->toWebp()
                            ->quality(85)
                            ->store(path: 'events/thumbnails', disk: 'yandex');
                    })
                    ->columnSpanFull(),

                Toggle::make('is_public')
                    ->label('Публичное событие (видят все)')
                    ->default(true)
                    ->live(),

                CheckboxList::make('allowed_roles')
                    ->label('Разрешить просмотр ролям')
                    ->options([
                        'minister' => 'Служитель (minister)',
                        'pastor' => 'Пастор (pastor)',
                        'user' => 'Пользователь (user)',
                        'member' => 'Член церкви (member)',
                        'pray' => 'Молитвенник (pray)',
                        'teacher' => 'Учитель (teacher)',
                        'student' => 'Ученик (student)',
                    ])
                    ->visible(fn (callable $get) => ! $get('is_public'))
                    ->required(fn (callable $get) => ! $get('is_public')),

                CheckboxList::make('allowed_genders')
                    ->label('Разрешить просмотр полу')
                    ->options([
                        'male' => 'Мужчинам',
                        'female' => 'Женщинам',
                    ])
                    ->visible(fn (callable $get) => ! $get('is_public'))
                    ->required(fn (callable $get) => ! $get('is_public')),
            ]);
    }
}
