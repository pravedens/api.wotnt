<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Event $event): Response
    {
        if ($user && $user->hasRole('super_admin')) {
            return Response::allow();
        }

        if ($event->is_public) {
            return Response::allow();
        }

        if (! $user) {
            return Response::deny('Событие доступно только авторизованным пользователям.');
        }

        $allowedRoles = $event->allowed_roles ?? [];
        if (! empty($allowedRoles)) {
            $userRoles = $user->getRoleNames()->toArray();
            if (empty(array_intersect($userRoles, $allowedRoles))) {
                return Response::deny('У вас нет роли для просмотра этого события.');
            }
        }

        $allowedGenders = $event->allowed_genders ?? [];
        if (! empty($allowedGenders) && ! in_array($user->gender, $allowedGenders, true)) {
            return Response::deny('Просмотр запрещён для вашего пола.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Event $event): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Event $event): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Event $event): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Event $event): bool
    {
        return false;
    }

    public function attend(User $user, Event $event): bool
    {
        return $user->hasRole('user') || $user->hasRole('super_admin');
    }
}
