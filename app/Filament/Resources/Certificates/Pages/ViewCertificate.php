<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Services\CertificateService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewCertificate extends ViewRecord
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('regenerate')
                ->label('Перегенерировать PDF')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->action(function () {
                    app(CertificateService::class)->generate($this->record);

                    Notification::make()
                        ->title('PDF сертификата перегенерирован')
                        ->success()
                        ->send();
                }),

            Action::make('download')
                ->label('Скачать PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn () => $this->record->pdf_url)
                ->openUrlInNewTab()
                ->visible(fn () => (bool) $this->record->pdf_url),
        ];
    }
}
