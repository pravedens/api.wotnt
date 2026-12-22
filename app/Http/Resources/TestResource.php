<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Http\Resources\TestQuestionResource;
use Illuminate\Http\Resources\Json\JsonResource;

class TestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,           // single | multiple | text
            'pass_score' => $this->pass_score,
            'questions' => TestQuestionResource::collection($this->whenLoaded('questions')),
        ];
    }
}
