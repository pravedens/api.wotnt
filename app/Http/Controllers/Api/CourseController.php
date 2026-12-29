<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use App\Notifications\CourseEnrollmentRequested;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    /**
     * Список курсов.
     * - Админ/преподаватель видит свои (и все опубликованные).
     * - Обычный пользователь — только опубликованные.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Course::query()
            ->withCount('topics')
            ->orderByDesc('created_at');

        if ($user && $this->isStaff($user)) {
            if (! $user->hasRole('super_admin')) {
                $query->where(function ($q) use ($user) {
                    $q->where('status', 'published')
                        ->orWhere('created_by', $user->id)
                        ->orWhereHas('topics.lessons.teachers', fn ($t) => $t->where('users.id', $user->id));
                });
            }
        } else {
            $query->where('status', 'published');
        }

        return CourseResource::collection($query->get());
    }

    /**
     * Страница курса.
     */
    public function show(Request $request, Course $course): CourseResource
    {
        $user = $request->user();

        $canManage = $user && $this->canManageCourse($user, $course);

        if (! $course->isPublished() && ! $canManage) {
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

        // Преподаватель/админ может зайти без заявки
        if ($this->canManageCourse($user, $course)) {
            return response()->json([
                'status' => 'approved',
                'message' => 'Вы преподаватель этого курса — доступ открыт без заявки.',
            ]);
        }

        if (! $user->hasExtendedProfile()) {
            return response()->json([
                'message' => 'Заполните все обязательные поля анкеты (включая фото), чтобы подать заявку.',
            ], 422);
        }

        $existing = CourseEnrollment::where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            if ($existing->status === 'rejected') {
                if ($existing->reviewed_at && $existing->reviewed_at->lt(now()->subDay())) {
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
     * Ученик — курсы с enrollment approved/completed.
     * Преподаватель/админ — плюс курсы, которые он ведёт.
     */
    public function my(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $enrollments = CourseEnrollment::where('user_id', $user->id)
            ->whereIn('status', ['approved', 'completed'])
            ->with(['course.topics.lessons'])
            ->get();

        $courses = $enrollments->pluck('course')->filter()->unique('id');

        if ($this->isStaff($user)) {
            $managed = Course::query()
                ->where(function ($q) use ($user) {
                    $q->where('created_by', $user->id)
                        ->orWhereHas('topics.lessons.teachers', fn ($t) => $t->where('users.id', $user->id));
                })
                ->with(['topics.lessons'])
                ->get();

            if ($user->hasRole('super_admin')) {
                $managed = Course::with(['topics.lessons'])->get();
            }

            $courses = $courses->merge($managed)->unique('id')->values();
        }

        return CourseResource::collection($courses);
    }

    protected function isStaff(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'teacher', 'redactorCourse']);
    }

    protected function canManageCourse(User $user, Course $course): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (! $user->hasAnyRole(['teacher', 'redactorCourse'])) {
            return false;
        }

        if ($course->created_by === $user->id) {
            return true;
        }

        return $course->topics()
            ->whereHas('lessons.teachers', fn ($q) => $q->where('users.id', $user->id))
            ->exists();
    }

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
