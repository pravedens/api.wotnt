<?php

namespace App\Filament\Resources\EssayReviews\Pages;

use App\Filament\Resources\EssayReviews\EssayReviewResource;
use App\Services\CourseCompletionService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditEssayReview extends EditRecord
{
    protected static string $resource = EssayReviewResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update([
            'teacher_feedback' => $data['teacher_feedback'],
            'status' => $data['status'],
            'checked_at' => now(),
            'completed_at' => $data['status'] === 'completed' ? now() : $record->completed_at,
        ]);

        $record->enrollment?->user?->notify(new \App\Notifications\EssayChecked($record));

        if ($data['status'] === 'completed') {
            app(CourseCompletionService::class)->maybeComplete($record);
        }

        return $record;
    }
}
