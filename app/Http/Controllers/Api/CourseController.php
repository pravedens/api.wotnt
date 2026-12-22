<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Notifications\CourseEnrollmentRequested;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    /**
     * Публичный список опубликованных курсов.
     */
    public function index(): AnonymousResourceCollection
    {
        $courses = Course::query()
            ->where('status', 'published')
            ->withCount('topics')
            ->orderByDesc('created_at')
            ->get();

        return CourseResource::collection($courses);
    }

    /**
     * Публичная страница курса.
     */
    public function show(Course $course): CourseResource
    {
        if (! $course->isPublished()) {
            abort(404, 'Курс не найден.');
        }

        $course->load(['topics.lessons.teachers', 'topics.lessons.test']);

        return new CourseResource($course);
    }

    /**
     * «Хочу учиться» — создать заявку.
     */
    public function enroll(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();

        if (! $course->isPublished()) {
            abort(404);
        }

        $existing = CourseEnrollment::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            // Отклонена: можно подать заново только через 24 часа
            if ($existing->status === 'rejected') {
                if ($existing->reviewed_at && $existing->reviewed_at->lt(now()->subDay())) {
                    // Прошло > 24 часов — сбрасываем в pending (без уведомления учителя)
                    $existing->update([
                        'status' => 'pending',
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                    ]);

                    return response()->json([
                        'status' => 'pending',
                        'message' => 'Заявка отправлена повторно.',
                    ]);
                }

                // Прошло < 24 часов — сообщаем, сколько осталось
                $hoursLeft = (int) ceil(now()->diffInHours($existing->reviewed_at->copy()->addDay(), false));

                return response()->json([
                    'status' => 'rejected',
                    'message' => "Заявка отклонена. Повторно подать можно через {$hoursLeft} ч. или свяжитесь с преподавателем.",
                ]);
            }

            return response()->json([
                'status' => $existing->status,
                'message' => match ($existing->status) {
                    'approved' => 'Курс уже назначен вам.',
                    'completed' => 'Курс уже завершён.',
                    'pending' => 'Ваша заявка уже на рассмотрении.',
                    default => 'Заявка уже существует.',
                },
            ]);
        }

        // Создаём новую заявку
        $enrollment = CourseEnrollment::create([
            'course_id' => $course->id,
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $teachers = $this->courseTeachers($course);
        foreach ($teachers as $teacher) {
            $teacher->notify(new CourseEnrollmentRequested($enrollment));
        }

        return response()->json([
            'status' => 'pending',
            'message' => 'Заявка отправлена преподавателю.',
        ]);
    }

    /**
     * «Мои курсы» — личный кабинет.
     */
    public function my(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $enrollments = CourseEnrollment::where('user_id', $user->id)
            ->whereIn('status', ['approved', 'completed'])
            ->with(['course.topics.lessons'])
            ->get();

        return CourseResource::collection(
            $enrollments->pluck('course')
        );
    }

    /**
     * Список преподавателей курса (уникальные по всем урокам).
     */
    protected function courseTeachers(Course $course)
    {
        return $course->topics()
            ->with('lessons.teachers')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->pluck('teachers')
            ->flatten()
            ->unique('id');
    }
}
