<?php

namespace App\Http\Resources;

use App\Models\CourseEnrollment;
use App\Models\CourseLesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isCompleted = false;
        $isAvailable = false;

        if ($user) {
            $courseId = $this->topic?->course_id;
            $enrollment = CourseEnrollment::where('course_id', $courseId)
                ->where('user_id', $user->id)
                ->whereIn('status', ['approved', 'completed'])
                ->first();

            if ($enrollment) {
                // Прогресс по этому уроку
                $progress = LessonProgress::where('course_enrollment_id', $enrollment->id)
                    ->where('course_lesson_id', $this->id)
                    ->first();

                $isCompleted = $progress?->status === 'completed';

                // Доступность: первый урок открыт, остальные — если все предыдущие completed
                $isAvailable = $this->isLessonAvailable($enrollment, $this->resource);
            }
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'position' => $this->position,
            'has_test' => $this->has_test,
            'has_essay' => $this->has_essay,
            'is_completed' => $isCompleted,
            'is_available' => $isAvailable,
            'teachers' => UserResource::collection($this->whenLoaded('teachers')),
            'hook' => $this->when($request->routeIs('lessons.show'), $this->hook),
            'content' => $this->when($request->routeIs('lessons.show'), $this->content),
            'practice' => $this->when($request->routeIs('lessons.show'), $this->practice),
            'scriptures' => LessonScriptureResource::collection($this->whenLoaded('scriptures')),
            'video' => $this->when(
                $this->video_platform || $this->video_url,
                fn () => [
                    'platform' => $this->video_platform,
                    'url' => $this->video_url,
                ]
            ),
            'test' => TestResource::make($this->whenLoaded('test')),
        ];
    }

    protected function isLessonAvailable(CourseEnrollment $enrollment, CourseLesson $lesson): bool
    {
        $allLessons = $enrollment->course->topics()
            ->with('lessons')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->sortBy(fn ($l) => [$l->topic->position, $l->position])
            ->values();

        $index = $allLessons->search(fn ($l) => $l->id === $lesson->id);

        if ($index === 0 || $index === false) {
            return true;
        }

        for ($i = 0; $i < $index; $i++) {
            $prev = $allLessons[$i];
            $done = LessonProgress::where('course_enrollment_id', $enrollment->id)
                ->where('course_lesson_id', $prev->id)
                ->where('status', 'completed')
                ->exists();

            if (! $done) {
                return false;
            }
        }

        return true;
    }
}
