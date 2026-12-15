<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isAttending = $user ? $this->attendees->contains($user->id) : false;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'content' => $this->content,
            'start_time' => $this->start_time?->format('Y-m-d\TH:i:s'),
            'end_time' => $this->end_time?->format('Y-m-d\TH:i:s'),
            'location' => $this->location,
            'image_url' => $this->image_url,
            'color' => $this->color,
            'is_public' => $this->is_public,
            'status' => $this->status == 'cancelled' ? 'cancelled' : 'active',
            'attendees_count' => $this->attendees->count(),
            'is_attending' => $isAttending,
            'is_past' => $this->isPast(),
        ];
    }
}
