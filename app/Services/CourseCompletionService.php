<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\LessonProgress;
use App\Notifications\CourseCompleted;
use Illuminate\Support\Str;

class CourseCompletionService
{
    /**
     * Если все уроки курса пройдены — завершает курс, создаёт сертификат
     * и уведомляет ученика. Возвращает Certificate (или null, если курс ещё не завершён).
     */
    public function maybeComplete(LessonProgress $progress): ?Certificate
    {
        $enrollment = $progress->enrollment;
        if (! $enrollment) {
            return null;
        }

        $course = $enrollment->course;
        if (! $course) {
            return null;
        }

        $totalLessons = $course->topics()->withCount('lessons')->get()->sum('lessons_count');
        $completed = LessonProgress::where('course_enrollment_id', $enrollment->id)
            ->where('status', 'completed')
            ->count();

        if ($totalLessons === 0 || $completed < $totalLessons) {
            return null;
        }

        $alreadyCompleted = $enrollment->status === 'completed';

        if (! $alreadyCompleted) {
            $enrollment->update(['status' => 'completed']);
        }

        $certificate = Certificate::firstOrCreate(
            [
                'course_id' => $enrollment->course_id,
                'user_id' => $enrollment->user_id,
            ],
            [
                'certificate_uuid' => (string) Str::uuid(),
                'issued_at' => now(),
            ]
        );

        if (! $certificate->pdf_path) {
            app(CertificateService::class)->generate($certificate);
        }

        if (! $alreadyCompleted) {
            $enrollment->user->notify(new CourseCompleted($certificate));
        }

        return $certificate->fresh();
    }
}
