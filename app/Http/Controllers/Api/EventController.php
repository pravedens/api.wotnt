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

        $event->attendees()->syncWithoutDetaching([$user->id]);

        return response()->json([
            'attending' => true,
            'count' => $event->attendees()->count(),
        ]);
    }

    private function filterVisibleEvents(Builder $query, ?User $user): Builder
    {
        if ($user && $user->hasRole('super_admin')) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('is_public', true);

            if ($user) {
                $userRoles = $user->getRoleNames()->toArray();

                $q->orWhere(function ($sub) use ($user, $userRoles) {
                    $sub->where('is_public', false);

                    $sub->where(function ($roleQ) use ($userRoles) {
                        $roleQ->whereNull('allowed_roles');
                        if (! empty($userRoles)) {
                            $roleQ->orWhereJsonOverlaps('allowed_roles', $userRoles);
                        }
                    });

                    $sub->where(function ($genderQ) use ($user) {
                        $genderQ->whereNull('allowed_genders')
                            ->orWhereJsonContains('allowed_genders', $user->gender);
                    });
                });
            }
        });
    }
}
