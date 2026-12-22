<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function view(User $user, Course $course): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Учитель/редактор курсов видит только свои
        return $course->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function update(User $user, Course $course): bool
    {
        if ($user->hasAnyRole(['super_admin', 'Super Admin'])) {
            return true;
        }

        if ($user->hasRole('teacher')) {
            return $course->topics()
                ->whereHas('lessons.teachers', fn ($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        return $course->created_by === $user->id;
    }

    public function delete(User $user, Course $course): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $course->created_by === $user->id;
    }

    public function publish(User $user, Course $course): Response
    {
        if ($user->hasRole('super_admin')) {
            return Response::allow();
        }

        if ($course->created_by !== $user->id) {
            return Response::deny('Вы можете публиковать только свои курсы.');
        }

        return Response::allow();
    }
}
