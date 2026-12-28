<?php

namespace App\Http\Resources;

use App\Models\CourseEnrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        $isStaff = false;
        $canManage = false;

        if ($user) {
            $isStaff = $user->hasAnyRole(['super_admin', 'teacher', 'redactorCourse']);

            if ($isStaff) {
                $canManage = $this->canManageBy($user);
            }
        }

        $enrollment = $user
            ? CourseEnrollment::where('course_id', $this->id)
                ->where('user_id', $user->id)
                ->first()
            : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'thumbnail_url' => $this->thumbnail_url ?? null,
            'status' => $this->status,
            'topics_count' => $this->topics_count ?? $this->topics->count(),
            // Для staff без enrollment отдаём approved, чтобы фронт не показывал «Хочу учиться»
            'enrollment_status' => $enrollment?->status ?? ($canManage ? 'approved' : null),
            'can_manage' => $canManage,
            'topics' => TopicResource::collection($this->whenLoaded('topics')),
        ];
    }

    protected function canManageBy(\App\Models\User $user): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($this->created_by === $user->id) {
            return true;
        }

        return $this->topics()
            ->whereHas('lessons.teachers', fn ($q) => $q->where('users.id', $user->id))
            ->exists();
    }
}
