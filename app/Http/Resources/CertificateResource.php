<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certificate_uuid' => $this->certificate_uuid,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'pdf_url' => $this->pdf_url, // <-- аксессор из модели
            'course' => [
                'id' => $this->course->id,
                'title' => $this->course->title,
            ],
        ];
    }
}
