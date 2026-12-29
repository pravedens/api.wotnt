<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseLesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Notifications\EssayChecked;
use App\Notifications\EssaySubmitted;
use App\Services\CourseCompletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonProgressController extends Controller
{
    /**
     * Получить урок.
     */
    public function show(Request $request, CourseLesson $lesson): LessonResource
    {
        $user = $request->user();
        $enrollment = $this->getEnrollmentOrFail($user->id, $lesson);

        if ($enrollment) {
            $this->assertLessonOpen($enrollment, $lesson);
        }

        $lesson->load(['scriptures', 'teachers', 'test.questions.answers']);

        return new LessonResource($lesson);
    }

    /**
     * Отправить эссе (только ученик с enrollment).
     */
    public function submitEssay(Request $request, CourseLesson $lesson): JsonResponse
    {
        $user = $request->user();
        $enrollment = $this->getEnrollmentOrFail($user->id, $lesson);

        if (! $enrollment) {
            return response()->json(['error' => 'Преподаватель не может отправлять эссе.'], 403);
        }

        $this->assertLessonOpen($enrollment, $lesson);

        $validated = $request->validate([
            'essay_text' => ['required', 'string', 'min:10'],
        ]);

        $progress = LessonProgress::firstOrCreate(
            [
                'course_enrollment_id' => $enrollment->id,
                'course_lesson_id' => $lesson->id,
            ],
            ['status' => 'in_progress'],
        );

        $progress->update([
            'essay_text' => $validated['essay_text'],
            'status' => 'essay_pending',
            'submitted_at' => now(),
        ]);

        foreach ($lesson->teachers as $teacher) {
            $teacher->notify(new EssaySubmitted($progress));
        }

        return response()->json(['status' => 'essay_pending']);
    }

    /**
     * Пройти тест (только ученик с enrollment).
     */
    public function submitTest(Request $request, CourseLesson $lesson): JsonResponse
    {
        $user = $request->user();
        $enrollment = $this->getEnrollmentOrFail($user->id, $lesson);

        if (! $enrollment) {
            return response()->json(['error' => 'Преподаватель не может проходить тест.'], 403);
        }

        $this->assertLessonOpen($enrollment, $lesson);

        $test = $lesson->test;
        if (! $test) {
            return response()->json(['error' => 'В уроке нет теста.'], 422);
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $correct = 0;
        $total = $test->questions()->count();

        foreach ($test->questions as $question) {
            $given = $validated['answers'][$question->id] ?? null;
            $correctAnswers = $question->answers()->where('is_correct', true)->pluck('id')->toArray();

            if (is_array($given)) {
                sort($given);
                sort($correctAnswers);
                if ($given == $correctAnswers) {
                    $correct++;
                }
            } else {
                if (in_array($given, $correctAnswers, true)) {
                    $correct++;
                }
            }
        }

        $score = $total > 0 ? (int) round($correct / $total * 100) : 0;
        $passed = $score >= $test->pass_score;

        $progress = LessonProgress::firstOrCreate(
            [
                'course_enrollment_id' => $enrollment->id,
                'course_lesson_id' => $lesson->id,
            ],
            ['status' => 'in_progress'],
        );

        $status = $passed && ! $lesson->has_essay ? 'completed' : 'in_progress';

        $progress->update([
            'test_answers' => $validated['answers'],
            'test_score' => $score,
            'test_passed' => $passed,
            'status' => $status,
            'completed_at' => $status === 'completed' ? now() : $progress->completed_at,
        ]);

        $certificate = null;
        if ($status === 'completed') {
            $certificate = $this->maybeCompleteCourse($progress);
        }

        return response()->json([
            'score' => $score,
            'passed' => $passed,
            'status' => $progress->status,
            'course_completed' => $certificate !== null,
            'certificate_uuid' => $certificate?->certificate_uuid,
        ]);
    }

    /**
     * Учитель проверяет эссе.
     */
    public function reviewEssay(Request $request, LessonProgress $progress): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole('super_admin') && ! $progress->lesson->teachers()->where('users.id', $user->id)->exists()) {
            abort(403, 'Только преподаватель урока может проверить эссе.');
        }

        $validated = $request->validate([
            'teacher_feedback' => ['required', 'string'],
            'status' => ['required', 'in:completed,rejected'],
        ]);

        $progress->update([
            'teacher_feedback' => $validated['teacher_feedback'],
            'status' => $validated['status'],
            'checked_at' => now(),
            'completed_at' => $validated['status'] === 'completed' ? now() : $progress->completed_at,
        ]);

        $progress->enrollment->user->notify(new EssayChecked($progress));

        $certificate = null;
        if ($validated['status'] === 'completed') {
            $certificate = $this->maybeCompleteCourse($progress);
        }

        return response()->json([
            'status' => $progress->status,
            'course_completed' => $certificate !== null,
            'certificate_uuid' => $certificate?->certificate_uuid,
        ]);
    }

    /**
     * Завершить урок (только для уроков без теста и без эссе; только ученик).
     */
    public function complete(Request $request, CourseLesson $lesson): JsonResponse
    {
        $user = $request->user();
        $enrollment = $this->getEnrollmentOrFail($user->id, $lesson);

        if (! $enrollment) {
            return response()->json(['error' => 'Преподаватель не может завершать урок.'], 403);
        }

        $this->assertLessonOpen($enrollment, $lesson);

        if ($lesson->has_test || $lesson->has_essay) {
            return response()->json([
                'error' => 'Урок требует прохождения теста или отправки эссе.',
            ], 422);
        }

        $progress = LessonProgress::firstOrCreate(
            [
                'course_enrollment_id' => $enrollment->id,
                'course_lesson_id' => $lesson->id,
            ],
            ['status' => 'in_progress'],
        );

        $progress->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $certificate = $this->maybeCompleteCourse($progress);

        return response()->json([
            'status' => 'completed',
            'course_completed' => $certificate !== null,
            'certificate_uuid' => $certificate?->certificate_uuid,
        ]);
    }

    /**
     * Завершить курс, если все уроки пройдены.
     * Возвращает сертификат, если курс завершён (или уже был завершён).
     */
    protected function maybeCompleteCourse(LessonProgress $progress): ?Certificate
    {
        return app(CourseCompletionService::class)->maybeComplete($progress);
    }

    protected function getEnrollmentOrFail(int $userId, CourseLesson $lesson): ?CourseEnrollment
    {
        $courseId = $lesson->topic->course_id;
        $user = User::find($userId);

        if ($user && $this->canManageCourse($user, $courseId)) {
            return null;
        }

        $enrollment = CourseEnrollment::where('course_id', $courseId)
            ->where('user_id', $userId)
            ->whereIn('status', ['approved', 'completed'])
            ->first();

        if (! $enrollment) {
            abort(403, 'Курс не назначен вам.');
        }

        return $enrollment;
    }

    protected function canManageCourse(User $user, int $courseId): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (! $user->hasAnyRole(['teacher', 'redactorCourse'])) {
            return false;
        }

        return Course::whereKey($courseId)
            ->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('topics.lessons.teachers', fn ($t) => $t->where('users.id', $user->id));
            })
            ->exists();
    }

    protected function assertLessonOpen(CourseEnrollment $enrollment, CourseLesson $lesson): void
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
            return;
        }

        for ($i = 0; $i < $index; $i++) {
            $prev = $allLessons[$i];
            $done = LessonProgress::where('course_enrollment_id', $enrollment->id)
                ->where('course_lesson_id', $prev->id)
                ->where('status', 'completed')
                ->exists();

            if (! $done) {
                abort(403, 'Сначала пройдите предыдущие уроки.');
            }
        }
    }
}
