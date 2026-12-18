<?php

namespace App\Filament\Resources\CourseLessons\Pages;

use App\Filament\Resources\CourseLessons\CourseLessonResource;
use App\Models\LessonProgress;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourseLesson extends EditRecord
{
    protected static string $resource = CourseLessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $lesson = $this->record;

        if (! $lesson->has_test && $lesson->test) {
            $lesson->test->delete();
        }

        if (! $lesson->has_essay) {
            LessonProgress::where('course_lesson_id', $lesson->id)
                ->whereNotNull('essay_text')
                ->update([
                    'essay_text' => null,
                    'teacher_feedback' => null,
                    'submitted_at' => null,
                    'checked_at' => null,
                    'status' => 'pending',
                ]);
        }
    }

    protected function saveScriptures(): void
    {
        $lesson = $this->record;

        $raw = $this->form->getRawState();
        $data = array_values($raw['scriptures'] ?? []);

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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['scriptures'] = $this->record->scriptures->map(fn ($s) => [
            'bible_book_id' => $s->book_id,
            'bible_book_name' => $s->book_name,
            'bible_chapter_id' => $s->chapter_id,
            'bible_verse_id' => $s->verse_id,
            'bible_verse_to_id' => $s->verse_to_id,
            'bible_reference' => $s->reference,
            'bible_text' => $s->text,
        ])->toArray();

        return $data;
    }
}
