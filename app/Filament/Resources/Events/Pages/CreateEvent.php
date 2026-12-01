<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
{
    // Генерируем цвет через Str::random (или можно через random_int)
     $r = \random_int(0, 255);
    $g = \random_int(0, 255);
    $b = \random_int(0, 255);

    $data['color'] = \sprintf('#%02X%02X%02X', $r, $g, $b);

    return $data;
}

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
