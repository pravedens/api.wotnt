<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'position' => $this->position,
            'answers' => $this->answers->map(fn ($a) => [
                'id' => $a->id,
                'answer' => $a->answer,
                // is_correct на фронтенд не отдаём, чтобы нельзя было подсмотреть
            ]),
        ];
    }
}
