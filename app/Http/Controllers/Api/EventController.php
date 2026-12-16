<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $start = $request->query('start');
        $end = $request->query('end');

        $query = Event::query();

        if ($start && $end) {
            // Учитываем многодневные события
            $query->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start, $end])
                    ->orWhereBetween('end_time', [$start, $end])
                    ->orWhere(function ($inner) use ($start, $end) {
                        $inner->where('start_time', '<=', $start)
                            ->where('end_time', '>=', $end);
                    });
            });
        }

        $query = $this->filterVisibleEvents($query, $user);

        return EventResource::collection($query->orderBy('start_time')->get());
    }

    public function show(Request $request, Event $event): EventResource
    {
        $user = $request->user();
        $isAdminOrRedactor = $user && (
            $user->hasRole('super_admin') ||
            $user->hasRole('redactorEvents')
        );

        // Если событие прошедшее, и это не админ/редактор — запрещаем
        if ($event->isPast() && ! $isAdminOrRedactor) {
            abort(403, 'Это событие уже прошло, и вы не можете его просмотреть.');
        }

        // Если событие отменено, и это не админ/редактор — запрещаем
        if ($event->status === 'cancelled' && ! $isAdminOrRedactor) {
            abort(403, 'Это событие было отменено.');
        }

        if (Gate::denies('view', $event)) {
            abort(403, 'У вас нет прав на просмотр этого события.');
        }

        return new EventResource($event);
    }

    public function attend(Request $request, Event $event): JsonResponse
    {
        $user = $request->user();

        if (Gate::denies('attend', $event)) {
            return response()->json(['message' => 'Только участники могут записываться.'], 403);
        }

        // Нельзя записаться на отменённое событие
        if ($event->status === 'cancelled') {
            return response()->json(['message' => 'Это событие отменено.'], 403);
        }

        $event->attendees()->syncWithoutDetaching([$user->id]);

        return response()->json([
            'attending' => true,
            'count' => $event->attendees()->count(),
        ]);
    }

    private function filterVisibleEvents(Builder $query, ?User $user): Builder
    {
        // 1. Проверяем, является ли пользователь админом или редактором событий
        $isAdminOrRedactor = $user && (
            $user->hasRole('super_admin') ||
            $user->hasRole('redactorEvents')
        );

        // 2. Если это админ/редактор — он видит ВСЁ (и прошедшие, и приватные, и отменённые)
        if ($isAdminOrRedactor) {
            return $query;
        }

        // 3. Скрываем отменённые события от всех остальных
        $query->where('status', 'active');

        // 4. Для всех остальных (гостей и обычных пользователей) скрываем прошедшие события
        $query->where(function ($q) {
            $q->where('end_time', '>=', now())
                ->orWhere(function ($sub) {
                    $sub->whereNull('end_time')
                        ->where('start_time', '>=', now());
                });
        });

        // 5. Применяем фильтр приватности
        return $query->where(function ($q) use ($user) {
            // Публичные события
            $q->where('is_public', true);

            // Приватные события (только для авторизованных)
            if ($user) {
                $userRoles = $user->getRoleNames()->toArray();

                $q->orWhere(function ($sub) use ($user, $userRoles) {
                    $sub->where('is_public', false);

                    // Проверка ролей через JSON_OVERLAPS
                    $sub->where(function ($roleQ) use ($userRoles) {
                        $roleQ->whereNull('allowed_roles');
                        if (! empty($userRoles)) {
                            $roleQ->orWhereJsonOverlaps('allowed_roles', $userRoles);
                        }
                    });

                    // Проверка пола
                    $sub->where(function ($genderQ) use ($user) {
                        $genderQ->whereNull('allowed_genders')
                            ->orWhereJsonContains('allowed_genders', $user->gender);
                    });
                });
            }
        });
    }

    public function upcoming(Request $request): AnonymousResourceCollection
    {
        $limit = (int) $request->input('limit', 10);
        $limit = max(1, min($limit, 30));

        $now = now();

        $events = Event::query()
            ->where('is_public', true)
            ->where('status', 'active')
            // событие ещё не закончилось
            ->where(function ($q) use ($now) {
                $q->where('end_time', '>=', $now)
                    ->orWhere(function ($sub) use ($now) {
                        $sub->whereNull('end_time')
                            ->where('start_time', '>=', $now);
                    });
            })
            ->orderBy('start_time')
            ->limit($limit)
            ->get();

        return EventResource::collection($events);
    }
}
