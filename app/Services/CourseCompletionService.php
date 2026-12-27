<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\LessonProgress;
use App\Notifications\CourseCompleted;

class CourseCompletionService
{
    public function maybeComplete(LessonProgress $progress): void
    {
        $enrollment = $progress->enrollment;
        if (! $enrollment) return;

        $course = $enrollment->course;
        if (! $course) return;

        $totalLessons = $course->topics()->withCount('lessons')->get()->sum('lessons_count');
        $completed = LessonProgress::where('course_enrollment_id', $enrollment->id)
            ->where('status', 'completed')
            ->count();

        if ($totalLessons > 0 && $completed === $totalLessons) {
            $enrollment->update(['status' => 'completed']);

            $certificate = Certificate::firstOrCreate([
                'course_id' => $enrollment->course_id,
                'user_id' => $enrollment->user_id,
            ]);

            app(CertificateService::class)->generate($certificate);

            $enrollment->user->notify(new CourseCompleted($certificate));
        }
    }
}
