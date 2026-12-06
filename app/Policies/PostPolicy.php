<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Post;
use Illuminate\Auth\Access\HandlesAuthorization;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'redactorPost']);
    }

    public function view(User $user, Post $post): Response
    {
        return $this->viewVideo($user, $post);
    }

    public function viewVideo(?User $user, Post $post): Response
    {
        // 1. Супер-админ видит всё
        if ($user && $user->hasRole('super_admin')) {
            return Response::allow();
        }

        if ($post->video_public) {
            return Response::allow();
        }

        if (! $user) {
            return Response::deny('Видео доступно только авторизованным пользователям.');
        }

        // Проверка ролей (Spatie)
        $allowedRoles = $post->video_allowed_roles ?? [];
        if (! empty($allowedRoles)) {
            $userRoles = $user->getRoleNames()->toArray();
            if (empty(array_intersect($userRoles, $allowedRoles))) {
                return Response::deny('У вас нет роли, которая может смотреть это видео.');
            }
        }

        // Проверка пола
        $allowedGenders = $post->video_allowed_genders ?? [];
        if (! empty($allowedGenders) && ! in_array($user->gender, $allowedGenders, true)) {
            return Response::deny('Просмотр этого видео разрешён только определённому полу.');
        }

        return Response::allow();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'redactorPost']);
    }

    public function update(User $user, Post $post): bool
    {
        return $user->hasRole(['super_admin', 'redactorPost']);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->hasRole('super_admin'); // Удалять может только супер-админ
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Post');
    }

    public function restore(AuthUser $authUser, Post $post): bool
    {
        return $authUser->can('Restore:Post');
    }

    public function forceDelete(AuthUser $authUser, Post $post): bool
    {
        return $authUser->can('ForceDelete:Post');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Post');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Post');
    }

    public function replicate(AuthUser $authUser, Post $post): bool
    {
        return $authUser->can('Replicate:Post');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Post');
    }

}
