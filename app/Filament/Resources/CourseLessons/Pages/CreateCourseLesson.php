<?php

namespace App\Filament\Resources\CourseLessons\Pages;

use App\Filament\Resources\CourseLessons\CourseLessonResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseLesson extends CreateRecord
{
    protected static string $resource = CourseLessonResource::class;

    protected function afterCreate(): void
    {
        $this->saveScriptures();
    }

    protected function saveScriptures(): void
    {
        $lesson = $this->record;

        $raw = $this->form->getRawState();
        $data = array_values($raw['scriptures'] ?? []); // <-- сбрасываем ключи

        $lesson->scriptures()->delete();

        foreach ($data as $index => $item) {
            if (empty($item['bible_book_id'])) {
                continue;
            }

            $lesson->scriptures()->create([
                'book_id' => $item['bible_book_id'],
                'book_name' => $item['bible_book_name'] ?? '',
                'chapter_id' => $item['bible_chapter_id'] ?? null,
                'verse_id' => $item['bible_verse_id'] ?? null,
                'verse_to_id' => $item['bible_verse_to_id'] ?? null,
                'reference' => $item['bible_reference'] ?? null,
                'text' => $item['bible_text'] ?? null,
                'position' => $index,
            ]);
        }
    }
}
