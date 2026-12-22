<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonScriptureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'book_name' => $this->book_name,
            'chapter_id' => $this->chapter_id,
            'verse_id' => $this->verse_id,
            'verse_to_id' => $this->verse_to_id,
            'reference' => $this->reference,
            'text' => $this->text,
            'position' => $this->position,
        ];
    }
}
