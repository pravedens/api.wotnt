<?php

namespace App\Filament\Resources\CourseLessons\Schemas;

use App\Filament\Forms\Components\BibleVerseSelector;
use App\Filament\Forms\Components\VideoSelector;
use App\Models\CourseTopic;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CourseLessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('course_topic_id')
                ->label('Тема')
                ->options(
                    CourseTopic::with('course')->get()->mapWithKeys(fn ($t) => [
                        $t->id => "{$t->course->title} → {$t->title}",
                    ])
                )
                ->searchable()
                ->required(),

            TextInput::make('title')
                ->label('Название урока')
                ->required()
                ->maxLength(255),

            TextInput::make('position')
                ->label('Порядковый номер')
                ->numeric()
                ->default(0),

            // 1. Призыв / вопрос / ситуация
            Textarea::make('hook')
                ->label('1. Призыв, вопрос или ситуация из жизни')
                ->rows(3)
                ->columnSpanFull(),

            // 2. Писания (Repeater с компонентом)
            Repeater::make('scriptures')
                ->label('2. Писания')
                ->schema([
                    ...BibleVerseSelector::make(
                        prefix: 'bible',
                        withRange: true,
                    ),
                ])
                ->addActionLabel('Добавить писание')
                ->reorderable()
                ->collapsible()
                ->columnSpanFull(),

            // 3. Основной контент
            RichEditor::make('content')
                ->label('3. Основной контент')
                ->columnSpanFull()
                ->toolbarButtons([
                    'bold', 'italic', 'underline',
                    'h2', 'h3',
                    'bulletList', 'orderedList', 'blockquote',
                    'link', 'undo', 'redo',
                ]),

            // 4. Видео
            ...VideoSelector::make('video'),

            // 5. Практика
            Textarea::make('practice')
                ->label('5. Практика на неделю')
                ->rows(3)
                ->columnSpanFull(),

            // 6. Тест / эссе
            Toggle::make('has_test')
                ->label('В уроке есть тест')
                ->live(),

            Toggle::make('has_essay')
                ->label('В уроке есть эссе')
                ->live(),

            Select::make('teachers')
                ->label('Преподаватели урока')
                ->relationship(
                    name: 'teachers',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn ($query) => $query->whereHas('roles', fn ($q) => $q->whereIn('name', [
                        'Teacher', 'teacher',
                        'redactorCourse', 'RedactorCourse',
                        'Super Admin', 'super_admin',
                    ]))
                )
                ->multiple()
                ->searchable()
                ->preload()
                ->required(),
        ]);
    }
}
