<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CourseTopic;
use App\Models\User;

class CourseTopicPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function view(User $user, CourseTopic $topic): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $topic->course?->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'redactorCourse', 'teacher']);
    }

    public function update(User $user, CourseTopic $topic): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $topic->course?->created_by === $user->id;
    }

    public function delete(User $user, CourseTopic $topic): bool
    {
        return $this->update($user, $topic);
    }
}
