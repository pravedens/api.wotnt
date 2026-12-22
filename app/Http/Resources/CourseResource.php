<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Http\Resources\TopicResource;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        $enrollment = $user
            ? \App\Models\CourseEnrollment::where('course_id', $this->id)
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
            'enrollment_status' => $enrollment?->status,
            'topics' => TopicResource::collection($this->whenLoaded('topics')),
        ];
    }
}
