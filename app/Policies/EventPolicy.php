<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Auth\User as AuthUser;

class EventPolicy
{
    use HandlesAuthorization;

    /**
     * Доступ в админку (Filament Shield)
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['super_admin', 'redactorEvents']);
    }

    /**
     * Просмотр конкретного события.
     * Здесь объединяем: супер-админ/редактор видит всё, а обычный пользователь — по правилам приватности.
     */
    public function view(?AuthUser $authUser, Event $event): Response
    {
        // 1. Супер-админ или редактор событий видит всё (для админки)
        if ($authUser && ($authUser->hasRole('super_admin') || $authUser->hasRole('redactorEvents'))) {
            return Response::allow();
        }

        // 2. Если событие публичное — доступно всем
        if ($event->is_public) {
            return Response::allow();
        }

        // 3. Если не авторизован — запрет
        if (! $authUser) {
            return Response::deny('Событие доступно только авторизованным пользователям.');
        }

        // 4. Проверка ролей (для приватных событий на фронтенде)
        $allowedRoles = $event->allowed_roles ?? [];
        if (! empty($allowedRoles)) {
            $userRoles = $authUser->getRoleNames()->toArray();
            if (empty(array_intersect($userRoles, $allowedRoles))) {
                return Response::deny('У вас нет роли для просмотра этого события.');
            }
        }

        // 5. Проверка пола
        $allowedGenders = $event->allowed_genders ?? [];
        if (! empty($allowedGenders) && ! in_array($authUser->gender, $allowedGenders, true)) {
            return Response::deny('Просмотр запрещён для вашего пола.');
        }

        return Response::allow();
    }

    // --- Методы для админки (Shield) ---

    public function create(User $user): bool
    {
        return $user->hasRole(['super_admin', 'redactorEvents']);
    }

    public function update(User $user, Event $event): bool
    {
        return $user->hasRole(['super_admin', 'redactorEvents']);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->hasRole('super_admin');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Event');
    }

    public function restore(AuthUser $authUser, Event $event): bool
    {
        return $authUser->can('Restore:Event');
    }

    public function forceDelete(AuthUser $authUser, Event $event): bool
    {
        return $authUser->can('ForceDelete:Event');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Event');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Event');
    }

    public function replicate(AuthUser $authUser, Event $event): bool
    {
        return $authUser->can('Replicate:Event');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Event');
    }

    /**
     * Запись на событие (кнопка "Я буду")
     */
    public function attend(AuthUser $authUser, Event $event): bool
    {
        return $authUser->hasRole('user') || $authUser->hasRole('super_admin');
    }
}
