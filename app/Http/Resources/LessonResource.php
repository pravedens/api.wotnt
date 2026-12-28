<?php

namespace App\Http\Resources;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseLesson;
use App\Models\CourseTopic;
use App\Models\LessonProgress;
use App\Models\User;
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
                $progress = LessonProgress::where('course_enrollment_id', $enrollment->id)
                    ->where('course_lesson_id', $this->id)
                    ->first();

                $isCompleted = $progress?->status === 'completed';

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
                function () use ($user) {
                    $canView = self::canViewVideo($this->resource, $user);

                    return [
                        'platform' => $this->video_platform,
                        'url' => $canView ? $this->video_url : null,
                        'can_view' => $canView,
                        'message' => $canView ? null : 'Видео доступно только определённым пользователям.',
                    ];
                }
            ),
            'test' => TestResource::make($this->whenLoaded('test')),
            'next_lesson_id' => $this->nextLessonId($this->resource),
        ];
    }

    protected static function canViewVideo(CourseLesson $lesson, ?User $user): bool
    {
        // Публичное — видят все
        if ($lesson->video_public) {
            return true;
        }

        if (! $user) {
            return false;
        }

        // Преподаватель этого урока / админ — доступ всегда
        if (self::isLessonTeacherOrAdmin($lesson, $user)) {
            return true;
        }

        // Проверка ролей
        $allowedRoles = $lesson->video_allowed_roles ?? [];
        if ($allowedRoles && ! $user->hasAnyRole($allowedRoles)) {
            return false;
        }

        // Проверка пола
        $allowedGenders = $lesson->video_allowed_genders ?? [];
        if ($allowedGenders && (! $user->gender || ! in_array($user->gender, $allowedGenders, true))) {
            return false;
        }

        return true;
    }

    protected static function isLessonTeacherOrAdmin(CourseLesson $lesson, User $user): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (! $user->hasAnyRole(['teacher', 'redactorCourse'])) {
            return false;
        }

        // Привязан к этому уроку
        if ($lesson->teachers()->where('users.id', $user->id)->exists()) {
            return true;
        }

        // Или ведёт курс этого урока (created_by / любой урок курса)
        $courseId = $lesson->topic?->course_id;
        if (! $courseId) {
            return false;
        }

        return Course::whereKey($courseId)
            ->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('topics.lessons.teachers', fn ($t) => $t->where('users.id', $user->id));
            })
            ->exists();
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

    protected function nextLessonId(CourseLesson $lesson): ?int
    {
        $courseId = $lesson->topic?->course_id;
        if (! $courseId) {
            return null;
        }

        $all = CourseTopic::where('course_id', $courseId)
            ->with(['lessons' => fn ($q) => $q->orderBy('position')])
            ->orderBy('position')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->values();

        $index = $all->search(fn ($l) => $l->id === $lesson->id);
        if ($index === false || $index + 1 >= $all->count()) {
            return null;
        }

        return $all[$index + 1]->id;
    }
}
