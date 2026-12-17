<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CourseLesson;
use App\Models\User;

class CourseLessonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function view(User $user, CourseLesson $lesson): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $lesson->topic?->course?->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function update(User $user, CourseLesson $lesson): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $lesson->topic?->course?->created_by === $user->id;
    }

    public function delete(User $user, CourseLesson $lesson): bool
    {
        return $this->update($user, $lesson);
    }
}
