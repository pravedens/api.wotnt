<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LessonProgress;
use App\Models\User;

class LessonProgressPolicy
{
    public function view(User $user, LessonProgress $progress): bool
    {
        // Ученик видит свой прогресс
        if ($progress->enrollment?->user_id === $user->id) {
            return true;
        }

        // Учитель (преподаватель урока) может видеть прогресс ученика
        if ($user->hasAnyRole(['super_admin', 'teacher', 'redactorCourse'])) {
            return true;
        }

        return false;
    }

    public function update(User $user, LessonProgress $progress): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Учитель может обновлять (проверять эссе)
        if ($user->hasAnyRole(['teacher', 'redactorCourse'])) {
            $isTeacherOfLesson = $progress->lesson->teachers()
                ->where('users.id', $user->id)->exists();
            return $isTeacherOfLesson;
        }

        // Ученик может обновлять только свой и только если не ждёт проверки
        return $progress->enrollment?->user_id === $user->id
            && $progress->status !== 'essay_pending';
    }
}
